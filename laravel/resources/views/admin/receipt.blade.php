<x-layouts.app>
    @php($brand = \App\Models\SiteSetting::current())
    <div class="page-heading no-print">
        <a href="{{ route('admin.pos') }}">Back to register</a>
        <button type="button" class="secondary" onclick="window.print()">Print receipt</button>
    </div>

    <article class="panel receipt">
        <header class="workout-row">
            <div>
                <h1>{{ $brand->name }}</h1>
                @if ($brand->address) <p>{{ $brand->address }}</p> @endif
                @if ($brand->contact_email) <p>{{ $brand->contact_email }}</p> @endif
            </div>
            @include('layouts.brand-mark')
        </header>
        <h2>Receipt #{{ $sale->id }}</h2>
        <dl class="receipt-details">
            <div><dt>Date</dt><dd>{{ $sale->created_at->format('M j, Y H:i') }}</dd></div>
            <div><dt>Customer</dt><dd>{{ $sale->customer_name ?? 'Walk-in' }}</dd></div>
            <div><dt>Cashier</dt><dd>{{ $sale->cashier_name }}</dd></div>
            <div><dt>Payment method</dt><dd>{{ $method }}</dd></div>
        </dl>
        <table>
            <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Unit price</th><th scope="col">Amount</th></tr></thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>{{ $item->name }}<br><small>{{ $item->sku }}</small></td><td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->unit_price_cents / 100, 2) }}</td>
                        <td>{{ number_format($item->unit_price_cents * $item->quantity / 100, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="sale-total"><span>Total</span><strong>{{ $sale->currency }} {{ number_format($sale->total_cents / 100, 2) }}</strong></p>
    </article>
</x-layouts.app>
