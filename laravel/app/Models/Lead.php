<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    public const STAGES = ['new' => 'New', 'contacted' => 'Contacted', 'trial' => 'Trial', 'won' => 'Won', 'lost' => 'Lost'];

    protected $fillable = ['member_id', 'created_by', 'name', 'email', 'phone', 'source', 'stage', 'follow_up_on'];

    protected function casts(): array
    {
        return ['follow_up_on' => 'immutable_date'];
    }

    protected function followUpOn(): Attribute
    {
        return Attribute::set(fn ($value): ?string => $value === null ? null : $this->asDateTime($value)->toDateString());
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class);
    }
}
