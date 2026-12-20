<?php

use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;
use App\Models\Attendance;
use App\Models\Expense;
use App\Models\SystemSetting;
use App\Support\Profit;
use App\Support\VisitLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    use WithTablePagination;

    public string $period = 'month';
    public string $from = '';
    public string $through = '';
    public string $currency = '';
    public string $search = '';
    public string $filter = '';
    public string $status = 'posted';

    #[Locked]
    public array $entry = [];
    public string $category = '';
    public string $spentOn = '';
    public string $description = '';
    public string $amount = '';
    public string $method = 'Cash';
    public string $reason = '';

    public function mount(): void
    {
        $currencies = Profit::currencies();
        $this->currency = $currencies->containsStrict(request('currency')) ? request('currency') : $currencies->first();
        $this->setDates();
    }

    private function setDates(): void
    {
        $today = Attendance::todayAtGym();
        $first = $today->copy()->startOfMonth();
        [$from, $through] = match ($this->period) {
            'today' => [$today, $today],
            'last' => [$first->copy()->subMonth(), $first->copy()->subDay()],
            'year' => [$today->copy()->startOfYear(), $today],
            default => [$first, $today],
        };
        $this->from = $from->toDateString();
        $this->through = $through->toDateString();
    }

    public function updated(string $field): void
    {
        if ($field === 'period' && $this->period !== 'custom') {
            $this->setDates();
        } elseif ($field === 'from' || $field === 'through') {
            $this->period = 'custom';
        }
        if (in_array($field, ['from', 'through', 'period', 'currency', 'filter', 'search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('filter', 'search', 'status');
        $this->resetPage();
    }

    public function closeEntry(): void
    {
        $this->reset('entry', 'category', 'spentOn', 'description', 'amount', 'method', 'reason');
        $this->resetErrorBag();
    }

    public function newExpense(): void
    {
        $this->closeEntry();
        $this->spentOn = Attendance::todayAtGym()->toDateString();
        $this->entry = ['token' => (string) Str::uuid(), 'currency' => SystemSetting::getValue('currency', 'PHP')];
    }

    public function saveExpense(): void
    {
        if (! isset($this->entry['token'])) {
            return;
        }
        $this->description = trim($this->description);
        $today = Attendance::todayAtGym()->toDateString();
        $this->validate([
            'spentOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.$today],
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'method' => ['required', Rule::in(VisitLedger::METHODS)],
        ]);
        if ($this->entry['currency'] !== SystemSetting::getValue('currency', 'PHP')) {
            $this->addError('amount', 'The currency changed. Reopen the form to confirm the amount.');
            return;
        }

        $expense = Expense::firstOrCreate(['entry_token' => $this->entry['token']], [
            'recorded_by' => auth()->id(), 'category' => $this->category, 'spent_on' => $this->spentOn,
            'description' => $this->description, 'amount' => $this->amount, 'currency' => $this->entry['currency'],
            'payment_method' => $this->method,
        ]);
        $this->currency = $expense->currency;
        if (! $this->validRange() || $expense->spent_on < $this->from || $expense->spent_on > $this->through) {
            $this->period = 'custom';
            $this->from = $this->through = $expense->spent_on;
        }
        session()->flash('expenseSaved', 'Expense #'.$expense->id.' saved for '.$expense->currency.' '.number_format($expense->amount, 2).'.');
        $this->closeEntry();
        $this->clearFilters();
    }

    public function reviewVoid(int $id): void
    {
        $this->closeEntry();
        $expense = Expense::whereNull('voided_at')->find($id);
        if (! $expense) {
            $this->addError('entry', 'This expense is no longer active.');
            return;
        }
        $this->entry = $expense->only(['id', 'description', 'currency', 'amount', 'spent_on']);
    }

    public function voidExpense(): void
    {
        if (! isset($this->entry['id'])) {
            return;
        }
        $this->reason = trim($this->reason);
        $this->validate(['reason' => 'required|string|max:255']);
        $changed = Expense::whereKey($this->entry['id'])->whereNull('voided_at')->update([
            'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $this->reason,
        ]);
        $this->closeEntry();
        $this->resetPage();
        if (! $changed) {
            $this->addError('entry', 'This expense was already voided.');
            return;
        }
        session()->flash('expenseSaved', 'Expense voided. The original entry and reason are in the voided list.');
    }

    private function validRange(): bool
    {
        return validator(['from' => $this->from, 'through' => $this->through], [
            'from' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01',
            'through' => 'required|date_format:Y-m-d|after_or_equal:from|before:9999-12-31',
        ])->passes();
    }

    public function with(): array
    {
        $today = Attendance::todayAtGym();
        $currencies = Profit::currencies();
        if (! $this->validRange() || ! $currencies->containsStrict($this->currency)) {
            return ['totals' => null, 'currencies' => $currencies, 'today' => $today];
        }

        $totals = Profit::summary(Carbon::parse($this->from, $today->timezone), Carbon::parse($this->through, $today->timezone), $this->currency);
        $term = trim(mb_substr($this->search, 0, 100));
        $rows = Expense::where('currency', $this->currency)->whereBetween('spent_on', [$this->from, $this->through])
            ->with(['admin:id,name', 'voidedBy:id,name'])
            ->when($term !== '', fn ($q) => $q->where('description', 'like', '%'.$term.'%'))
            ->when($this->filter !== '', fn ($q) => $q->where('category', $this->filter));
        if ($this->status === 'voided') {
            $rows->whereNotNull('voided_at');
        } elseif ($this->status !== 'all') {
            $rows->whereNull('voided_at');
        }

        return [
            'totals' => $totals, 'currencies' => $currencies, 'today' => $today,
            'rows' => $rows->latest('spent_on')->latest('id')->paginate($this->perPage),
        ];
    }
};
?>

<div>
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Expenses &amp; profit</h1>
            <p class="mt-1 text-sm text-slate-500">Track operating expenses and see what remains from paid sales.</p>
        </div>
        <button wire:click="newExpense" type="button" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><x-icon name="plus" /> Add expense</button>
    </header>
    @if(session('expenseSaved'))
        <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('expenseSaved') }}</p>
    @endif
    @error('entry')<p role="alert" class="mb-4 text-sm text-rose-700">{{ $message }}</p>@enderror
    <section class="admin-table mb-6 rounded-xl border border-slate-200 bg-white" aria-label="Profit summary">
        <div class="table-filters">
            <x-table-select field="period" label="Period" icon="calendar-days">
                <option value="month">This month</option>
                <option value="today">Today</option>
                <option value="last">Last month</option>
                <option value="year">This year</option>
                <option value="custom">Custom dates</option>
            </x-table-select>
            <label class="table-field day"><span>From</span><span class="table-input"><input type="date" wire:model.live="from"></span></label>
            <label class="table-field day"><span>Through</span><span class="table-input"><input type="date" wire:model.live="through"></span></label>
            <x-table-select field="currency" label="Currency" icon="receipt-text">
                @foreach($currencies as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
            </x-table-select>
        </div>
        @if($totals)
            <dl class="grid grid-cols-1 gap-4 border-y border-slate-100 p-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach(['revenue' => 'Sales', 'cost' => 'Cost of goods sold', 'expenses' => 'Expenses', 'net' => 'Estimated net profit'] as $key => $title)
                    <div class="min-w-0">
                        <dt class="text-xs font-semibold text-slate-500">{{ $title }}</dt>
                        <dd class="mt-1 break-words text-xl font-bold tabular-nums {{ $key !== 'net' ? 'text-slate-900' : ($totals['net'] < 0 ? 'text-rose-700' : 'text-emerald-700') }}">
                            {{ $currency }} {{ number_format($totals[$key] / 100, 2) }}
                        </dd>
                    </div>
                @endforeach
            </dl>
            <p class="px-5 py-3 text-xs leading-5 text-slate-500">Profit uses all paid sales in the period, minus recorded expenses and the unit costs of tracked products sold. Earlier and untracked sales have no product costs recorded.</p>
        @else
            <p class="px-5 pb-5 text-sm text-rose-700" role="alert">Choose a currency and valid dates with the end on or after the start.</p>
        @endif
    </section>
    @if($totals)
        <section class="admin-table overflow-hidden rounded-xl border border-slate-200 bg-white">
            <h2 class="table-title">Expense records <span>{{ number_format($rows->total()) }}</span></h2>
            <div class="table-filters">
                <label class="table-field lookup">
                    <span>Search expenses</span>
                    <span class="table-input"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="Description"></span>
                </label>
                <x-table-select field="filter" label="Category" icon="list-filter">
                    <option value="">All categories</option>
                    @foreach(\App\Models\Expense::CATEGORIES as $option)<option>{{ $option }}</option>@endforeach
                </x-table-select>
                <x-table-select field="status" label="Status" icon="circle-check">
                    <option value="posted">Recorded</option>
                    <option value="voided">Voided</option>
                    <option value="all">All entries</option>
                </x-table-select>
                <button type="button" class="table-clear" wire:click="clearFilters" title="Clear filters" aria-label="Clear filters"><x-icon name="rotate-ccw" /></button>
            </div>
            <div class="divide-y divide-slate-100 border-t">
                @forelse($rows as $row)
                    <div wire:key="expense-{{ $row->id }}" class="grid items-center gap-3 px-5 py-4 text-sm lg:grid-cols-[1.4fr_1fr_auto_auto] lg:gap-6">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $row->description }}</p>
                            <p class="mt-1 text-xs text-slate-500">#{{ $row->id }} · {{ $row->category }} · {{ \Illuminate\Support\Carbon::parse($row->spent_on)->format('M j, Y') }}</p>
                        </div>
                        <div>
                            <p>{{ $row->payment_method }}</p>
                            <p class="mt-1 text-xs text-slate-500">By {{ $row->admin?->name ?? 'Admin' }}</p>
                        </div>
                        <p class="font-semibold tabular-nums {{ $row->voided_at ? 'text-slate-400 line-through' : '' }}">{{ $row->currency }} {{ number_format($row->amount, 2) }}</p>
                        @if($row->voided_at)
                            <span class="w-fit rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">Voided</span>
                            <p class="break-words rounded-lg bg-slate-50 p-3 text-xs text-slate-600 lg:col-span-4">Voided by {{ $row->voidedBy?->name ?? 'Admin' }} on {{ $row->voided_at->timezone($today->timezone)->format('M j, Y · g:i A') }} · {{ $row->void_reason }}</p>
                        @else
                            <button type="button" wire:click="reviewVoid({{ $row->id }})" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Void</button>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No expenses match this period and filters.</p>
                @endforelse
            </div>
            {{ $rows->onEachSide(1)->links('partials.table-pagination') }}
        </section>
    @endif
    @if($entry)
        @include('partials.expense-dialog')
    @endif
</div>
