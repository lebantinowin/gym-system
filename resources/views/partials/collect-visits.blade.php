<dialog wire:key="collect-visits" wire:ignore.self x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelPayment()"
        class="account-dialog" style="width:min(490px,calc(100vw - 28px));max-height:90dvh;overflow:auto" aria-labelledby="collect-title">
    <form wire:submit="recordPayment" class="space-y-4 p-5 text-sm sm:p-6">
        <div class="flex items-center justify-between">
            <h2 id="collect-title" class="text-lg font-bold">Collect payment</h2>
            <button type="button" wire:click="cancelPayment" aria-label="Close" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100"><x-icon name="x" size="18" /></button>
        </div>
        <div>
            <p class="break-words font-semibold">{{ $review['name'] }}</p>
            <p class="break-words text-xs text-slate-500">{{ $review['email'] ?? 'Walk-in' }}</p>
        </div>
        <div>
            <div class="mb-2 flex items-center justify-between gap-2 text-xs font-semibold">
                <span>Visits to pay ({{ $review['currency'] }})</span>
                @if(count($review['visits']) > 1)
                    <button type="button" wire:click="toggleAll" class="text-blue-700 hover:underline">{{ count($selected) === count($review['visits']) ? 'Deselect all' : 'Select all' }}</button>
                @endif
            </div>
            <div class="max-h-[30dvh] divide-y overflow-y-auto rounded-lg border border-slate-200">
                @foreach($review['visits'] as $id => $visit)
                    @php
                        $dateLabel = \Illuminate\Support\Carbon::parse($visit['date'])->format('M j, Y');
                        $checked = in_array((string) $id, $selected, true);
                    @endphp
                    <div class="px-3 py-2" wire:key="visit-fee-{{ $id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="flex cursor-pointer items-center gap-2 py-1.5">
                                <input type="checkbox" wire:model.live="selected" value="{{ $id }}" class="h-4 w-4 accent-blue-700">
                                {{ $dateLabel }}
                            </label>
                            @if($visit['amount'] !== null)
                                <span class="font-semibold tabular-nums {{ $checked ? '' : 'text-slate-400' }}">{{ number_format($visit['amount'], 2) }}</span>
                            @elseif($checked)
                                <input type="number" step="0.01" min="0.01" max="9999999999.99" required wire:model.live.debounce.250ms="amounts.{{ $id }}"
                                       aria-label="Amount for {{ $dateLabel }}" placeholder="Amount" class="w-32 rounded-lg border border-slate-300 p-2 text-right">
                            @else
                                <span class="text-xs text-slate-500">Amount needed</span>
                            @endif
                        </div>
                        @if($checked)
                            @error('amounts.'.$id)<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
                        @endif
                    </div>
                @endforeach
            </div>
            @error('selected')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-slate-500">Unchecked visits stay pending.</p>
        </div>
        <label class="block font-semibold">Payment method
            <select required wire:model="method" class="mt-2 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">
                <option value="">Choose a method</option>
                @foreach(\App\Support\VisitLedger::METHODS as $option)
                    <option>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        @error('method')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 p-4 font-semibold" aria-live="polite">
            <span>{{ count($selected) }} selected</span>
            <span class="text-base font-bold tabular-nums">{{ $total === null ? 'Enter missing amounts' : $review['currency'].' '.number_format($total / 100, 2) }}</span>
        </div>
        @error('balance')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
        <div class="flex gap-2">
            <button type="button" wire:click="cancelPayment" class="rounded-lg border border-slate-200 px-4 py-3 font-semibold">Cancel</button>
            <button type="submit" wire:loading.attr="disabled" @disabled(!$selected || !$total) class="flex-1 rounded-lg bg-slate-900 px-4 py-3 font-bold text-white disabled:opacity-50">Record payment</button>
        </div>
    </form>
</dialog>
