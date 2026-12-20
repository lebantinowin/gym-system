<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Attendance extends Model
{
    protected $table = 'attendance';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d';

    protected $fillable = [
        'user_id', 'date', 'check_in_time', 'visitor_type', 'attended', 'walk_in_name', 'payment_status', 'amount', 'currency', 'sale_id', 'visit_token',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'attended' => 'integer', 'amount' => 'decimal:2'];
    }

    public static function todayAtGym(): Carbon
    {
        return self::nowAtGym()->startOfDay();
    }

    public static function nowAtGym(): Carbon
    {
        $timezone = SystemSetting::getValue('timezone', config('app.timezone'));

        return now(in_array($timezone, timezone_identifiers_list(), true) ? $timezone : config('app.timezone'));
    }

    public function timeLabel(): ?string
    {
        return $this->check_in_time ? Carbon::createFromFormat('!H:i:s', $this->check_in_time, 'UTC')->format('g:i A') : null;
    }

    public function visitorLabel(): string
    {
        return match ($this->visitor_type) {
            'walk_in' => 'Walk-in',
            'member' => 'Member',
            'non_member' => 'Non-member',
            default => $this->walk_in_name && $this->walk_in_name !== 'Deleted customer' ? 'Walk-in' : 'Not recorded',
        };
    }

    public function scopePresentMembers(Builder $query): Builder
    {
        return $query->where('attended', 1)
            ->where(fn (Builder $visits) => $visits->whereNotNull('walk_in_name')
                ->orWhereHas('user', fn (Builder $users) => $users->where('role', 'user')));
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        // Visits and pending payments remain in the ledger while a profile is in the bin.
        return $this->belongsTo(User::class)->withTrashed();
    }
}
