<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['sku', 'name', 'price_cents', 'stock', 'active'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'stock' => 'integer', 'active' => 'boolean'];
    }
}
