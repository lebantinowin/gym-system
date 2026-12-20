@if($dialog)
    @php
        $planEditor = $dialog === 'plan';
        $latest = $member?->membershipTerms->first();
        $extending = $latest && $latest->ends_on >= $today;
        $heading = $planEditor
            ? ($editing ? ($editing['days'] ? 'Edit plan' : 'Set plan duration') : 'New membership plan')
            : ($latest ? 'Renew membership' : 'Assign membership');
        $field = 'mt-2 block h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-normal disabled:bg-slate-50 disabled:text-slate-600';
    @endphp
    <dialog wire:key="membership-dialog-{{ $dialog }}" wire:ignore.self x-data x-init="$el.showModal()" x-on:cancel.prevent="$wire.closeDialog()"
            class="account-dialog" style="width:min(490px,calc(100vw - 28px)); max-height:90dvh; overflow:auto" aria-labelledby="membership-title">
        <form wire:submit="{{ $planEditor ? 'savePlan' : 'saveMembership' }}" class="space-y-4 p-5 text-sm sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <h2 id="membership-title" class="text-lg font-bold">{{ $heading }}</h2>
                <button type="button" wire:click="closeDialog" aria-label="Close" class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100"><x-icon name="x" size="18" /></button>
            </div>
            @if($planEditor)
                <label class="block font-semibold">Plan name
                    <input required wire:model="planName" maxlength="100" placeholder="Monthly membership" class="{{ $field }}">
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="font-semibold">Duration in days
                        <input required type="number" min="1" max="3650" wire:model="days" placeholder="30" class="{{ $field }}">
                    </label>
                    <label class="font-semibold">Price ({{ $currency }})
                        <input required type="number" min="0.01" step="0.01" wire:model="price" placeholder="0.00" class="{{ $field }}">
                    </label>
                </div>
                <p class="rounded-xl bg-blue-50 p-3 text-xs leading-5 text-blue-900">
                    {{ $editing ? 'This updates the same POS item. Existing coverage and past sales stay unchanged.' : 'This plan will also appear in POS.' }}
                    Selling it will require a gym member and start or renew their coverage.
                </p>
            @else
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                    @include('partials.attendance-member', ['person' => $member])
                    @if($latest)
                        <p class="mt-3 border-t pt-2 text-xs font-medium text-slate-600">
                            {{ $extending ? 'Paid through' : 'Last plan ended' }} {{ \Illuminate\Support\Carbon::parse($latest->ends_on)->format('M j, Y') }}
                        </p>
                    @endif
                </div>
                @if($plans->isNotEmpty())
                    <label class="block font-semibold">Membership plan
                        <select required wire:model.live="planId" class="{{ $field }}">
                            <option value="">Select a plan</option>
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} · {{ $p->membership_days }} days · {{ $currency }} {{ number_format($p->price, 2) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="font-semibold">Start date
                            <input type="date" required wire:model.live="start" @disabled($extending)
                                   @if($latest) min="{{ \Illuminate\Support\Carbon::parse($latest->ends_on)->addDay()->toDateString() }}" @endif class="{{ $field }}">
                        </label>
                        <div class="font-semibold">Valid through
                            <p class="mt-2 flex h-11 items-center gap-2 rounded-lg bg-slate-100 px-3 font-medium" aria-live="polite">
                                <x-icon name="calendar-check" /> {{ $end ? \Illuminate\Support\Carbon::parse($end)->format('M j, Y') : 'Choose a plan' }}
                            </p>
                        </div>
                    </div>
                    @if($extending)<p class="text-xs text-slate-500">Renewals start the day after existing coverage ends.</p>@endif
                    <label class="block font-semibold">Payment
                        <select required wire:model.live="payment" class="{{ $field }}">
                            <option value="">Choose how this was paid</option>
                            @foreach(\App\Support\VisitLedger::METHODS as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                            <option value="recorded">Already paid · no new sale</option>
                        </select>
                    </label>
                    @if($quote)
                        <p class="rounded-lg bg-blue-50 p-3 text-xs leading-5 text-blue-900">
                            @if($payment === 'recorded') Records coverage only. No new sale will be added.
                            @else This records a sale of <strong>{{ $quote['currency'] }} {{ number_format($quote['price'], 2) }}</strong> today. Choose Already paid for a payment recorded elsewhere. @endif
                        </p>
                    @endif
                @else
                    <p class="text-sm text-slate-600">Set a duration on a POS item or create a plan before assigning coverage.</p>
                @endif
                @if($latest)
                    <details class="rounded-lg border border-slate-200 px-3 py-2.5 text-xs">
                        <summary class="cursor-pointer font-semibold">Plan history ({{ $member->membershipTerms->count() }})</summary>
                        <ul class="mt-2 max-h-44 divide-y overflow-y-auto">
                            @foreach($member->membershipTerms as $term)
                                <li class="py-2 leading-5">
                                    <div class="flex flex-wrap justify-between gap-1"><strong>{{ $term->plan_name }}</strong><span>{{ $term->currency }} {{ number_format($term->price, 2) }}</span></div>
                                    <p class="text-slate-500">{{ \Illuminate\Support\Carbon::parse($term->starts_on)->format('M j, Y') }} – {{ \Illuminate\Support\Carbon::parse($term->ends_on)->format('M j, Y') }} · {{ $term->sale_id ? 'Sale #'.$term->sale_id : 'Already paid' }}</p>
                                    @if($term->sale_id)<x-receipt-link :sale-id="$term->sale_id" />@endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endif
            @foreach($errors->all() as $message)<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@endforeach
            <div class="flex flex-wrap gap-3 border-t pt-4 font-semibold">
                <button type="button" wire:click="closeDialog" class="rounded-lg border px-5 py-3 text-slate-600">{{ ! $planEditor && $plans->isEmpty() ? 'Back to plans' : 'Cancel' }}</button>
                @if($planEditor || $plans->isNotEmpty())
                    <button type="submit" wire:loading.attr="disabled" class="flex-1 rounded-lg bg-slate-900 px-4 py-3 text-white disabled:opacity-50">
                        {{ $planEditor ? 'Save plan' : ($payment === 'recorded' ? 'Save coverage' : 'Confirm membership') }}
                    </button>
                @endif
            </div>
        </form>
    </dialog>
@endif
