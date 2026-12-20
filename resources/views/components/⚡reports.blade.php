<?php

use App\Models\Attendance;
use App\Models\Sale;
use App\Support\Profit;
use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;

new class extends AdminComponent
{
    use WithTablePagination;

    public string $saleSearch = '';
    public string $reportCurrency = '';

    public function updatedReportCurrency(): void
    {
        $this->resetPage();
    }

    public string $saleOrder = 'newest';

    public function updatedSaleSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSaleOrder(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $currencies = Profit::currencies();
        $currency = $currencies->containsStrict($this->reportCurrency) ? $this->reportCurrency : $currencies->first();
        $today = Attendance::todayAtGym();
        $storageZone = config('app.timezone');

        $base = Sale::where('currency', $currency);
        $month = Profit::summary($today->copy()->startOfMonth(), $today, $currency);
        $salesToday = (clone $base)->where('created_at', '>=', $today->copy()->timezone($storageZone))
            ->where('created_at', '<', $today->copy()->addDay()->timezone($storageZone))->sum('subtotal');
        $totalSales = (clone $base)->sum('subtotal');
        $transactionCount = (clone $base)->count();

        $dailySales = collect();
        for ($offset = 6; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset);
            $dailySales->push([
                'label' => $date->format('M d'),
                'value' => (float) (clone $base)->where('created_at', '>=', $date->copy()->timezone($storageZone))
                    ->where('created_at', '<', $date->copy()->addDay()->timezone($storageZone))->sum('subtotal'),
            ]);
        }

        $sales = $base->with('customer:id,name,email')->matchingPayment($this->saleSearch);
        [$field, $direction] = match ($this->saleOrder) {
            'oldest' => ['created_at', 'asc'],
            'high' => ['subtotal', 'desc'],
            'low' => ['subtotal', 'asc'],
            default => ['created_at', 'desc'],
        };

        return [
            'currency' => $currency,
            'timezone' => $today->timezone,
            'salesToday' => $salesToday,
            'salesThisMonth' => $month['revenue'] / 100,
            'month' => $month,
            'currencies' => $currencies,
            'totalSales' => $totalSales,
            'transactionCount' => $transactionCount,
            'dailySales' => $dailySales,
            'recentSales' => $sales->orderBy($field, $direction)->orderBy('id', $direction)->paginate($this->perPage),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Gym Sales Reports</h1>
            <p class="mt-1 text-sm text-slate-500">Sales, product costs and expenses in {{ $currency }}.</p>
        </div>
        @if($currencies->count() > 1)
            <label class="text-sm font-semibold">Report currency
                <select wire:model.live="reportCurrency" class="ml-2 rounded-lg border border-slate-200 bg-white px-4 py-2">
                    @foreach($currencies as $code)<option value="{{ $code }}" @selected($code === $currency)>{{ $code }}</option>@endforeach
                </select>
            </label>
        @endif
    </div>

    <div class="mb-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Sales today</p><p class="mt-2 text-2xl font-bold">{{ $currency }} {{ number_format($salesToday, 2) }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Sales this month</p><p class="mt-2 text-2xl font-bold">{{ $currency }} {{ number_format($salesThisMonth, 2) }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Total sales</p><p class="mt-2 text-2xl font-bold">{{ $currency }} {{ number_format($totalSales, 2) }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Transactions</p><p class="mt-2 text-2xl font-bold">{{ $transactionCount }}</p></div>
    </div>

    <section class="mb-6 flex flex-wrap items-center justify-between gap-5 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 class="font-bold">Estimated net profit this month</h2>
            <p class="mt-1 text-xl font-bold tabular-nums {{ $month['net'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $currency }} {{ number_format($month['net'] / 100, 2) }}</p>
        </div>
        <div class="text-sm leading-6 text-slate-600">
            <p>Cost of tracked goods sold <strong>{{ $currency }} {{ number_format($month['cost'] / 100, 2) }}</strong></p>
            <p>Recorded expenses <strong>{{ $currency }} {{ number_format($month['expenses'] / 100, 2) }}</strong></p>
        </div>
        <a href="{{ route('expenses', ['currency' => $currency]) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700">Review expenses <x-icon name="arrow-right" /></a>
    </section>

    <section class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-5 flex items-center justify-between"><h2 class="font-bold">Sales analytics</h2><span class="text-xs text-slate-500">Last 7 days</span></div>
        @php
            $graphWidth = 700;
            $graphHeight = 180;
            $graphBottom = 150;
            $graphTop = 20;
            $graphMax = max(1, (float) $dailySales->max('value'));
            $graphPoints = [];
            foreach ($dailySales->values() as $index => $day) {
                $x = 20 + (($graphWidth - 40) / max(1, count($dailySales) - 1)) * $index;
                $y = $graphBottom - (($day['value'] / $graphMax) * ($graphBottom - $graphTop));
                $graphPoints[] = round($x, 2).','.round($y, 2);
            }
            $polylinePoints = implode(' ', $graphPoints);
        @endphp
        <div class="overflow-x-auto">
            <svg viewBox="0 0 {{ $graphWidth }} {{ $graphHeight }}" class="h-48 min-w-175 w-full" role="img" aria-label="Sales for the last 7 days">
                @for($grid = 0; $grid <= 4; $grid++)
                    @php $gridY = $graphTop + (($graphBottom - $graphTop) / 4) * $grid; @endphp
                    <line x1="20" y1="{{ $gridY }}" x2="680" y2="{{ $gridY }}" stroke="#e2e8f0" stroke-width="1" />
                @endfor
                <polyline points="{{ $polylinePoints }}" fill="none" stroke="#1d4ed8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                @foreach($dailySales->values() as $index => $day)
                    @php
                        $x = 20 + (($graphWidth - 40) / max(1, count($dailySales) - 1)) * $index;
                        $y = $graphBottom - (($day['value'] / $graphMax) * ($graphBottom - $graphTop));
                    @endphp
                    <g class="cursor-pointer">
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="5" fill="#ffffff" stroke="#1d4ed8" stroke-width="3" />
                        <title>{{ $day['label'] }}: {{ $currency }} {{ number_format($day['value'], 2) }}</title>
                    </g>
                    <text x="{{ $x }}" y="172" text-anchor="middle" font-size="11" fill="#94a3b8">{{ $day['label'] }}</text>
                @endforeach
            </svg>
        </div>
    </section>

    <section class="admin-table sales-table overflow-hidden rounded-xl border border-slate-200 bg-white">
        <h2 class="table-title">Sales transactions <span>{{ number_format($recentSales->total()) }}</span>
            <span wire:loading.delay role="status" aria-label="Updating transactions"><x-icon name="loader-circle" class="animate-spin" /></span>
        </h2>
        <div class="table-filters">
            <label class="table-field lookup">
                <span>Search transactions</span>
                <span class="table-input">
                    <x-icon name="search" />
                    <input type="search" wire:model.live.debounce.300ms="saleSearch" maxlength="100" autocomplete="off" placeholder="Customer, transaction, item or method">
                </span>
            </label>
            <x-table-select label="Sort by" field="saleOrder" icon="list-filter">
                <option value="newest">Newest first</option>
                <option value="oldest">Oldest first</option>
                <option value="high">Highest amount</option>
                <option value="low">Lowest amount</option>
            </x-table-select>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-y bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="py-3">Transaction / Customer</th><th class="py-3">Items</th><th class="py-3">Payment</th><th class="py-3">Date</th><th class="py-3 text-right">Amount</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($recentSales as $sale)
                        <tr wire:key="sale-{{ $sale->id }}" class="sale-row">
                            <td class="py-3 font-semibold">{{ $sale->receiptNumber() }}
                                <span class="mt-1 block max-w-[15rem] break-words text-xs font-normal text-slate-600">{{ $sale->customer?->name ?? $sale->walk_in_name ?? 'Unassigned' }}</span>
                            </td>
                            <td class="max-w-xs py-3"><span class="line-clamp-2 text-slate-600">{{ $sale->description }}</span></td>
                            <td class="py-3 text-slate-500">{{ $sale->payment_method }}</td>
                            <td class="py-3 text-slate-500">{{ $sale->created_at->timezone($timezone)->format('M d, Y h:i A') }}</td>
                            <td class="py-3 text-right font-bold">{{ $sale->currency }} {{ number_format($sale->subtotal, 2) }}
                                <div class="mt-1"><x-receipt-link :sale-id="$sale->id" /></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-400">{{ trim($saleSearch) === '' ? 'No sales transactions yet.' : 'No transactions match your search.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $recentSales->onEachSide(1)->links('partials.table-pagination') }}
    </section>
</div>
