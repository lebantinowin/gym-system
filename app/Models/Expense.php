<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = [
        'Rent', 'Electricity', 'Water', 'Salaries', 'Maintenance', 'Supplies',
        'Equipment', 'Marketing', 'Internet', 'Other',
    ];

    protected $fillable = [
        'entry_token', 'spent_on', 'category', 'description', 'amount', 'currency',
        'payment_method', 'recorded_by', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'voided_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by')->withTrashed();
    }
}
