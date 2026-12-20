@php
    $field = 'mt-1.5 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-normal';
    $starting = $editing['quantity'] === null;
@endphp
<dialog wire:key="stock-dialog-{{ $editing['id'] }}" wire:ignore.self x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeStock()"
        class="account-dialog" style="width:min(480px,calc(100vw - 28px));max-height:90dvh;overflow:auto" aria-labelledby="stock-title">
    <form wire:submit="saveStock" class="space-y-4 p-5 text-sm sm:p-6">
        <div class="flex items-center justify-between">
            <h2 id="stock-title" class="text-lg font-bold">{{ $starting ? 'Track stock' : 'Adjust stock' }}</h2>
            <button type="button" wire:click="closeStock" aria-label="Close" class="grid h-8 w-8 place-items-center rounded-lg hover:bg-slate-100"><x-icon name="x" size="18" /></button>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <p class="break-words font-bold">{{ $editing['name'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $starting ? 'Enter the physical count before your next sale.' : number_format($editing['quantity']).' units on hand' }}</p>
        </div>
        @if(!$starting)
            <label class="block font-semibold">Action
                <select wire:model.live="kind" class="{{ $field }}">
                    <option value="restock">Receive more units</option>
                    <option value="count">Correct the stock count</option>
                    <option value="settings">Change cost or low stock alert</option>
                    @if($editing['quantity'] === 0)<option value="stop">Stop tracking this item</option>@endif
                </select>
            </label>
        @endif
        @if(in_array($kind, ['opening', 'count', 'restock']))
            <label class="block font-semibold" wire:key="count-{{ $kind }}">{{ match($kind) { 'opening' => 'Opening quantity', 'restock' => 'Units received', default => 'New physical count' } }}
                <input type="number" wire:model="quantity" step="1" min="{{ $kind === 'restock' ? 1 : 0 }}" max="999999999" required class="{{ $field }}">
            </label>
        @endif
        @if($kind !== 'stop')
            <div class="grid grid-cols-2 gap-3">
                <label class="block font-semibold">Unit cost ({{ $editing['currency'] }})
                    <input type="number" wire:model="unitCost" min="0" max="9999999999.99" step="0.01" required class="{{ $field }}">
                </label>
                <label class="block font-semibold">Low stock at
                    <input type="number" wire:model="threshold" min="0" max="999999999" step="1" required class="{{ $field }}">
                </label>
            </div>
            <p class="text-xs leading-5 text-slate-500">This cost applies to each unit sold from now on. Past sales keep their original costs.</p>
        @else
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Future sales will have no stock limit or product cost. Stock history stays available.</p>
        @endif
        <label class="block font-semibold">{{ in_array($kind, ['count','stop']) ? 'Reason' : 'Note (optional)' }}
            <input type="text" wire:model="note" maxlength="255" @required(in_array($kind, ['count','stop'])) class="{{ $field }}">
        </label>
        @foreach(['quantity','unitCost','threshold','note','stock','kind'] as $key)
            @error($key)<p class="text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
        @endforeach
        <div class="flex gap-2">
            <button type="button" wire:click="closeStock" class="rounded-lg border border-slate-200 px-4 py-3 font-semibold">Cancel</button>
            <button wire:loading.attr="disabled" type="submit" class="flex-1 rounded-lg bg-slate-900 px-4 py-3 font-bold text-white disabled:opacity-50">{{ $kind === 'stop' ? 'Stop tracking' : 'Save stock' }}</button>
        </div>
    </form>
</dialog>
