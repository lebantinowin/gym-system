<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentExportController
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('access-admin');
        $query = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $month = CarbonImmutable::createFromFormat('!Y-m', $query['month']);

        return response()->streamDownload(function () use ($month): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'Member', 'Email', 'Amount', 'Method'], escape: '');

            foreach (Payment::query()->with('member:id,name,email')->inMonth($month)->lazyById() as $payment) {
                fputcsv($file, [
                    $payment->payment_date->format('Y-m-d H:i:s'),
                    $this->csvText($payment->member->name),
                    $this->csvText($payment->member->email),
                    $payment->amount,
                    $this->csvText($payment->methodLabel()),
                ], escape: '');
            }

            fclose($file);
        }, 'payments-'.$month->format('Y-m').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function csvText(string $value): string
    {
        return preg_match('/\A[\s\x{FEFF}]*[=+@-]|\A[\t\r\n]/u', $value) ? "'".$value : $value;
    }
}
