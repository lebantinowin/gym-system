@if($record->payment_status === 'pending')
    <span class="rounded-full bg-amber-50 px-2.5 py-1 font-semibold text-amber-800">Pending</span>
@elseif($record->payment_status === 'paid')
    <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-800">Paid</span>
    @if($record->sale_id)<x-receipt-link :sale-id="$record->sale_id" />@endif
@elseif($record->payment_status === 'covered')
    <span class="rounded-full bg-blue-50 px-2.5 py-1 font-semibold text-blue-800">Covered</span>
@else
    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-600">Not recorded</span>
@endif
