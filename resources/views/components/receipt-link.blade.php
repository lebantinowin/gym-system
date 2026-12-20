@props(['saleId'])
<a href="{{ route('receipts.show', $saleId) }}" target="_blank" rel="noopener"
   title="View and print receipt #{{ $saleId }}" aria-label="View and print receipt #{{ $saleId }}"
   {{ $attributes->class('inline-flex shrink-0 items-center gap-1.5 rounded-lg text-xs font-semibold text-blue-700 hover:underline') }}>
    <x-icon name="printer" size="15" /> Receipt
</a>
