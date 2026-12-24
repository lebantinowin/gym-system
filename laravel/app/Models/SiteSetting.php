<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public const CURRENCIES = ['USD', 'PHP', 'EUR', 'GBP', 'CAD', 'AUD', 'SGD', 'MYR', 'CNY'];

    protected $fillable = ['name', 'accent_color', 'sidebar_color', 'currency', 'logo_path', 'contact_email', 'address'];

    public static function current(): self
    {
        return self::query()->findOrFail(1);
    }

    public function foreground(string $hex): string
    {
        $channels = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        $luminance = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;

        return $luminance > 0.179 ? '#000000' : '#ffffff';
    }
}
