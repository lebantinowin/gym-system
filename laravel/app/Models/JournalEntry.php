<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    protected $fillable = ['date', 'mood', 'weight', 'chest', 'waist', 'hips', 'notes'];

    protected function date(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'weight' => 'decimal:2',
            'chest' => 'decimal:2',
            'waist' => 'decimal:2',
            'hips' => 'decimal:2',
            'archived' => 'boolean',
            'starred' => 'boolean',
        ];
    }
}
