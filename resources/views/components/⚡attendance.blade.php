<?php

use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;
use App\Models\Attendance;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\MemberCode;
use App\Support\Memberships;
use App\Support\VisitLedger;
use App\Support\VisitPayments;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    use WithTablePagination;

    public string $search = '';
    public string $code = '';
    public string $recordSearch = '';
    public string $recordDate = '';
    public string $paymentFilter = '';
    public ?int $memberId = null;
    public string $notice = '';
    public bool $duplicate = false;
    public string $walkInName = '';
    public string $payment = 'pending';
    public string $amount = '';
    public string $method = 'Cash';

    #[Locked]
    public array $selection = [];

    #[Locked]
    public ?int $receiptId = null;

    public function mount(): void
    {
        if (request('day') === 'today') {
            $this->recordDate = Attendance::todayAtGym()->toDateString();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetErrorBag('memberId');
        $this->notice = '';
    }

    public function updatedRecordSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentFilter(): void
    {
        $this->resetPage();
    }

    public function showPending(): void
    {
        $this->reset('recordDate', 'recordSearch');
        $this->paymentFilter = 'pending';
        $this->resetPage();
    }

    public function updatedRecordDate(): void
    {
        $this->resetPage();
        $this->validateOnly('recordDate', ['recordDate' => 'nullable|date_format:Y-m-d']);
    }

    public function checkIn(?int $id = null): void
    {
        $this->prepareVisit($id ?? $this->memberId, false);
    }

    public function checkInCode(?string $scan = null): void
    {
        $value = $scan ?? $this->code;
        $this->prepareVisit(strlen($value) <= 40 ? MemberCode::parse($value) : null, true);
    }

    private function prepareVisit(?int $id, bool $scanned): void
    {
        $this->clearVisit();
        $customer = $id ? User::where('role', 'user')->find($id) : null;
        if (! $customer || ($scanned && ! $customer->canUseCard())) {
            $this->addError($scanned ? 'code' : 'memberId', $scanned
                ? 'ID not recognized. Only gym members can use a card. Search by name or email for manual entry.'
                : 'Choose an active profile.');
            $this->dispatch('check-in-processed');
            return;
        }

        $day = Attendance::todayAtGym()->toDateString();
        $this->reset('code', 'search', 'memberId');
        if (Attendance::where('user_id', $id)->where('date', $day)->where('attended', 1)->exists()) {
            $this->notice = $customer->name.' was already checked in today.';
            $this->duplicate = true;
            $this->dispatch('check-in-processed');
            return;
        }
        $membership = Memberships::summary($customer, $day);
        if (($membership['state'] ?? null) === 'active') {
            $this->payment = 'covered';
        }
        $this->selection = [
            'membership' => $membership,
            'mode' => $scanned ? 'scan' : 'manual', 'id' => $id, 'day' => $day, 'token' => Str::uuid()->toString(),
            'name' => $customer->name, 'email' => $customer->email,
            'kind' => $customer->canUseCard() ? 'Member' : 'Non-member',
        ];
    }

    public function startWalkIn(): void
    {
        $this->clearVisit();
        $this->selection = ['mode' => 'walk-in', 'day' => Attendance::todayAtGym()->toDateString(), 'token' => Str::uuid()->toString()];
    }

    public function markPaid(int $id): void
    {
        $this->clearVisit();
        $visit = VisitPayments::pending()->with('user')->find($id);
        if (! $visit) {
            $this->addError('visit', 'This check-in is no longer pending.');
            return;
        }
        $this->selection = [
            'mode' => 'settle', 'id' => $id, 'name' => $visit->user?->name ?? $visit->walk_in_name,
            'customer' => $visit->user_id, 'walkIn' => $visit->walk_in_name, 'originalAmount' => $visit->amount,
            'kind' => 'Pending visit', 'day' => $visit->date->toDateString(), 'currency' => $visit->currency,
        ];
        $this->payment = 'paid';
        $this->amount = (string) $visit->amount;
    }

    public function confirmCheckIn(): void
    {
        if (! $this->selection) {
            return;
        }
        $settling = $this->selection['mode'] === 'settle';
        $walkIn = $this->selection['mode'] === 'walk-in';
        $this->walkInName = trim($this->walkInName);
        $this->validate([
            'walkInName' => [Rule::requiredIf($walkIn), 'max:100'],
            'payment' => ['required', Rule::in($settling ? ['paid', 'covered'] : ['pending', 'paid', 'covered'])],
            'amount' => ['exclude_if:payment,covered', 'required_if:payment,paid', 'nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'method' => ['exclude_unless:payment,paid', 'required', Rule::in(VisitLedger::METHODS)],
        ], ['walkInName.required' => 'Enter a name for the walk-in.', 'amount.required_if' => 'Enter the amount received.']);

        $visit = VisitLedger::confirm($this->selection, $this->payment, $this->amount === '' ? null : $this->amount, $this->method, $this->walkInName);
        $name = $walkIn ? $this->walkInName : $this->selection['name'];
        $this->clearVisit();
        $this->receiptId = $visit->sale_id;
        $this->notice = $name.($settling ? ' · ' : ' checked in successfully. ').match ($visit->payment_status) {
            'covered' => 'Already covered. No sale added.',
            'paid' => 'Payment recorded.',
            default => 'Payment pending.',
        };
        $this->reset('search', 'code', 'memberId');
        $this->resetPage();
        $this->dispatch('check-in-processed');
    }

    public function cancelVisit(): void
    {
        $this->clearVisit();
        $this->dispatch('check-in-processed');
    }

    private function clearVisit(): void
    {
        $this->reset('selection', 'walkInName', 'payment', 'amount', 'method', 'notice', 'duplicate', 'receiptId');
        $this->resetErrorBag();
    }

    public function with(): array
    {
        $today = Attendance::todayAtGym();
        $term = trim($this->search);
        $matches = $term === '' ? collect() : User::matchingMember(mb_substr($term, 0, 100))
            ->orderBy('name')->orderBy('id')->limit(10)->get(['id', 'name', 'email', 'membership_status', 'role', 'profile_picture']);
        $records = Attendance::presentMembers()->with(['user:id,name,email,profile_picture,role,membership_status,deleted_at', 'sale:id,payment_method']);
        $query = mb_substr(trim($this->recordSearch), 0, 100);
        if ($query !== '') {
            $records->where(fn ($rows) => $rows->whereHas('user', fn ($users) => $users->matchingMember($query))
                ->orWhere('walk_in_name', 'like', '%'.$query.'%'));
        }
        if ($this->paymentFilter === 'unknown') {
            $records->whereNull('payment_status');
        } elseif ($this->paymentFilter !== '') {
            $records->where('payment_status', $this->paymentFilter);
        }
        if ($this->recordDate !== '') {
            if (validator(['day' => $this->recordDate], ['day' => 'date_format:Y-m-d'])->passes()) {
                $records->where('date', $this->recordDate);
            } else {
                $records->whereRaw('1 = 0');
            }
        }

        return [
            'members' => $matches,
            'records' => $records->latest('date')->latest('id')->paginate($this->perPage),
            'today' => $today,
            'currency' => $this->selection['currency'] ?? SystemSetting::getValue('currency', 'PHP'),
            'pendingCount' => VisitPayments::pending()->count(),
            'todayCount' => Attendance::presentMembers()->where('date', $today->toDateString())->count(),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Attendance</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $today->format('l, F j, Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('payments') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">View balances</a>
            <button type="button" wire:click="showPending" class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-100">
                <x-icon name="receipt-text" /> Pending payments <span class="font-bold">{{ $pendingCount }}</span>
            </button>
            <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800">
            <x-icon name="circle-check" />
                {{ $todayCount }} checked in today
            </div>
        </div>
    </div>

    <section class="mb-6 rounded-xl border border-slate-200 bg-white p-4 sm:p-5"
             x-data x-on:check-in-processed.window="$nextTick(() => { $refs.reader.focus({ preventScroll: true }); $refs.reader.select() })">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-slate-900">Check-in</h2>
            <button type="button" wire:click="startWalkIn" class="flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100">
                <x-icon name="user-plus" /> Add walk-in
            </button>
        </div>
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <div>
                <label for="member-search" class="mb-2 block text-sm font-semibold text-slate-700">Find a member or non-member</label>
                <div class="relative">
                    <x-icon name="search" class="absolute left-3.5 top-3.5 text-sm text-slate-400" />
                    <input id="member-search" type="search" wire:model.live.debounce.250ms="search" maxlength="100"
                           placeholder="Search by name or email" autocomplete="off"
                           class="h-11 w-full rounded-lg border border-slate-300 pl-10 pr-3 text-sm focus:border-blue-500">
                </div>
                @error('memberId')<p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @if(trim($search) !== '')
                    <div class="mt-2 max-h-72 divide-y overflow-y-auto rounded-lg border border-slate-200" aria-live="polite">
                        @forelse($members as $person)
                            <div wire:key="match-{{ $person->id }}" class="flex flex-wrap items-center justify-between gap-2 p-3">
                                @include('partials.attendance-member', ['person' => $person])
                                <button type="button" wire:click="checkIn({{ $person->id }})" wire:loading.attr="disabled"
                                        class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white">{{ $person->canUseCard() ? 'Check in' : 'Manual check-in' }}</button>
                            </div>
                        @empty
                            <p class="p-4 text-sm text-slate-500">No matching profiles. Check the name or email.</p>
                        @endforelse
                    </div>
                @endif
            </div>
            <div>
                <form wire:submit="checkInCode" class="scanner-form">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <label for="member-code" class="text-sm font-semibold text-slate-700">Scan or enter member ID</label>
                        <span class="reader-status items-center gap-1.5 text-xs font-semibold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Ready to scan
                        </span>
                    </div>
                    <div class="flex min-w-0 gap-2">
                        <div class="relative min-w-0 flex-1">
                            <x-icon name="scan-qr-code" size="20" class="pointer-events-none absolute left-3 top-3 text-slate-500" />
                            <input id="member-code" x-ref="reader" type="text" wire:model="code" maxlength="40" required autofocus
                                   autocomplete="off" spellcheck="false" placeholder="GYM-000001-01" aria-describedby="scanner-help"
                                   class="h-11 w-full min-w-0 rounded-lg border border-slate-300 pl-10 pr-2 font-mono text-sm uppercase focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                        <button type="submit" wire:loading.attr="disabled" class="h-11 shrink-0 rounded-lg bg-slate-900 px-4 text-sm font-bold text-white disabled:opacity-60">Check in</button>
                    </div>
                    @error('code')<p role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    <p id="scanner-help" class="mt-2 text-xs leading-5 text-slate-500">Members only. Use a QR reader set to send Enter, or type the printed ID. Confirm payment in the next step.</p>
                </form>
            </div>
        </div>
        @if(! $selection) @error('visit')<p role="alert" class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror @endif
        @if($notice)
            <div role="status" class="mt-4 flex flex-wrap items-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold {{ $duplicate ? 'bg-amber-50 text-amber-900' : 'bg-emerald-50 text-emerald-800' }}">
                <x-icon :name="$duplicate ? 'info' : 'circle-check'" />{{ $notice }}
                @if($receiptId)<x-receipt-link :sale-id="$receiptId" />@endif
            </div>
        @endif
    </section>

    <section class="admin-table overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="table-title">Attendance records <span>{{ number_format($records->total()) }}</span></h2>
        <div class="table-filters">
            <label class="table-field lookup">
                <span>Search records</span>
                <span class="table-input">
                    <x-icon name="search" />
                    <input type="search" wire:model.live.debounce.300ms="recordSearch" maxlength="100" autocomplete="off" placeholder="Name, email or member ID">
                </span>
            </label>
            <x-table-select field="paymentFilter" label="Payment" icon="receipt-text">
                <option value="">All payments</option>
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="covered">Covered</option>
                <option value="unknown">Not recorded</option>
            </x-table-select>
            <label class="table-field day">
                <span>Date</span>
                <span class="table-input">
                    <input id="record-date" type="date" wire:model.live="recordDate" aria-label="Date">
                </span>
            </label>
            <div class="date-shortcuts" role="group" aria-label="Date shortcuts">
                <button type="button" wire:click="$set('recordDate', '{{ $today->toDateString() }}')" aria-pressed="{{ $recordDate === $today->toDateString() ? 'true' : 'false' }}">Today</button>
                <button type="button" wire:click="$set('recordDate', '')" aria-pressed="{{ $recordDate === '' ? 'true' : 'false' }}">All dates</button>
            </div>
        </div>
        @error('recordDate')<p class="px-5 pb-3 text-sm text-red-600">Select a valid date.</p>@enderror
        <div class="overflow-x-auto">
            <table class="block w-full text-left text-sm lg:table">
                <thead class="sr-only border-y lg:not-sr-only bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Type or ID</th><th class="px-5 py-3">Date</th><th class="px-5 py-3 text-right">Payment</th></tr>
                </thead>
                <tbody class="block divide-y divide-slate-100 border-t lg:table-row-group lg:border-none">
                    @forelse($records as $record)
                        <tr wire:key="visit-{{ $record->id }}" class="grid grid-cols-[1fr_auto] items-center gap-2 px-4 py-3 lg:table-row">
                            <td class="col-span-2 min-w-0 lg:max-w-[17rem] lg:px-5 lg:py-3">
                                @if($record->user)
                                    @include('partials.attendance-member', ['person' => $record->user])
                                @else
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-blue-50 text-blue-700"><x-icon name="circle-user-round" /></span>
                                        <span class="break-words font-semibold">{{ $record->walk_in_name }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs font-medium text-slate-600 lg:px-4 lg:py-3">
                                @if($record->user?->canUseCard())
                                    <a data-member-card aria-haspopup="dialog" class="id-link" href="{{ route('members.card', $record->user) }}" title="Preview and print member ID"><x-icon name="id-card" />{{ $record->user->memberCode() }}</a>
                                @else
                                    {{ match (true) {
                                        $record->user?->trashed(), $record->walk_in_name === 'Deleted customer' => 'Archived',
                                        $record->user !== null => 'Non-member',
                                        default => 'Walk-in',
                                    } }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right text-xs text-slate-600 lg:px-4 lg:py-3 lg:text-left lg:text-sm">{{ $record->date->format('M j, Y') }}
                                @if($record->check_in_time)<span class="block text-xs text-slate-500">{{ $record->timeLabel() }}</span>@endif
                            </td>
                            <td class="col-span-2 lg:px-5 lg:py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs lg:justify-end">
                                    @if($record->amount !== null)
                                        <span class="text-slate-600">{{ $record->currency }} {{ number_format($record->amount, 2) }} {{ $record->sale?->payment_method }}</span>
                                    @endif
                                    @include('partials.visit-payment-status')
                                    @if($record->payment_status === 'pending')
                                        <button type="button" wire:click="markPaid({{ $record->id }})" class="rounded-lg border border-emerald-200 px-3 py-2 font-bold text-emerald-800 hover:bg-emerald-50">Mark paid</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="block lg:table-row"><td colspan="4" class="block p-10 text-center lg:table-cell text-slate-500">{{ trim($recordSearch) !== '' ? 'No check-ins match your filters.' : ($recordDate ? 'No check-ins on this date.' : 'No check-ins match your filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $records->onEachSide(1)->links('partials.table-pagination') }}
    </section>

    @if($selection)
        @include('partials.confirm-visit')
    @endif
</div>
