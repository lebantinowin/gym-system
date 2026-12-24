<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AdminInventory extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $productId = null;

    public string $name = '';
    public string $sku = '';
    public string $price = '';
    public string $quantity = '0';
    public bool $active = true;
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function editProduct(int $id): void
    {
        Gate::authorize('access-admin');
        $product = Product::find($id);
        abort_unless($product, 404);
        $this->resetValidation();

        $this->productId = $product->id;
        $this->name = $product->name;
        $this->sku = $product->sku;
        $this->price = number_format($product->price_cents / 100, 2, '.', '');
        $this->quantity = '0';
        $this->active = $product->active;
    }

    public function clearForm(): void
    {
        $this->reset('productId', 'name', 'sku', 'price', 'quantity', 'active');
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('access-admin');
        $this->name = trim($this->name);
        $this->sku = strtoupper(trim($this->sku));
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['required', 'regex:/\A[A-Z0-9][A-Z0-9._-]*\z/', 'max:40', Rule::unique(Product::class)->ignore($this->productId)],
            'price' => ['required', 'regex:/\A[0-9]+(?:\.[0-9]{1,2})?\z/', 'numeric', 'between:0.01,999999.99'],
            'quantity' => ['required', 'integer', $this->productId ? 'between:-1000000,1000000' : 'between:0,1000000'],
            'active' => ['required', 'boolean'],
        ]);

        [$whole, $fraction] = array_pad(explode('.', $data['price']), 2, '');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');

        try {
            DB::transaction(function () use ($data, $cents): void {
                $product = $this->productId ? Product::query()->lockForUpdate()->find($this->productId) : new Product(['stock' => 0]);
                abort_unless($product, 404);
                $stock = $product->stock + (int) $data['quantity'];

                if ($stock < 0 || $stock > 1000000) {
                    throw ValidationException::withMessages(['quantity' => 'The resulting stock must be between 0 and 1,000,000.']);
                }

                $product->fill(['name' => $data['name'], 'sku' => $data['sku'], 'price_cents' => $cents, 'stock' => $stock, 'active' => $data['active']])->save();
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            $this->addError('sku', 'This SKU is already in use.');

            return;
        }

        $this->clearForm();
        $this->resetPage();
        session()->flash('inventory-status', 'Product saved.');
    }

    public function render(): View
    {
        Gate::authorize('access-admin');
        $products = Product::query()->orderBy('name')->orderBy('id');
        $search = trim(mb_substr($this->search, 0, 120));

        if ($search !== '') {
            $products->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('sku', '%'.$search.'%'));
        }

        return view('livewire.admin-inventory', [
            'products' => $products->simplePaginate(15),
            'currency' => SiteSetting::current()->currency,
        ])->layout('layouts.app');
    }
}
