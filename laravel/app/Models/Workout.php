<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workout extends Model
{
    protected $fillable = ['date', 'type', 'duration', 'calories_burned', 'notes', 'mood'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'duration' => 'integer', 'calories_burned' => 'integer'];
    }
}
