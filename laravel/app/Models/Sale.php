<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'checkout_token', 'cashier_id', 'member_id', 'cashier_name', 'customer_name', 'currency', 'payment_method', 'total_cents',
    ];

    protected function casts(): array
    {
        return ['total_cents' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
