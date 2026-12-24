<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = [
        'credit_card' => 'Credit card',
        'cash' => 'Cash',
        'gcash' => 'GCash',
        'bank_transfer' => 'Bank transfer',
    ];

    protected $fillable = ['user_id', 'recorded_by', 'amount', 'payment_date', 'method', 'submission_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'payment_date' => 'immutable_datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeInMonth(Builder $query, CarbonImmutable $start): Builder
    {
        return $query->where('payment_date', '>=', $start)
            ->where('payment_date', '<', $start->addMonth());
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ($this->method ?: 'Unspecified');
    }
}
