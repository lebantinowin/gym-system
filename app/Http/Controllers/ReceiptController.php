<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Response;

class ReceiptController extends Controller
{
    public function __invoke(Sale $sale): Response
    {
        $sale->load(['customer:id,name', 'cashier:id,name', 'membership']);
        $settings = $sale->receipt_details ?? Sale::receiptSettings();
        $zone = $settings['timezone'] ?? config('app.timezone');
        $zone = in_array($zone, timezone_identifiers_list(), true) ? $zone : config('app.timezone');

        return response()->view('pages.receipt', [
            'sale' => $sale,
            'settings' => $settings,
            'paidAt' => $sale->created_at?->timezone($zone),
            'items' => $sale->items ?: [['name' => $sale->description, 'quantity' => 1, 'price' => $sale->subtotal]],
        ])->header('Cache-Control', 'private, no-store');
    }
}
