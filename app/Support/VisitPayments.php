<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VisitPayments
{
    public static function pending(): Builder
    {
        return Attendance::presentMembers()->where('payment_status', 'pending')->whereNull('sale_id');
    }

    public static function cents(mixed $value): ?int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', (string) $value, $parts)) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    private static function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** Only a saved customer ID can group visits. A walk-in name is not a unique identifier. */
    public static function review(int $id): array
    {
        $first = self::pending()->with('user:id,name,email')->find($id);
        if (! $first) {
            throw ValidationException::withMessages(['balance' => 'This visit is no longer pending. Refresh the list.']);
        }
        $query = self::pending()->where('currency', $first->currency);
        if ($first->user_id === null) {
            $query->whereKey($id);
        } else {
            $query->where('user_id', $first->user_id);
        }
        $visits = $query->orderBy('date')->orderBy('id')->get()->mapWithKeys(fn ($visit) => [
            $visit->id => ['date' => $visit->date->toDateString(), 'amount' => $visit->amount],
        ])->all();

        if (! $visits) {
            throw ValidationException::withMessages(['balance' => 'These visits are no longer pending.']);
        }

        return [
            'customer' => $first->user_id, 'walkIn' => $first->walk_in_name,
            'name' => $first->user?->name ?? $first->walk_in_name,
            'email' => $first->user?->email, 'currency' => $first->currency, 'visits' => $visits,
        ];
    }

    /** Recheck every selected row under lock before writing any part of the payment. */
    public static function collect(array $review, array $selected, array $amounts, string $method): Sale
    {
        if (! $selected || ! in_array($method, VisitLedger::METHODS, true)) {
            throw ValidationException::withMessages(['balance' => 'Select visits and a payment method.']);
        }

        return DB::transaction(function () use ($review, $selected, $amounts, $method) {
            $visits = self::pending()->whereKey($selected)->orderBy('id')->lockForUpdate()->get();
            $conflict = ['balance' => 'These visits changed or were already paid. Close this window and review the balance again.'];
            if ($visits->count() !== count($selected)) {
                throw ValidationException::withMessages($conflict);
            }

            foreach ($visits as $visit) {
                $original = $review['visits'][$visit->id] ?? null;
                if (! $original || $visit->user_id !== $review['customer'] || $visit->currency !== $review['currency']
                    || $visit->walk_in_name !== $review['walkIn'] || $visit->amount !== $original['amount']
                    || $visit->date->toDateString() !== $original['date']) {
                    throw ValidationException::withMessages($conflict);
                }
                $cents = self::cents($visit->amount ?? $amounts[$visit->id] ?? null);
                if (! $cents) {
                    throw ValidationException::withMessages(["amounts.$visit->id" => 'Enter a positive amount with up to two decimal places.']);
                }
                $visit->amount = self::decimal($cents);
            }

            $sale = self::record($visits->sortBy('date')->values()->all(), $method);
            foreach ($visits as $visit) {
                $visit->update(['sale_id' => $sale->id, 'payment_status' => 'paid']);
            }

            return $sale;
        }, 3);
    }

    /** @param non-empty-list<Attendance> $visits */
    public static function record(array $visits, string $method): Sale
    {
        $first = $visits[0];
        $items = [];
        $total = 0;
        foreach ($visits as $visit) {
            $cents = self::cents($visit->amount);
            if (! $cents || $total + $cents > 999999999999) {
                throw ValidationException::withMessages(['balance' => 'The total is outside the supported payment range.']);
            }
            $total += $cents;
            $items[] = [
                'name' => 'Gym visit · '.$visit->date->toDateString(),
                'quantity' => 1, 'price' => self::decimal($cents),
            ];
        }

        return Sale::create([
            'user_id' => auth()->id(), 'customer_id' => $first->user_id, 'walk_in_name' => $first->walk_in_name,
            'description' => count($items) === 1 ? $items[0]['name'] : count($items).' gym visits',
            'items' => $items, 'subtotal' => self::decimal($total),
            'currency' => $first->currency, 'payment_method' => $method,
        ]);
    }
}
