<?php

use App\Livewire\AdminComponent;
use App\Livewire\WithTablePagination;
use App\Models\Attendance;
use App\Models\PosItem;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Support\Inventory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

new class extends AdminComponent
{
    use WithTablePagination;

    #[Locked]
    public bool $history = false;
    #[Locked]
    public array $editing = [];
    public string $search = '';
    public string $filter = '';
    public string $kind = '';
    public string $quantity = '';
    public string $unitCost = '';
    public string $threshold = '5';
    public string $note = '';

    public function mount(): void
    {
        $this->history = request('tab') === 'history';
    }

    public function updated(string $field): void
    {
        if (in_array($field, ['search', 'filter'], true)) {
            $this->resetPage();
        } elseif ($field === 'kind') {
            $this->quantity = '';
            $this->resetErrorBag();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'filter');
        $this->resetPage();
    }

    public function openStock(int $id): void
    {
        $this->closeStock();
        $item = PosItem::whereNull('membership_days')->findOrFail($id);
        $this->editing = Inventory::snapshot($item);
        $this->kind = $item->stock_on_hand === null ? 'opening' : 'restock';
        $this->threshold = (string) ($item->low_stock_threshold ?? 5);
        if ($item->cost_currency === $this->editing['currency']) {
            $this->unitCost = (string) $item->unit_cost;
        } elseif ($item->stock_on_hand !== null) {
            $this->kind = 'settings';
        }
    }

    public function closeStock(): void
    {
        $this->reset('editing', 'kind', 'quantity', 'unitCost', 'threshold', 'note');
        $this->resetErrorBag();
    }

    public function saveStock(): void
    {
        if (! $this->editing) {
            return;
        }
        $this->note = trim($this->note);
        $data = $this->validate([
            'kind' => ['required', Rule::in(['opening', 'restock', 'count', 'settings', 'stop'])],
            'quantity' => ['exclude_unless:kind,opening,restock,count', 'required', 'integer',
                'min:'.($this->kind === 'restock' ? 1 : 0), 'max:'.Inventory::MAX_UNITS],
            'unitCost' => 'exclude_if:kind,stop|required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'threshold' => 'exclude_if:kind,stop|required|integer|min:0|max:'.Inventory::MAX_UNITS,
            'note' => 'required_if:kind,count,stop|nullable|string|max:255',
        ], ['note.required_if' => 'Enter a reason for this change.']);

        Inventory::adjust($this->editing, $this->kind, $data);
        session()->flash('stockSaved', 'Inventory updated for '.$this->editing['name'].'.');
        $this->closeStock();
        $this->resetPage();
    }

    public function with(): array
    {
        $items = PosItem::whereNull('membership_days');
        $counts = (clone $items)->selectRaw('COUNT(stock_on_hand) AS tracked,
            COUNT(CASE WHEN stock_on_hand > 0 AND stock_on_hand <= low_stock_threshold THEN 1 END) AS low,
            COUNT(CASE WHEN stock_on_hand = 0 THEN 1 END) AS empty_count')->first();
        $term = trim(mb_substr($this->search, 0, 100));
        if ($this->history) {
            $rows = StockMovement::with('admin:id,name')->latest('id')
                ->when($term !== '', fn ($q) => $q->where('item_name', 'like', '%'.$term.'%'))
                ->when($this->filter !== '', fn ($q) => $q->where('kind', $this->filter));
        } else {
            $rows = $items->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.$term.'%'));
            match ($this->filter) {
                'tracked' => $rows->whereNotNull('stock_on_hand'),
                'low' => $rows->where('stock_on_hand', '>', 0)->whereColumn('stock_on_hand', '<=', 'low_stock_threshold'),
                'out' => $rows->where('stock_on_hand', 0),
                'off' => $rows->whereNull('stock_on_hand'),
                default => null,
            };
            $rows->orderByRaw('CASE WHEN stock_on_hand IS NULL THEN 2 WHEN stock_on_hand <= low_stock_threshold THEN 0 ELSE 1 END')
                ->orderBy('name')->orderBy('id');
        }

        return [
            'rows' => $rows->paginate($this->perPage), 'counts' => $counts,
            'currency' => SystemSetting::getValue('currency', 'PHP'), 'zone' => Attendance::todayAtGym()->timezone,
        ];
    }
};
?>

<div>
    <header class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Inventory</h1>
            <p class="mt-1 text-sm text-slate-500">Track physical products sold through POS. Leave services untracked.</p>
        </div>
        <a href="{{ route('pos') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-3 text-sm font-semibold text-white"><x-icon name="shopping-bag" /> Open POS</a>
    </header>
    @if(session('stockSaved'))
        <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('stockSaved') }}</p>
    @endif
    @if(!$history)
        <div class="mb-6 grid grid-cols-3 gap-3">
            @foreach(['tracked' => ['Tracked items', $counts->tracked, 'package', 'bg-blue-50 text-blue-700'], 'low' => ['Low stock', $counts->low, 'circle-alert', 'bg-amber-50 text-amber-700'], 'out' => ['Out of stock', $counts->empty_count, 'x', 'bg-rose-50 text-rose-700']] as $key => [$title, $count, $icon, $tone])
                <button type="button" wire:click="$set('filter', '{{ $filter === $key ? '' : $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                    class="flex items-center justify-between gap-2 rounded-xl border bg-white p-3 text-left hover:border-blue-300 sm:p-5 {{ $filter === $key ? 'border-blue-500 ring-1 ring-blue-500' : 'border-slate-200' }}">
                    <span><span class="block text-xs font-semibold text-slate-500">{{ $title }}</span><span class="mt-1 block text-2xl font-bold">{{ $count }}</span></span>
                    <span class="hidden h-10 w-10 place-items-center rounded-xl sm:grid {{ $tone }}"><x-icon :name="$icon" size="19" /></span>
                </button>
            @endforeach
        </div>
    @endif
    <section class="admin-table overflow-hidden rounded-xl border border-slate-200 bg-white">
        <nav class="flex gap-5 border-b border-slate-200 px-5 text-sm font-semibold" aria-label="Inventory">
            @foreach(['products' => 'Products', 'history' => 'Stock history'] as $tab => $label)
                @php $active = ($tab === 'history') === $history; @endphp
                <a href="{{ route('inventory', ['tab' => $tab]) }}" @if($active) aria-current="page" @endif
                   class="border-b-2 py-4 {{ $active ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-900' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="table-filters">
            <label class="table-field lookup">
                <span>Search products</span>
                <span class="table-input"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="Product name"></span>
            </label>
            <x-table-select field="filter" :label="$history ? 'Movement' : 'Stock status'" icon="list-filter">
                <option value="">{{ $history ? 'All movements' : 'All products' }}</option>
                @foreach(($history ? \App\Models\StockMovement::LABELS : ['tracked' => 'Tracked', 'low' => 'Low stock', 'out' => 'Out of stock', 'off' => 'Untracked']) as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-table-select>
            <button type="button" class="table-clear" wire:click="clearFilters" title="Clear filters" aria-label="Clear filters"><x-icon name="rotate-ccw" /></button>
        </div>
        <div class="divide-y divide-slate-100 border-t">
            @forelse($rows as $item)
                @if($history)
                    <div wire:key="movement-{{ $item->id }}" class="grid items-center gap-3 px-5 py-4 text-sm lg:grid-cols-[1.25fr_1.2fr_auto]">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $item->item_name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $item->created_at->timezone($zone)->format('M j, Y · g:i A') }} · {{ $item->admin?->name ?? 'Admin' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-medium">{{ \App\Models\StockMovement::LABELS[$item->kind] }}
                                @if($item->sale_id)<x-receipt-link :sale-id="$item->sale_id" />@endif
                            </p>
                            <p class="mt-1 break-words text-xs text-slate-500">{{ $item->currency }} {{ number_format($item->unit_cost, 2) }} per unit @if($item->note) · {{ $item->note }} @endif</p>
                        </div>
                        <div class="tabular-nums lg:text-right">
                            <p class="font-bold {{ $item->quantity_change < 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $item->quantity_change > 0 ? '+' : '' }}{{ number_format($item->quantity_change) }}</p>
                            <p class="text-xs text-slate-500">{{ $item->balance === null ? 'Untracked' : number_format($item->balance).' on hand' }}</p>
                        </div>
                    </div>
                @else
                    <div wire:key="product-{{ $item->id }}" class="grid items-center gap-3 px-5 py-4 text-sm lg:grid-cols-[1.4fr_1fr_1fr_auto]">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600"><x-icon :name="$item->lucideIcon()" size="19" /></span>
                            <div class="min-w-0">
                                <p class="break-words font-semibold">{{ $item->name }}</p>
                                <p class="text-xs text-slate-500">Price {{ $currency }} {{ number_format($item->price, 2) }}</p>
                            </div>
                        </div>
                        <div>@include('partials.stock-status')</div>
                        <div class="text-xs text-slate-500">
                            @if($item->stock_on_hand !== null)
                                <p class="{{ $currency !== $item->cost_currency ? 'text-amber-700' : '' }}">Unit cost {{ $item->cost_currency }} {{ number_format($item->unit_cost, 2) }}</p>
                                <p>{{ $currency !== $item->cost_currency ? 'Update cost for '.$currency : 'Low at '.$item->low_stock_threshold.' or fewer' }}</p>
                            @endif
                        </div>
                        <button type="button" wire:click="openStock({{ $item->id }})" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                            <x-icon :name="$item->stock_on_hand === null ? 'plus' : 'sliders-horizontal'" />{{ $item->stock_on_hand === null ? 'Track stock' : 'Adjust stock' }}
                        </button>
                    </div>
                @endif
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-500">{{ $history ? 'No stock movements found.' : 'No matching products. Add products in POS / Billing.' }}</p>
            @endforelse
        </div>
        {{ $rows->onEachSide(1)->links('partials.table-pagination') }}
    </section>
    @if($editing)
        @include('partials.stock-dialog')
    @endif
</div>
