<?php

namespace App\Models;

use App\Support\MemberCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $attributes = ['membership_status' => 'member'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'goal',
        'role',
        'fitness_goal',
        'weight',
        'height',
        'last_login',
        'profile_picture',
        'gender',
        'birth_date',
        'membership_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login' => 'datetime',
            'password' => 'hashed',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'birth_date' => 'date',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canUseCard(): bool
    {
        return $this->exists && ! $this->trashed() && $this->role === 'user' && $this->membership_status === 'member';
    }

    public function memberCode(): ?string
    {
        return $this->canUseCard() ? MemberCode::format($this->getKey()) : null;
    }

    public function scopeMatchingMember(Builder $query, string $term): Builder
    {
        $term = trim($term);
        $id = MemberCode::parse($term);

        return $query->where('role', 'user')->where(function (Builder $match) use ($term, $id) {
            $match->where('name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%');
            if ($id !== null) {
                $match->orWhere(fn (Builder $card) => $card->where('id', $id)->where('membership_status', 'member'));
            }
        });
    }

    public function membershipTerms(): HasMany
    {
        return $this->hasMany(MembershipTerm::class)->orderByDesc('ends_on');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
