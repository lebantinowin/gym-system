<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleReceiptController
{
    public function __invoke(Sale $sale): View
    {
        Gate::authorize('access-admin');

        return view('admin.receipt', [
            'sale' => $sale->load('items'),
            'method' => Payment::METHODS[$sale->payment_method] ?? $sale->payment_method,
        ]);
    }
}
