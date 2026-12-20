<?php

use App\Livewire\AdminComponent;
use App\Models\Attendance;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

new class extends AdminComponent
{
    #[Locked]
    public ?string $date = null;

    #[On('show-gym-check-ins')]
    public function showDay(string $date): void
    {
        abort_unless(validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes(), 422);
        $this->date = $date;
    }

    public function closeDay(): void
    {
        $this->date = null;
    }

    public function with(): array
    {
        if ($this->date === null) {
            return ['day' => null];
        }

        $today = Attendance::todayAtGym();
        $day = Carbon::createFromFormat('!Y-m-d', $this->date, $today->timezone);
        abort_unless($day->year === $today->year, 422);

        $records = $day->greaterThan($today) ? collect() : Attendance::presentMembers()
            ->where('date', $this->date)
            ->with(['user:id,name,email,profile_picture,role,membership_status,deleted_at', 'sale:id,payment_method'])
            ->latest('id')->get();

        return compact('day', 'records');
    }
};
?>

<div>
    @if($day)
        <dialog class="account-dialog activity-details" aria-labelledby="activity-detail-title"
                wire:key="activity-{{ $date }}" wire:ignore.self x-data x-init="$el.showModal()"
                x-on:click.self="$el.close()" x-on:close="$wire.closeDay()">
            <div class="flex max-h-[86dvh] flex-col bg-white">
                <header class="flex shrink-0 items-center gap-3 border-b border-slate-100 p-4 sm:p-5">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700">
                        <x-icon name="calendar-days" size="22" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="activity-detail-title" class="font-bold text-slate-900 sm:text-lg">{{ $day->format('l, F j, Y') }}</h2>
                        <p class="text-sm text-slate-500">{{ $records->count() }} {{ $records->count() === 1 ? 'check-in' : 'check-ins' }}</p>
                    </div>
                    <form method="dialog">
                        <button type="submit" aria-label="Close check-ins" autofocus
                                class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-blue-500">
                            <x-icon name="x" size="19" />
                        </button>
                    </form>
                </header>
                @if($records->isNotEmpty())
                    <div aria-hidden="true" class="flex shrink-0 justify-between bg-slate-50 px-4 py-2.5 text-xs font-semibold text-slate-500 sm:px-5">
                        <span>Checked in</span><span>Payment status</span>
                    </div>
                    <ul aria-label="Daily check-ins" tabindex="0" class="min-h-0 divide-y divide-slate-100 overflow-y-auto overscroll-contain focus-visible:outline-blue-500">
                        @foreach($records as $record)
                            @php
                                $person = $record->user;
                                $name = $person?->name ?? $record->walk_in_name;
                                $type = match (true) {
                                    $person?->trashed(), $record->walk_in_name === 'Deleted customer' => 'Archived',
                                    $record->visitor_type !== null => $record->visitorLabel(),
                                    $person === null => 'Walk-in',
                                    $person->canUseCard() => 'Member',
                                    default => 'Non-member',
                                };
                            @endphp
                            <li wire:key="activity-visit-{{ $record->id }}" class="flex items-center gap-3 px-4 py-3 sm:px-5">
                                @if($person?->profile_picture && $person->profile_picture !== 'default.png')
                                    <img src="{{ asset('storage/'.$person->profile_picture) }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-sm font-bold text-slate-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm font-semibold text-slate-900">{{ $name }}</p>
                                    <p class="truncate text-xs text-slate-500">@if($record->check_in_time){{ $record->timeLabel() }} · @endif{{ $type }}@if($person) · {{ $person->email }}@endif</p>
                                </div>
                                <div class="flex max-w-[44%] flex-col items-end gap-1 text-right text-xs">
                                    @include('partials.visit-payment-status')
                                    @if($record->amount !== null)
                                        <span class="text-slate-500">{{ $record->currency }} {{ number_format($record->amount, 2) }}@if($record->sale) · {{ $record->sale->payment_method }}@endif</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-6 py-10 text-center text-sm text-slate-500">No check-ins on this date.</p>
                @endif
            </div>
        </dialog>
    @else
        <div wire:loading.flex.delay.shortest style="display:none" role="status" class="fixed inset-0 z-50 items-center justify-center bg-slate-900/10">
            <span class="rounded-xl bg-white px-5 py-3 text-sm font-semibold shadow-xl">Loading check-ins…</span>
        </div>
    @endif
</div>
