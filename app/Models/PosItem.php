<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PosItem extends Model
{
    use HasFactory, SoftDeletes;

    public const ICONS = [
        'package' => 'Package',
        'id-card' => 'Membership',
        'calendar-days' => 'Calendar',
        'activity' => 'Training',
        'dumbbell' => 'Dumbbell',
        'shirt' => 'Shirt',
        'cup-soda' => 'Drink',
        'ticket' => 'Pass',
        'shopping-bag' => 'Merchandise',
    ];

    // Translate previously saved icon names without rewriting any product records.
    public function lucideIcon(): string
    {
        $name = preg_replace('/^.*fa-/', '', (string) $this->icon);
        return match ($name) {
            'person-running', 'running' => 'activity',
            'bottle-water' => 'cup-soda',
            default => isset(self::ICONS[$name]) ? $name : 'package',
        };
    }

    protected $fillable = ['name', 'price', 'icon', 'membership_days'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'membership_days' => 'integer',
            'stock_on_hand' => 'integer', 'low_stock_threshold' => 'integer', 'unit_cost' => 'decimal:2',
        ];
    }
}
