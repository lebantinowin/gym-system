<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    protected $fillable = [
        'user_id',
        'customer_id',
        'walk_in_name',
        'description',
        'items',
        'subtotal',
        'currency',
        'payment_method',
        'checkout_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (Sale $sale) {
            // Keep the gym branding in effect at payment time. Customer details stay on the profile.
            $sale->receipt_details = self::receiptSettings();
        });
    }

    public static function receiptSettings(): array
    {
        $settings = SystemSetting::allGrouped();

        return array_intersect_key($settings, array_flip([
            'system_name', 'system_logo', 'address', 'phone', 'email', 'receipt_footer', 'timezone',
        ]));
    }

    public function receiptNumber(): string
    {
        return '#'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function scopeMatchingPayment(Builder $query, string $search): Builder
    {
        $term = trim(mb_substr($search, 0, 100));
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($match) use ($term) {
            $match->where('description', 'like', '%'.$term.'%')->orWhere('payment_method', 'like', '%'.$term.'%')
                ->orWhere('walk_in_name', 'like', '%'.$term.'%')
                ->orWhereHas('customer', fn ($customer) => $customer->matchingMember($term));
            if (preg_match('/^#?([0-9]+)$/D', $term, $id)) {
                $match->orWhere('id', (int) $id[1]);
            }
        });
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function membership(): HasOne
    {
        return $this->hasOne(MembershipTerm::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'receipt_details' => 'array',
            'subtotal' => 'decimal:2',
        ];
    }
}
