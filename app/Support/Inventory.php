<?php

namespace App\Support;

use App\Models\PosItem;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Inventory
{
    public const MAX_UNITS = 999999999;

    /** Include the latest movement so a repeated adjustment cannot reapply after a count returns to the same value. */
    public static function snapshot(PosItem $item): array
    {
        return [
            'id' => $item->id, 'name' => $item->name, 'quantity' => $item->stock_on_hand,
            'unitCost' => $item->unit_cost, 'costCurrency' => $item->cost_currency,
            'threshold' => $item->low_stock_threshold,
            'currency' => SystemSetting::getValue('currency', 'PHP'),
            'movement' => StockMovement::where('pos_item_id', $item->id)->max('id'),
        ];
    }

    public static function adjust(array $expected, string $kind, array $input): void
    {
        DB::transaction(function () use ($expected, $kind, $input) {
            $item = PosItem::lockForUpdate()->find($expected['id']);
            if (! $item || $item->membership_days || self::snapshot($item) !== $expected) {
                throw ValidationException::withMessages(['stock' => 'The product or stock changed. Close and reopen this form to review the latest count.']);
            }

            $before = $item->stock_on_hand;
            $allowed = $before === null ? ['opening'] : ['restock', 'count', 'settings', 'stop'];
            if (! in_array($kind, $allowed, true) || ($kind === 'stop' && $before !== 0)) {
                throw ValidationException::withMessages(['stock' => 'Only items with zero remaining units can stop tracking.']);
            }

            $after = match ($kind) {
                'opening', 'count' => (int) $input['quantity'],
                'restock' => $before + (int) $input['quantity'],
                'stop' => null,
                'settings' => $before,
            };
            if ($after !== null && ($after < 0 || $after > self::MAX_UNITS)) {
                throw ValidationException::withMessages(['quantity' => 'The resulting count is outside the supported range.']);
            }

            $item->stock_on_hand = $after;
            $item->unit_cost = $after === null ? null : $input['unitCost'];
            $item->cost_currency = $after === null ? null : $expected['currency'];
            $item->low_stock_threshold = $after === null ? null : (int) $input['threshold'];
            $item->save();
            self::log($item, $kind, (int) $after - (int) $before, $input['note'] ?? null, null, $expected);
        }, 3);
    }

    /** Caller holds the product rows in order for the duration of the sale transaction. */
    public static function deduct(PosItem $item, int $quantity, string $currency, int $saleId): void
    {
        if ($item->stock_on_hand === null) {
            return;
        }
        if ($item->cost_currency !== $currency || $item->unit_cost === null) {
            throw ValidationException::withMessages(['cart' => "Update the unit cost of {$item->name} in Inventory for {$currency} first."]);
        }
        if ($quantity < 1 || $quantity > $item->stock_on_hand) {
            throw ValidationException::withMessages(['cart' => "Only {$item->stock_on_hand} units of {$item->name} remain. Update the cart and try again."]);
        }

        $item->stock_on_hand -= $quantity;
        $item->save();
        self::log($item, 'sale', -$quantity, null, $saleId);
    }

    private static function log(PosItem $item, string $kind, int $change, ?string $note, ?int $saleId, array $previous = []): void
    {
        StockMovement::create([
            'pos_item_id' => $item->id, 'item_name' => $item->name, 'kind' => $kind,
            'quantity_change' => $change, 'balance' => $item->stock_on_hand,
            'unit_cost' => $item->unit_cost ?? $previous['unitCost'],
            'currency' => $item->cost_currency ?? $previous['costCurrency'],
            'recorded_by' => auth()->id(), 'sale_id' => $saleId, 'note' => $note,
        ]);
    }
}
