<?php

namespace App\Livewire;

use App\Actions\CheckoutSale;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdminRegister extends Component
{
    use WithPagination;

    #[Locked]
    public string $checkoutToken;

    #[Locked]
    public string $currency;

    #[Locked]
    public array $cart = [];

    public string $search = '';
    public string $memberEmail = '';
    public string $method = 'cash';

    public function mount(): void
    {
        $this->resetCart();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('productsPage');
    }

    public function resetCart(): void
    {
        Gate::authorize('access-admin');
        $this->cart = [];
        $this->currency = SiteSetting::current()->currency;
        $this->checkoutToken = (string) Str::uuid();
        $this->resetValidation('cart');
    }

    public function add(int $id): void
    {
        Gate::authorize('access-admin');
        $product = Product::query()->where('active', true)->find($id);
        $quantity = ($this->cart[$id]['quantity'] ?? 0) + 1;
        if (! $product || $quantity > min($product->stock, 999) || (! isset($this->cart[$id]) && count($this->cart) >= 25)) {
            $this->addError('cart', 'This quantity or item is unavailable.');

            return;
        }

        $this->cart[$id] ??= ['name' => $product->name, 'price' => $product->price_cents, 'quantity' => 0];
        $this->cart[$id]['quantity'] = $quantity;
        $this->resetValidation('cart');
    }

    public function decrease(int $id): void
    {
        Gate::authorize('access-admin');

        if (($this->cart[$id]['quantity'] ?? 0) > 1) {
            $this->cart[$id]['quantity']--;
        } else {
            unset($this->cart[$id]);
        }

        $this->resetValidation('cart');
    }

    public function remove(int $id): void
    {
        Gate::authorize('access-admin');
        unset($this->cart[$id]);
        $this->resetValidation('cart');
    }

    public function checkout(CheckoutSale $checkout): void
    {
        Gate::authorize('access-admin');
        $this->memberEmail = trim($this->memberEmail);
        $this->validate([
            'cart' => ['required', 'array', 'min:1', 'max:25'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'memberEmail' => ['nullable', 'email', Rule::exists(User::class, 'email')->where('role', 'user')],
        ]);

        $member = $this->memberEmail === '' ? null : User::query()->where('role', 'user')->where('email', $this->memberEmail)->firstOrFail();
        $sale = $checkout->handle($this->checkoutToken, Auth::user(), $member, $this->method, $this->currency, $this->cart);

        $this->redirectRoute('admin.pos.receipt', ['sale' => $sale]);
    }

    public function render(): View
    {
        Gate::authorize('access-admin');
        $products = Product::query()->where('active', true)->orderBy('name')->orderBy('id');
        $search = trim(mb_substr($this->search, 0, 120));

        if ($search !== '') {
            $products->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('sku', '%'.$search.'%'));
        }

        return view('livewire.admin-register', [
            'products' => $products->simplePaginate(8, pageName: 'productsPage'),
            'sales' => Sale::query()->latest('id')->simplePaginate(10, pageName: 'salesPage'),
            'methods' => Payment::METHODS,
            'total' => array_sum(array_map(static fn ($line) => $line['price'] * $line['quantity'], $this->cart)),
        ])->layout('layouts.app');
    }
}
