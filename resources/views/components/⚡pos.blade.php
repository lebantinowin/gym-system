<?php

use App\Models\SystemSetting;
use App\Models\Sale;
use App\Models\PosItem;
use App\Models\User;
use App\Support\VisitLedger;
use App\Livewire\AdminComponent;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    #[Locked]
    public array $cart = [];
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
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
    }

    public function decrement(int $index): void
    {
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
        if ($this->customerId !== '' && ! User::where('role', 'user')->whereKey($this->customerId)->exists()) {
            $this->addError('customerId', 'Choose an active customer.');
            return;
        }

        $products = PosItem::findMany(array_column($this->cart, 'id'))->keyBy('id');
        foreach ($this->cart as $index => $item) {
            $product = $products->get($item['id']);
            if (! $product || (float) $product->price !== (float) $item['price'] || $product->name !== $item['name']) {
                $this->removeItem($index);
                $this->addError('cart', 'A product changed or was removed. Check the cart before completing the sale.');
                return;
            }
        }

        $currency = SystemSetting::getValue('currency', 'PHP');
        $subtotal = collect($this->cart)->sum(fn ($item) => $item['price'] * $item['quantity']);

        Sale::create([
            'user_id' => auth()->id(),
            'customer_id' => $this->customerId ?: null,
            'walk_in_name' => $this->customerId === '' ? (trim($this->walkInName) ?: 'Walk-in') : null,
            'description' => collect($this->cart)->pluck('name')->join(', '),
            'items' => $this->cart,
            'subtotal' => $subtotal,
            'currency' => $currency,
            'payment_method' => $this->paymentMethod,
        ]);

        $this->reset('customerId', 'walkInName', 'paymentMethod');
        $this->cart = [];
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
            'itemPrice' => 'required|numeric|min:0',
            'itemIcon' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(PosItem::ICONS))],
        ]);

        if ($this->itemId) {
            $item = PosItem::findOrFail($this->itemId);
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
            'currency' => SystemSetting::getValue('currency', 'PHP'),
            'customers' => User::where('role', 'user')->orderBy('name')->get(['id', 'name', 'email', 'membership_status']),
            'products' => PosItem::orderBy('name')->get(),
        ];
    }
};
?>

<x-live-panel>
    <div class="mb-6"><h1 class="text-2xl font-bold text-slate-900">POS / Billing</h1><p class="mt-1 text-sm text-slate-500">Create sales transactions and process gym payments.</p></div>

    @if(session('success'))<div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>@endif

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-5 flex items-center justify-between"><h2 class="font-bold">Products & Services</h2><button type="button" wire:click="openCreateItem" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white"><x-icon name="plus" class="mr-1" />Add item</button></div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,164px),1fr))] gap-3">
                @foreach($products as $product)
                    <div class="rounded-xl border border-slate-200 p-4 transition hover:border-slate-400 hover:shadow-sm">
                        <button type="button" wire:click="addItem({{ $product->id }})" class="w-full text-left">
                            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$product->lucideIcon()" /></div>
                            <p class="text-sm font-semibold text-slate-900">{{ $product->name }}</p>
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
            @error('cart')<p role="alert" class="mb-3 text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="min-h-48 space-y-3">
                @forelse($cart as $index => $item)
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 p-3">
                        <div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $item['name'] }}</p><p class="text-xs text-slate-500">{{ $currency }} {{ number_format($item['price'], 2) }}</p></div>
                        <div class="flex items-center gap-2"><button wire:click="decrement({{ $index }})" class="flex h-7 w-7 items-center justify-center rounded border text-sm" aria-label="Decrease quantity"><x-icon name="minus" /></button><span class="w-5 text-center text-sm font-bold">{{ $item['quantity'] }}</span><button wire:click="addItem({{ $item['id'] }})" class="flex h-7 w-7 items-center justify-center rounded border text-sm" aria-label="Increase quantity"><x-icon name="plus" /></button><button wire:click="removeItem({{ $index }})" aria-label="Remove item" class="ml-1 text-slate-400 hover:text-red-600"><x-icon name="trash-2" class="text-xs" /></button></div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed p-8 text-center text-sm text-slate-400">No items added.</p>
                @endforelse
            </div>
            <div class="mt-5 border-t border-slate-200 pt-4"><div class="mb-4 flex justify-between"><span class="text-sm text-slate-500">Total</span><strong class="text-xl">{{ $currency }} {{ number_format($subtotal, 2) }}</strong></div><button wire:click="checkout" wire:loading.attr="disabled" wire:target="checkout" @disabled(empty($cart)) class="w-full rounded-lg bg-slate-900 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40">Complete sale</button></div>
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
