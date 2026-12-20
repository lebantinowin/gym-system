@php
    [$label, $tone] = match (true) {
        $item->stock_on_hand === null => ['Untracked', 'bg-slate-100 text-slate-600'],
        $item->stock_on_hand === 0 => ['Out of stock', 'bg-rose-50 text-rose-700'],
        $item->stock_on_hand <= $item->low_stock_threshold => ['Low stock · '.number_format($item->stock_on_hand).' left', 'bg-amber-50 text-amber-800'],
        default => [number_format($item->stock_on_hand).' in stock', 'bg-emerald-50 text-emerald-700'],
    };
@endphp
<span class="mt-1 inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">{{ $label }}</span>
