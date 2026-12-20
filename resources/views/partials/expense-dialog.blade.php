@php
    $voiding = isset($entry['id']);
    $field = 'mt-1.5 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-normal';
@endphp
<dialog wire:key="expense-{{ $entry['token'] ?? 'void-'.$entry['id'] }}" wire:ignore.self x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeEntry()"
        class="account-dialog" style="width:min(490px,calc(100vw - 28px));max-height:90dvh;overflow:auto" aria-labelledby="expense-title">
    <form wire:submit="{{ $voiding ? 'voidExpense' : 'saveExpense' }}" class="space-y-4 p-5 text-sm sm:p-6">
        <div class="flex items-center justify-between">
            <h2 id="expense-title" class="text-lg font-bold">{{ $voiding ? 'Void expense #'.$entry['id'].'?' : 'Add expense' }}</h2>
            <button type="button" wire:click="closeEntry" aria-label="Close" class="grid h-8 w-8 place-items-center rounded-lg hover:bg-slate-100"><x-icon name="x" size="18" /></button>
        </div>
        @if($voiding)
            <div class="rounded-lg bg-slate-50 p-4">
                <p class="break-words font-semibold">{{ $entry['description'] }}</p>
                <p class="mt-1 text-slate-600">{{ $entry['currency'] }} {{ number_format($entry['amount'], 2) }} · {{ $entry['spent_on'] }}</p>
            </div>
            <p class="text-slate-600">This removes the expense from profit calculations. The entry and reason stay in the voided list. Add a new expense to replace it.</p>
            <label class="block font-semibold">Reason for voiding
                <input type="text" wire:model="reason" required maxlength="255" class="{{ $field }}">
            </label>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block font-semibold">Expense date
                    <input type="date" wire:model="spentOn" required max="{{ $today->toDateString() }}" class="{{ $field }}">
                </label>
                <label class="block font-semibold">Category
                    <select wire:model="category" required class="{{ $field }}">
                        <option value="">Select category</option>
                        @foreach(\App\Models\Expense::CATEGORIES as $option)<option>{{ $option }}</option>@endforeach
                    </select>
                </label>
            </div>
            <label class="block font-semibold">Description
                <input type="text" wire:model="description" maxlength="255" placeholder="What did you pay for?" required class="{{ $field }}">
            </label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block font-semibold">Amount ({{ $entry['currency'] }})
                    <input type="number" wire:model="amount" min="0.01" max="9999999999.99" step="0.01" placeholder="0.00" required class="{{ $field }}">
                </label>
                <label class="block font-semibold">Payment method
                    <select wire:model="method" required class="{{ $field }}">
                        @foreach(\App\Support\VisitLedger::METHODS as $option)<option>{{ $option }}</option>@endforeach
                    </select>
                </label>
            </div>
            <p class="rounded-lg bg-blue-50 p-3 text-xs leading-5 text-blue-800">Skip purchases of tracked stock here. Their unit costs are deducted automatically when the items sell.</p>
        @endif
        @foreach(['reason','category','spentOn','description','amount','method'] as $key)
            @error($key)<p class="text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
        @endforeach
        <div class="flex gap-2">
            <button type="button" wire:click="closeEntry" class="rounded-lg border border-slate-200 px-4 py-3 font-semibold">Cancel</button>
            <button wire:loading.attr="disabled" type="submit" class="flex-1 rounded-lg px-4 py-3 font-bold text-white disabled:opacity-50 {{ $voiding ? 'bg-rose-700' : 'bg-slate-900' }}">{{ $voiding ? 'Void expense' : 'Save expense' }}</button>
        </div>
    </form>
</dialog>
