@php
    $settling = $selection['mode'] === 'settle';
    $isWalkIn = $selection['mode'] === 'walk-in';
@endphp
<dialog wire:key="visit-dialog-{{ $selection['token'] ?? $selection['id'] }}" wire:ignore.self
        x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelVisit()"
        class="account-dialog" style="width:min(464px,calc(100vw - 28px))" aria-labelledby="visit-title">
    <form wire:submit="confirmCheckIn" class="space-y-5 bg-white p-5 sm:p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 id="visit-title" class="text-lg font-bold tracking-tight">{{ $settling ? 'Settle pending payment' : ($isWalkIn ? 'Walk-in check-in' : 'Confirm check-in') }}</h2>
            <button type="button" wire:click="cancelVisit" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Close check-in"><x-icon name="x" /></button>
        </div>
        @if($isWalkIn)
            <label class="block text-sm font-semibold">Walk-in name
                <input wire:model="walkInName" maxlength="100" required autofocus placeholder="Name for this visit" class="mt-2 h-11 w-full rounded-lg border border-slate-300 px-3 font-normal">
                <span class="mt-1 block text-xs font-normal text-slate-500">This records one visit without creating a profile or ID.</span>
            </label>
            @error('walkInName')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        @else
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-blue-100 text-blue-800"><x-icon name="circle-user-round" size="23" /></span>
                <div class="min-w-0 break-words">
                    <p class="font-semibold">{{ $selection['name'] }}</p>
                    @if(isset($selection['email']))<p class="text-xs text-slate-500">{{ $selection['email'] }}</p>@endif
                    <p class="mt-1 text-xs font-medium text-slate-600">{{ $selection['kind'] }} · {{ \Illuminate\Support\Carbon::parse($selection['day'])->format('M j, Y') }}</p>
                </div>
            </div>
        @endif
        @if($coverage = $selection['membership'] ?? null)
            @php
                $active = $coverage['state'] === 'active';
                $expired = $coverage['state'] === 'expired';
            @endphp
            <div class="rounded-xl border px-4 py-3 text-sm {{ $active ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
                <div class="flex items-center gap-2 font-semibold">
                    <x-icon :name="$active ? 'badge-check' : 'circle-alert'" size="17" />
                    {{ $active ? ($coverage['expiring'] ? 'Membership expiring soon' : 'Active membership') : ($expired ? 'Membership expired' : 'Membership starts later') }}
                </div>
                <p class="mt-1 break-words text-xs leading-5">
                    {{ $coverage['name'] }} · {{ $active ? 'Paid through' : ($expired ? 'Ended' : 'Starts') }}
                    {{ \Illuminate\Support\Carbon::parse($expired || $active ? $coverage['through'] : $coverage['starts'])->format('M j, Y') }}
                </p>
                @if(! $active || $coverage['expiring'])
                    <a href="{{ route('memberships', ['member' => $selection['id']]) }}" class="mt-1 inline-block text-xs font-semibold underline underline-offset-2">Review or renew membership</a>
                @endif
            </div>
        @endif
        <fieldset>
            <legend class="mb-2 text-sm font-semibold">Payment status</legend>
            <div class="flex gap-2">
                @foreach(($settling ? ['paid' => 'Paid', 'covered' => 'Covered'] : ['pending' => 'Pending', 'paid' => 'Paid', 'covered' => 'Covered']) as $value => $label)
                    <label class="min-w-0 flex-1 cursor-pointer">
                        <input type="radio" wire:model.live="payment" name="payment" value="{{ $value }}" class="peer sr-only">
                        <span class="block rounded-lg border border-slate-200 py-2.5 text-center text-sm font-semibold text-slate-600 peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-800 peer-focus-visible:ring-2">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs leading-5 text-slate-500">
                {{ match ($payment) {
                    'paid' => 'This adds one sale to Reports. Use Covered if the payment was already recorded.',
                    'covered' => 'For a prepaid membership or an existing sale. No new sale will be added.',
                    default => 'Check in now and collect payment later from Pending payments.',
                } }}
            </p>
        </fieldset>
        @if($payment !== 'covered')
            <div class="flex flex-wrap gap-3">
                <label class="min-w-0 flex-1 text-sm font-semibold">{{ $payment === 'paid' ? 'Amount received' : 'Amount due (optional)' }}
                    <span class="mt-2 flex h-11 items-center gap-2 rounded-lg border border-slate-300 px-3">
                        <span class="text-xs text-slate-500">{{ $currency }}</span>
                        <input wire:model="amount" type="number" inputmode="decimal" min="0.01" step="0.01" placeholder="0.00" @required($payment === 'paid') class="min-w-0 flex-1 font-normal outline-none">
                    </span>
                </label>
                @if($payment === 'paid')
                    <label class="text-sm font-semibold">Method
                        <select wire:model="method" class="mt-2 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">
                            @foreach(\App\Support\VisitLedger::METHODS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </div>
        @endif
        @foreach(['payment','amount','method','visit'] as $field)
            @error($field)<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        @endforeach
        <div class="flex gap-3 border-t pt-4 text-sm font-semibold">
            <button type="button" wire:click="cancelVisit" class="rounded-lg border px-5 py-3 text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="submit" wire:loading.attr="disabled" class="flex-1 rounded-lg bg-slate-900 px-4 py-3 text-white disabled:opacity-50">{{ $settling ? ($payment === 'covered' ? 'Mark covered' : 'Record payment') : 'Confirm check-in' }}</button>
        </div>
    </form>
</dialog>
