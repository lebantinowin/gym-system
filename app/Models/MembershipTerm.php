<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MembershipTerm extends Model
{
    protected $fillable = [
        'recorded_by', 'pos_item_id', 'plan_name', 'price', 'currency', 'starts_on', 'ends_on', 'sale_id',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function scopeCovering(Builder $query, string $day): Builder
    {
        return $query->where('starts_on', '<=', $day)->where('ends_on', '>=', $day);
    }
}
