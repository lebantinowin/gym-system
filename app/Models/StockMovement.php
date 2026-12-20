<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const LABELS = [
        'opening' => 'Opening stock', 'restock' => 'Restock', 'count' => 'Stock count',
        'settings' => 'Cost or threshold', 'sale' => 'Sale', 'stop' => 'Tracking stopped',
    ];

    protected $fillable = [
        'pos_item_id', 'item_name', 'recorded_by', 'sale_id', 'kind',
        'quantity_change', 'balance', 'unit_cost', 'currency', 'note',
    ];

    protected function casts(): array
    {
        return ['quantity_change' => 'integer', 'balance' => 'integer', 'unit_cost' => 'decimal:2'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }
}
