<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'sku', 'name', 'unit_price_cents', 'quantity'];
}
