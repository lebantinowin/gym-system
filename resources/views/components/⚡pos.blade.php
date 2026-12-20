<?php

use App\Models\SystemSetting;
use App\Models\Sale;
use App\Models\Attendance;
use App\Support\Inventory;
use App\Support\Memberships;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\PosItem;
use App\Models\User;
use App\Support\VisitLedger;
use App\Livewire\AdminComponent;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    #[Locked]
    public array $cart = [];
    #[Locked]
    public string $checkoutToken = '';
    #[Locked]
    public string $cartCurrency = '';
    #[Locked]
    public ?string $planStart = null;
    public string $customerId = '';
    public string $walkInName = '';
    public string $paymentMethod = 'Cash';

    public bool $showItemModal = false;
    public bool $showDeleteModal = false;
    #[Locked]
    public ?int $itemId = null;
    public string $itemName = '';
    public string $itemPrice = '';
    public string $itemIcon = 'package';
    public string $deleteItemName = '';

    public function mount(): void
    {
        if (SystemSetting::getValue('pos_catalog_initialized')) {
            return;
        }
        if (! PosItem::withTrashed()->exists()) {
            foreach ([
                ['Monthly Membership', 1500, 'id-card'],
                ['Quarterly Membership', 4200, 'calendar-days'],
                ['Personal Training', 800, 'activity'],
                ['Gym T-Shirt', 650, 'shirt'],
                ['Protein Shake', 180, 'cup-soda'],
                ['Day Pass', 250, 'ticket'],
            ] as [$name, $price, $icon]) {
                PosItem::create(['name' => $name, 'price' => $price, 'icon' => $icon]);
            }
        }
        SystemSetting::setValue('pos_catalog_initialized', '1');
    }

    public function addItem(int $id): void
    {
        $product = PosItem::find($id);
        if (!$product) return;

        $this->resetErrorBag('cart');
        if ($product->membership_days && $this->cartPlan()) {
            $this->addError('cart', 'Only one membership can be issued in a sale. Remove the current plan before adding another.');
            return;
        }
        $quantity = collect($this->cart)->firstWhere('id', $id)['quantity'] ?? 0;
        if ($product->stock_on_hand !== null && $quantity >= $product->stock_on_hand) {
            $this->addError('cart', $product->name.' has only '.$product->stock_on_hand.' units available.');
            return;
        }
        if (! $this->cart) {
            $this->checkoutToken = (string) Str::uuid();
            $this->cartCurrency = SystemSetting::getValue('currency', 'PHP');
        }
        foreach ($this->cart as &$item) {
            if ($item['id'] === $id) {
                $item['quantity']++;
                return;
            }
        }

        $this->cart[] = [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'icon' => $product->icon,
            'quantity' => 1,
            'plan' => $product->membership_days ? Memberships::quote($product) : null,
        ];
        if ($product->membership_days) {
            $this->refreshCoverage();
        }
    }

    private function cartPlan(): ?array
    {
        return collect($this->cart)->pluck('plan')->filter()->first();
    }

    public function updatedCustomerId(): void
    {
        $this->resetErrorBag('customerId');
        $this->refreshCoverage();
    }

    private function refreshCoverage(): void
    {
        $this->planStart = null;
        $this->resetErrorBag('membership');
        if ($this->cartPlan() && $this->customerId !== '') {
            $member = User::find((int) $this->customerId);
            if ($member?->canUseCard()) {
                $this->planStart = Memberships::nextStart($member, Attendance::todayAtGym()->toDateString());
            }
        }
    }

    public function removeItem(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
        $this->resetErrorBag('cart');
        if (! $this->cartPlan()) {
            $this->planStart = null;
            $this->resetErrorBag('membership');
        }
    }

    public function decrement(int $index): void
    {
        $this->resetErrorBag('cart');
        if (($this->cart[$index]['quantity'] ?? 1) <= 1) {
            $this->removeItem($index);
        } else {
            $this->cart[$index]['quantity']--;
        }
    }

    public function checkout(): void
    {
        if (empty($this->cart)) return;

        $this->validate([
            'customerId' => 'nullable|integer|min:1',
            'walkInName' => 'nullable|string|max:100',
            'paymentMethod' => ['required', \Illuminate\Validation\Rule::in(VisitLedger::METHODS)],
        ]);
        $receiptId = DB::transaction(function () {
            // Match the member-first lock order used by membership renewals.
            if ($this->customerId !== '' && ! User::where('role', 'user')->lockForUpdate()->find($this->customerId)) {
                $this->addError('customerId', 'Choose an active customer.');
                return null;
            }

            $products = PosItem::whereKey(array_column($this->cart, 'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currency = SystemSetting::getValue('currency', 'PHP');
            if (! $this->checkoutToken || $this->cartCurrency !== $currency) {
                $this->addError('cart', 'The currency changed. Clear the cart and add the items again.');
                return null;
            }
            $previous = Sale::where('checkout_token', $this->checkoutToken)->first();
            if ($previous) {
                return $previous->id;
            }
            $cents = 0;
            foreach ($this->cart as $index => $item) {
                $product = $products->get($item['id']);
                if (! $product || (float) $product->price !== (float) $item['price'] || $product->name !== $item['name']
                    || $product->membership_days !== ($item['plan']['days'] ?? null)) {
                    $this->removeItem($index);
                    $this->addError('cart', 'A product changed or was removed. Check the cart before completing the sale.');
                    return null;
                }
                $cents += (int) str_replace('.', '', $product->price) * $item['quantity'];
                if ($cents > 999999999999) {
                    $this->addError('cart', 'The total exceeds the sale limit. Reduce the quantity.');
                    return null;
                }
            }

            if ($plan = $this->cartPlan()) {
                if (! $this->planStart) {
                    $this->addError('membership', 'Select a gym member for this plan.');
                    return null;
                }
                $saleId = Memberships::issue(
                    (int) $this->customerId, $plan, $this->planStart, $this->paymentMethod, $this->cart, $this->checkoutToken
                )->sale_id;
            } else {
                $saleId = Sale::create([
                    'user_id' => auth()->id(),
                    'customer_id' => $this->customerId ?: null,
                    'walk_in_name' => $this->customerId === '' ? (trim($this->walkInName) ?: 'Walk-in') : null,
                    'description' => mb_substr(collect($this->cart)->pluck('name')->join(', '), 0, 255),
                    'items' => $this->cart,
                    'subtotal' => number_format($cents / 100, 2, '.', ''),
                    'currency' => $currency,
                    'payment_method' => $this->paymentMethod,
                    'checkout_token' => $this->checkoutToken,
                ])->id;
            }

            foreach ($this->cart as $item) {
                Inventory::deduct($products->get($item['id']), $item['quantity'], $currency, $saleId);
            }

            return $saleId;
        }, 3);

        if (! $receiptId) {
            return;
        }
        $this->resetErrorBag();
        $this->reset('customerId', 'walkInName', 'paymentMethod', 'planStart', 'checkoutToken', 'cartCurrency');
        $this->cart = [];
        session()->flash('posReceipt', $receiptId);
        session()->flash('success', 'Sale completed successfully.');
    }

    public function openCreateItem(): void
    {
        $this->reset(['itemId', 'itemName', 'itemPrice', 'itemIcon']);
        $this->itemIcon = 'package';
        $this->showItemModal = true;
    }

    public function openEditItem(int $id): void
    {
        $item = PosItem::findOrFail($id);
        $this->itemId = $item->id;
        $this->itemName = $item->name;
        $this->itemPrice = (string) $item->price;
        $this->itemIcon = $item->lucideIcon();
        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'itemName' => 'required|string|max:100',
            'itemPrice' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'itemIcon' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(PosItem::ICONS))],
        ]);

        if ($this->itemId) {
            $item = PosItem::findOrFail($this->itemId);
            if ($item->membership_days && (float) $this->itemPrice <= 0) {
                $this->addError('itemPrice', 'Set a positive membership price.');
                return;
            }
            $item->update([
                'name' => $this->itemName,
                'price' => $this->itemPrice,
                'icon' => $item->lucideIcon() === $this->itemIcon ? $item->icon : $this->itemIcon,
            ]);
            session()->flash('success', 'Product or service updated successfully.');
        } else {
            PosItem::create([
                'name' => $this->itemName,
                'price' => $this->itemPrice,
                'icon' => $this->itemIcon,
            ]);
            session()->flash('success', 'Product or service added successfully.');
        }

        $this->showItemModal = false;
        $this->reset(['itemId', 'itemName', 'itemPrice', 'itemIcon']);
    }

    public function confirmDeleteItem(int $id): void
    {
        $item = PosItem::findOrFail($id);
        $this->itemId = $item->id;
        $this->deleteItemName = $item->name;
        $this->showDeleteModal = true;
    }

    public function deleteItem(): void
    {
        PosItem::findOrFail($this->itemId)->delete();
        $this->showDeleteModal = false;
        $this->reset(['itemId', 'deleteItemName']);
        session()->flash('success', 'Product or service moved to Recycle Bin.');
    }

    public function closeItemModals(): void
    {
        $this->showItemModal = false;
        $this->showDeleteModal = false;
        $this->reset(['itemId', 'itemName', 'itemPrice', 'itemIcon', 'deleteItemName']);
        $this->resetErrorBag();
    }

    public function with(): array
    {
        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        return [
            'subtotal' => $subtotal,
            'plan' => $this->cartPlan(),
            'currency' => SystemSetting::getValue('currency', 'PHP'),
            'customers' => User::where('role', 'user')->orderBy('name')->get(['id', 'name', 'email', 'membership_status']),
            'products' => PosItem::orderBy('name')->get(),
        ];
    }
};
?>

<x-live-panel>
    <div class="mb-6"><h1 class="text-2xl font-bold text-slate-900">POS / Billing</h1><p class="mt-1 text-sm text-slate-500"><a class="font-semibold text-blue-700 hover:underline" href="{{ route('inventory') }}">Manage inventory</a> or <a class="font-semibold text-blue-700 hover:underline" href="{{ route('memberships') }}">configure membership plans</a>.</p></div>

    @if(session('success'))<div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }} @if(session('posReceipt'))<x-receipt-link class="ml-2" :sale-id="session('posReceipt')" />@endif</div>@endif

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-5 flex items-center justify-between"><h2 class="font-bold">Products & Services</h2><button type="button" wire:click="openCreateItem" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white"><x-icon name="plus" class="mr-1" />Add item</button></div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,164px),1fr))] gap-3">
                @foreach($products as $product)
                    <div class="rounded-xl border border-slate-200 p-4 transition hover:border-slate-400 hover:shadow-sm">
                        <button type="button" wire:click="addItem({{ $product->id }})" @disabled($product->stock_on_hand === 0) class="w-full text-left disabled:cursor-not-allowed">
                            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$product->lucideIcon()" /></div>
                            <p class="text-sm font-semibold text-slate-900">{{ $product->name }}</p>
                            @if($product->stock_on_hand !== null)
                                @include('partials.stock-status', ['item' => $product])
                            @elseif($product->membership_days)
                                <span class="mt-1 inline-block rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">{{ $product->membership_days }} days · Member only</span>
                            @elseif(str_contains(strtolower($product->name), 'membership'))
                                <span class="text-xs text-slate-500">Sale only · No duration set</span>
                            @endif
                            <p class="mt-1 text-sm font-bold text-slate-600">{{ $currency }} {{ number_format($product->price, 2) }}</p>
                        </button>
                        <div class="mt-3 flex flex-wrap justify-between gap-1 border-t pt-2">
                            <button type="button" wire:click="openEditItem({{ $product->id }})" class="inline-flex items-center whitespace-nowrap rounded px-1 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50"><x-icon name="pencil" class="mr-1" />Edit</button>
                            <button type="button" wire:click="confirmDeleteItem({{ $product->id }})" class="inline-flex items-center whitespace-nowrap rounded px-1 py-1 text-xs font-semibold text-red-600 hover:bg-red-50"><x-icon name="trash-2" class="mr-1" />Delete</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="h-fit rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-5 font-bold">Current transaction</h2>
            <div class="mb-5 space-y-3 text-sm">
                <label class="block font-semibold">Customer
                    <select wire:model.live="customerId" class="mt-1.5 block h-10 w-full rounded-lg border border-slate-300 bg-white px-2 font-normal">
                        <option value="">Walk-in</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }} · {{ $customer->membership_status === 'member' ? 'Member' : 'Non-member' }} · {{ $customer->email }}</option>
                        @endforeach
                    </select>
                </label>
                @if($customerId === '')
                    <label class="block font-semibold">Walk-in name <span class="font-normal text-slate-500">(optional)</span>
                        <input wire:model="walkInName" maxlength="100" placeholder="Name on sale" class="mt-1.5 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal">
                    </label>
                @endif
                <label class="block font-semibold">Payment method
                    <select wire:model="paymentMethod" class="mt-1.5 block h-10 w-full rounded-lg border border-slate-300 bg-white px-2 font-normal">
                        @foreach(\App\Support\VisitLedger::METHODS as $method)
                            <option>{{ $method }}</option>
                        @endforeach
                    </select>
                </label>
                @foreach(['customerId','walkInName','paymentMethod'] as $field)
                    @error($field)<p role="alert" class="text-xs text-red-600">{{ $message }}</p>@enderror
                @endforeach
            </div>
            @if($plan)
                <div class="mb-4 rounded-xl border border-blue-100 bg-blue-50 p-3 text-xs leading-5 text-blue-900">
                    @if($planStart)
                        <strong>Membership coverage</strong>
                        <p>{{ \Illuminate\Support\Carbon::parse($planStart)->format('M j, Y') }} – {{ \Illuminate\Support\Carbon::parse(\App\Support\Memberships::endDate($planStart, $plan['days']))->format('M j, Y') }}</p>
                    @else
                        Choose a gym member to sell this plan.
                    @endif
                </div>
            @endif
            @error('membership')<p role="alert" class="mb-3 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('cart')<p role="alert" class="mb-3 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="min-h-48 space-y-3">
                @forelse($cart as $index => $item)
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 p-3">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $item['name'] }}</p><p class="text-xs text-slate-500">{{ $currency }} {{ number_format($item['price'], 2) }}</p></div>
                        <div class="flex items-center gap-2"><button wire:click="decrement({{ $index }})" class="flex h-7 w-7 items-center justify-center rounded border text-sm" aria-label="Decrease quantity"><x-icon name="minus" /></button><span class="w-5 text-center text-sm font-bold">{{ $item['quantity'] }}</span><button wire:click="addItem({{ $item['id'] }})" @disabled(!empty($item['plan']) || ($products->find($item['id'])?->stock_on_hand ?? PHP_INT_MAX) <= $item['quantity']) class="flex h-7 w-7 items-center justify-center rounded border text-sm" aria-label="Increase quantity"><x-icon name="plus" /></button><button wire:click="removeItem({{ $index }})" aria-label="Remove item" class="ml-1 text-slate-400 hover:text-red-600"><x-icon name="trash-2" class="text-xs" /></button></div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed p-8 text-center text-sm text-slate-400">No items added.</p>
                @endforelse
            </div>
            <div class="mt-5 border-t border-slate-200 pt-4"><div class="mb-4 flex justify-between"><span class="text-sm text-slate-500">Total</span><strong class="text-xl">{{ $currency }} {{ number_format($subtotal, 2) }}</strong></div><button wire:click="checkout" wire:loading.attr="disabled" wire:target="checkout" @disabled(empty($cart) || ($plan && ! $planStart)) class="w-full rounded-lg bg-slate-900 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40">Complete sale</button></div>
        </aside>
    </div>

    @if($showItemModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b px-6 py-4"><h2 class="font-bold">{{ $itemId ? 'Edit' : 'Add' }} Product or Service</h2><button type="button" wire:click="closeItemModals" aria-label="Close item form" class="text-slate-400"><x-icon name="x" /></button></div>
                <form wire:submit="saveItem" class="space-y-4 p-6">
                    <div><label class="mb-2 block text-sm font-semibold">Name</label><input wire:model="itemName" class="w-full rounded-lg border px-3 py-2.5">@error('itemName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="mb-2 block text-sm font-semibold">Price</label><input type="number" step="0.01" wire:model="itemPrice" class="w-full rounded-lg border px-3 py-2.5">@error('itemPrice')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div>
                        <label for="item-icon" class="mb-2 block text-sm font-semibold">Product icon</label>
                        <div class="flex items-center gap-3">
                            <x-icon :name="$itemIcon" size="22" class="text-slate-600" />
                            <select id="item-icon" wire:model.live="itemIcon" class="w-full rounded-lg border bg-white px-3 py-2.5">
                                @foreach(\App\Models\PosItem::ICONS as $iconName => $label)
                                    <option value="{{ $iconName }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('itemIcon') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-2 border-t pt-4"><button type="button" wire:click="closeItemModals" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Cancel</button><button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white">Save</button></div>
                </form>
            </div>
        </div>
    @endif

    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-red-50 text-red-600"><x-icon name="trash-2" /></div>
                <h2 class="text-lg font-bold">Move to Recycle Bin?</h2>
                <p class="mt-2 text-sm text-slate-500">“{{ $deleteItemName }}” can be restored for 30 days. After that it will be permanently deleted.</p>
                <div class="mt-6 flex justify-end gap-2"><button type="button" wire:click="closeItemModals" class="rounded-lg border px-4 py-2 text-sm font-semibold">Cancel</button><button type="button" wire:click="deleteItem" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white">Delete</button></div>
            </div>
        </div>
    @endif
</x-live-panel>
