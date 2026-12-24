<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class NutritionLog extends Model
{
    protected $fillable = ['date', 'meal_type', 'food_item', 'calories', 'protein', 'carbs', 'fat', 'notes'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'calories' => 'integer',
            'protein' => 'decimal:2',
            'carbs' => 'decimal:2',
            'fat' => 'decimal:2',
        ];
    }

    protected function date(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }
}
