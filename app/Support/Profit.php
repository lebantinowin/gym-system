<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

final class Profit
{
    public static function currencies(): Collection
    {
        return collect([SystemSetting::getValue('currency', 'PHP')])
            ->merge(Sale::distinct()->pluck('currency'))->merge(Expense::distinct()->pluck('currency'))->unique();
    }

    /** Inclusive gym calendar days. Round each stored money value into cents before summing. */
    public static function summary(Carbon $from, Carbon $through, string $currency): array
    {
        $start = $from->copy()->startOfDay()->timezone(config('app.timezone'));
        $end = $through->copy()->startOfDay()->addDay()->timezone(config('app.timezone'));
        $sales = Sale::where('sales.currency', $currency)
            ->where('sales.created_at', '>=', $start)->where('sales.created_at', '<', $end);

        $revenue = (int) (clone $sales)->selectRaw('SUM(ROUND(sales.subtotal * 100)) AS cents')->value('cents');
        // Link to the sale date, including mixed membership/product checkouts. Never use today's costs.
        $cost = (int) (clone $sales)->join('stock_movements as m', 'm.sale_id', '=', 'sales.id')
            ->where('m.kind', 'sale')->where('m.currency', $currency)
            ->selectRaw('SUM(ROUND(m.unit_cost * 100) * (0 - m.quantity_change)) AS cents')->value('cents');

        $expenses = (int) Expense::where('currency', $currency)->whereNull('voided_at')
            ->whereBetween('spent_on', [$from->toDateString(), $through->toDateString()])
            ->selectRaw('SUM(ROUND(amount * 100)) AS cents')->value('cents');

        return [
            'revenue' => $revenue, 'cost' => $cost, 'expenses' => $expenses,
            'net' => $revenue - $cost - $expenses,
        ];
    }
}
