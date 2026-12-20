<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->receiptNumber() }} · {{ $settings['system_name'] ?? 'Gym' }}</title>
    <x-site-icon :logo="$settings['system_logo'] ?? null" />
    <style>
        * { box-sizing:border-box }
        body { margin:0; padding:28px 14px 55px; background:#f1f5f9; color:#14223a; font:14px/1.5 'Segoe UI',sans-serif }
        main, nav { width:min(100%,460px); margin:auto }
        nav, .line, .total { display:flex; align-items:center; justify-content:space-between; gap:12px }
        nav { margin-bottom:16px }
        nav a { color:#425472; text-decoration:none; font-weight:600 }
        button { display:inline-flex; align-items:center; gap:8px; font:inherit; font-weight:600; padding:11px 16px; background:#101f37; color:white; border:none; border-radius:10px; cursor:pointer }
        button:hover { background:#1d4ed8 }
        main { padding:clamp(18px,5vw,36px); border:1px solid #dae3ef; border-radius:15px; background:white; box-shadow:0 10px 26px #182d4810; overflow-wrap:anywhere }
        header, footer { text-align:center }
        h1 { margin:0 0 4px; font-size:21px; line-height:1.25 }
        p { margin:3px 0 }
        header p, footer, small, dt, th { font-size:13px; color:#526580 }
        img { display:block; margin:0 auto 12px; width:62px; height:62px; object-fit:contain; border-radius:12px }
        .line { font-size:16px; font-weight:700; border-top:1px dashed #afbdd0; padding-top:18px; margin-top:20px }
        .paid { padding:3px 10px; font-size:12px; font-weight:700; border-radius:12px; background:#ecfdf5; color:#047857 }
        dl { display:grid; grid-template-columns:auto 1fr; gap:5px 14px; align-items:baseline; margin:12px 0 17px }
        dd { margin:0; text-align:right; font-weight:600 }
        table { width:100%; border-collapse:collapse; text-align:left; font-size:inherit }
        td, th { padding:9px 0; border-top:1px solid #e2e8f0; vertical-align:top }
        th:last-child, td:last-child { text-align:right; padding-left:8px; white-space:nowrap }
        small { display:block; margin-top:2px }
        .total { margin-top:6px; padding:14px 0; font-weight:700; font-size:17px; border-block:1px dashed #afbdd0 }
        footer { margin-top:18px; white-space:pre-line }
        .total, dd, td:last-child { font-variant-numeric:tabular-nums }
        @page { margin:0 }
        @media print {
            nav { display:none }
            body { margin:0; padding:0; background:white; font:10pt/1.35 Arial,sans-serif }
            main { width:100%; max-width:80mm; border:0; padding:5mm 4mm; border-radius:0; box-shadow:none; margin:0 auto }
            main, header p, small, dt, th, footer, .paid { color:black }
            h1 { font-size:14pt }
            header p, small, dt, th, footer { font-size:9pt }
            img { width:14mm; height:14mm }
            .line, .total { font-size:11pt; border-color:black; padding-block:3mm }
            td, th { padding-block:2mm; border-color:#999 }
            tr, dl, .total, footer { break-inside:avoid }
            .paid { border:1px solid black; background:white }
        }
    </style>
</head>
<body>
    <nav aria-label="Receipt actions">
        <a href="{{ route('payments', ['tab' => 'history']) }}">Payment history</a>
        <button type="button" onclick="window.print()"><x-icon name="printer" size="17" />Print receipt</button>
    </nav>
    <main>
        <header>
            @if(!empty($settings['system_logo']))<img alt="" src="{{ asset('storage/'.$settings['system_logo']) }}" onerror="this.hidden=true;this.style.display='none'">@endif
            <h1>{{ $settings['system_name'] ?? 'Gym' }}</h1>
            @foreach(['address', 'phone', 'email'] as $field)
                @if(!empty($settings[$field]))<p>{{ $settings[$field] }}</p>@endif
            @endforeach
        </header>
        <div class="line">Receipt {{ $sale->receiptNumber() }} <span class="paid">Paid</span></div>
        <dl>
            <dt>Date</dt><dd>{{ $paidAt?->format('M j, Y · g:i A') ?? 'Not recorded' }}</dd>
            <dt>Customer</dt><dd>{{ $sale->customer?->name ?? $sale->walk_in_name ?? 'Unassigned' }}</dd>
            <dt>Payment</dt><dd>{{ $sale->payment_method }}</dd>
            @if($sale->cashier)<dt>Cashier</dt><dd>{{ $sale->cashier->name }}</dd>@endif
        </dl>
        <table>
            <thead><tr><th>Item</th><th>Amount ({{ $sale->currency }})</th></tr></thead>
            <tbody>
                @foreach($items as $item)
                    @php
                        $qty = (int) ($item['quantity'] ?? 1);
                        $price = (float) ($item['price'] ?? 0);
                    @endphp
                    <tr>
                        <td>
                            {{ $item['name'] ?? $sale->description }}
                            @if($qty > 1)<small>{{ $qty }} × {{ number_format($price, 2) }}</small>@endif
                            @if($sale->membership && ($item['id'] ?? null) == $sale->membership->pos_item_id)
                                <small>{{ \Illuminate\Support\Carbon::parse($sale->membership->starts_on)->format('M j, Y') }} – {{ \Illuminate\Support\Carbon::parse($sale->membership->ends_on)->format('M j, Y') }}</small>
                            @endif
                        </td>
                        <td>{{ number_format($qty * $price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="total">Total paid <span>{{ $sale->currency }} {{ number_format($sale->subtotal, 2) }}</span></div>
        <footer>{{ $settings['receipt_footer'] ?? 'Thank you for training with us.' }}</footer>
    </main>
</body>
</html>
