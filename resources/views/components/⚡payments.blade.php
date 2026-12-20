<?php

use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;
use App\Models\Attendance;
use App\Models\Sale;
use App\Models\User;
use App\Support\VisitLedger;
use App\Support\VisitPayments;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    use WithTablePagination;

    #[Locked]
    public bool $history = false;
    #[Locked]
    public ?int $customerId = null;
    #[Locked]
    public array $review = [];

    public string $search = '';
    public string $date = '';
    public string $type = '';
    public array $selected = [];
    public array $amounts = [];
    public string $method = '';

    public function mount(): void
    {
        $this->history = request('tab') === 'history';
        if ($id = request()->integer('customer')) {
            $this->customerId = User::withTrashed()->where('role', 'user')->findOrFail($id)->id;
        }
    }

    public function updated(string $field): void
    {
        if (in_array($field, ['search', 'date', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'date', 'type');
        $this->resetPage();
    }

    public function reviewBalance(int $id): void
    {
        $this->cancelPayment();
        $this->review = VisitPayments::review($id);
        $this->toggleAll();
    }

    public function toggleAll(): void
    {
        $ids = array_keys($this->review['visits'] ?? []);
        $this->selected = count($ids) === count($this->selected) ? [] : array_map('strval', $ids);
    }

    public function cancelPayment(): void
    {
        $this->reset('review', 'selected', 'amounts', 'method');
        $this->resetErrorBag();
    }

    public function recordPayment(): void
    {
        if (! $this->review) {
            return;
        }

        $this->validate([
            'selected' => ['required', 'array'],
            'selected.*' => ['integer', 'distinct', Rule::in(array_keys($this->review['visits']))],
            'method' => ['required', Rule::in(VisitLedger::METHODS)],
        ], ['selected.required' => 'Select at least one visit.', 'method.required' => 'Choose a payment method.']);

        $sale = VisitPayments::collect($this->review, $this->selected, $this->amounts, $this->method);
        session()->flash('collected', [
            'id' => $sale->id, 'count' => count($this->selected), 'name' => $this->review['name'],
            'total' => $sale->currency.' '.number_format($sale->subtotal, 2),
        ]);
        $this->cancelPayment();
        $this->resetPage();
    }

    private function selectedTotal(): ?int
    {
        $total = 0;
        foreach ($this->review['visits'] ?? [] as $id => $visit) {
            if (in_array((string) $id, $this->selected, true)) {
                $cents = VisitPayments::cents($visit['amount'] ?? $this->amounts[$id] ?? null);
                if (! $cents) {
                    return null;
                }
                $total += $cents;
            }
        }

        return $total;
    }

    public function with(): array
    {
        $zone = Attendance::todayAtGym()->timezone;
        $customer = $this->customerId ? User::withTrashed()->find($this->customerId) : null;
        $pending = VisitPayments::pending()->when($this->customerId, fn ($q, $id) => $q->where('user_id', $id));
        $totals = 'COUNT(*) AS visit_count, COUNT(*) - COUNT(amount) AS missing, COALESCE(SUM(amount), 0) AS due';
        $summary = (clone $pending)->selectRaw('currency, '.$totals)->groupBy('currency')->orderBy('currency')->get();

        if ($this->history) {
            $rows = Sale::with('customer:id,name,email')
                ->when($this->customerId, fn ($q, $id) => $q->where('customer_id', $id))->matchingPayment($this->search);
            if ($this->date !== '' && validator(['date' => $this->date], ['date' => 'date_format:Y-m-d'])->passes()) {
                $day = Carbon::parse($this->date, $zone)->startOfDay();
                $rows->where('created_at', '>=', $day->copy()->timezone(config('app.timezone')))
                    ->where('created_at', '<', $day->copy()->addDay()->timezone(config('app.timezone')));
            } elseif ($this->date !== '') {
                $rows->whereRaw('1 = 0');
            }
            match ($this->type) {
                'visits' => $rows->has('visits'),
                'membership' => $rows->has('membership'),
                'pos' => $rows->doesntHave('membership')->doesntHave('visits'),
                default => null,
            };
            $rows->latest()->latest('id');
        } else {
            $term = trim(mb_substr($this->search, 0, 100));
            if ($term !== '') {
                $pending->where(fn ($q) => $q->whereHas('user', fn ($user) => $user->matchingMember($term))
                    ->orWhere('walk_in_name', 'like', '%'.$term.'%'));
            }
            // A guest name alone cannot safely identify repeat visits.
            $rows = $pending->selectRaw('MIN(id) AS first_id, user_id, currency, MAX(walk_in_name) AS guest, MIN(date) AS oldest, '.$totals)
                ->groupBy('user_id', 'currency')->groupByRaw('CASE WHEN user_id IS NULL THEN id ELSE 0 END')
                ->with('user:id,name,email')->orderBy('oldest')->orderBy('first_id');
        }

        return [
            'summary' => $summary, 'zone' => $zone, 'customer' => $customer,
            'rows' => $rows->paginate($this->perPage), 'total' => $this->selectedTotal(),
        ];
    }
};
?>

<div>
    <header class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Payments</h1>
        <p class="mt-1 text-sm text-slate-500">Collect outstanding visit fees and reprint receipts for completed sales.</p>
    </header>
    @if($payment = session('collected'))
        <div role="status" class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
            <span>{{ $payment['total'] }} received from {{ $payment['name'] }} for {{ $payment['count'] }} {{ Str::plural('visit', $payment['count']) }}.</span>
            <x-receipt-link :sale-id="$payment['id']" />
        </div>
    @endif
    @if($customerId)
        <div class="mb-4 flex flex-wrap items-center gap-3 text-sm font-semibold">
            {{ $customer?->name ?? 'Deleted customer' }}
            <a class="inline-flex items-center gap-1 text-xs text-blue-700" href="{{ route('payments', ['tab' => $history ? 'history' : null]) }}"><x-icon name="x" /> All customers</a>
        </div>
    @endif
    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-[1.5fr_1fr_1fr]">
        <div class="col-span-2 rounded-xl border border-slate-200 bg-white p-5 md:col-span-1">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">Known balance due <x-icon name="receipt-text" size="18" /></div>
            @forelse($summary as $line)
                <p class="mt-2 text-xl font-bold tabular-nums text-slate-900">{{ $line->currency }} {{ $line->missing == $line->visit_count ? 'amount needed' : number_format($line->due, 2) }}</p>
            @empty
                <p class="mt-2 text-xl font-bold text-emerald-700">All clear</p>
            @endforelse
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">Pending visits <x-icon name="calendar-days" size="18" /></div>
            <p class="mt-2 text-xl font-bold tabular-nums">{{ number_format($summary->sum('visit_count')) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">Missing amount <x-icon name="circle-alert" size="18" /></div>
            <p class="mt-2 text-xl font-bold tabular-nums {{ $summary->sum('missing') ? 'text-amber-700' : '' }}">{{ number_format($summary->sum('missing')) }}</p>
        </div>
    </div>
    <section class="admin-table overflow-hidden rounded-xl border border-slate-200 bg-white">
        <nav class="flex gap-5 border-b border-slate-200 px-5 text-sm font-semibold" aria-label="Payments">
            @foreach(['outstanding' => 'Outstanding', 'history' => 'Payment history'] as $tab => $title)
                @php $active = ($tab === 'history') === $history; @endphp
                <a href="{{ route('payments', ['tab' => $tab, 'customer' => $customerId]) }}" @if($active) aria-current="page" @endif
                   class="border-b-2 py-4 {{ $active ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-900' }}">{{ $title }}</a>
            @endforeach
        </nav>
        <div class="table-filters">
            <label class="table-field lookup">
                <span>{{ $history ? 'Search payments' : 'Search customers' }}</span>
                <span class="table-input"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" maxlength="100" autocomplete="off" placeholder="{{ $history ? 'Customer, receipt #, method or item' : 'Name, email or member ID' }}"></span>
            </label>
            @if($history)
                <label class="table-field day">
                    <span>Payment date</span>
                    <span class="table-input"><input type="date" wire:model.live="date"></span>
                </label>
                <x-table-select field="type" label="Payment type" icon="list-filter">
                    <option value="">All types</option>
                    <option value="visits">Gym visits</option>
                    <option value="membership">Memberships</option>
                    <option value="pos">POS items</option>
                </x-table-select>
            @endif
            <button type="button" class="table-clear" wire:click="clearFilters" aria-label="Clear filters" title="Clear filters"><x-icon name="rotate-ccw" /></button>
        </div>
        @if(!$review)
            @error('balance')<p role="alert" class="px-5 pb-4 text-sm text-rose-700">{{ $message }}</p>@enderror
        @endif
        <div class="divide-y divide-slate-100 border-t">
            @forelse($rows as $row)
                @php
                    $person = $history ? $row->customer : $row->user;
                    $name = $person?->name ?? ($history ? $row->walk_in_name : $row->guest) ?? 'Unassigned';
                @endphp
                <div wire:key="payment-{{ $history ? $row->id : $row->first_id }}" class="grid items-center gap-3 px-5 py-4 text-sm lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)_auto_auto] lg:gap-6">
                    <div class="min-w-0">
                        @if($person && !$customerId)
                            <a href="{{ route('payments', ['tab' => 'history', 'customer' => $person->id]) }}" class="block truncate font-semibold hover:text-blue-700 hover:underline" title="View payment history for {{ $name }}">{{ $name }}</a>
                        @else
                            <p class="truncate font-semibold">{{ $name }}</p>
                        @endif
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $person?->email ?? ($name === 'Unassigned' ? 'No customer linked' : 'Walk-in') }}</p>
                    </div>
                    @if($history)
                        <div class="min-w-0">
                            <p class="truncate font-medium" title="{{ $row->description }}">{{ $row->description }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $row->receiptNumber() }} · {{ $row->created_at?->timezone($zone)->format('M j, Y · g:i A') }}</p>
                        </div>
                        <div class="lg:text-right">
                            <p class="font-semibold tabular-nums">{{ $row->currency }} {{ number_format($row->subtotal, 2) }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $row->payment_method }}</p>
                        </div>
                        <x-receipt-link :sale-id="$row->id" class="justify-center border border-slate-200 px-3 py-2" />
                    @else
                        <div>
                            <p class="font-medium">{{ $row->visit_count }} pending {{ Str::plural('visit', $row->visit_count) }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Oldest visit {{ \Illuminate\Support\Carbon::parse($row->oldest)->format('M j, Y') }}</p>
                        </div>
                        <div class="lg:text-right">
                            @if($row->missing < $row->visit_count)
                                <p class="font-semibold tabular-nums">{{ $row->currency }} {{ number_format($row->due, 2) }}</p>
                            @endif
                            @if($row->missing)
                                <p class="text-xs font-semibold text-amber-700">{{ $row->missing }} {{ Str::plural('amount', $row->missing) }} needed</p>
                            @endif
                        </div>
                        <button type="button" wire:click="reviewBalance({{ $row->first_id }})" class="rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700">Collect payment</button>
                    @endif
                </div>
            @empty
                <p class="px-4 py-12 text-center text-sm text-slate-500">{{ $history ? 'No payments found.' : ($search ? 'No matching balances.' : 'No pending visits.') }}</p>
            @endforelse
        </div>
        {{ $rows->onEachSide(1)->links('partials.table-pagination') }}
    </section>
    @if($review)
        @include('partials.collect-visits')
    @endif
</div>
