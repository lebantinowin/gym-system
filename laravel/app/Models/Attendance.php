<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $table = 'attendance';

    protected $fillable = ['user_id', 'date', 'attended'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'attended' => 'boolean'];
    }

    protected function date(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
