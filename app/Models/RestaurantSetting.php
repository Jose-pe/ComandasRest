<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_name',
        'timer_yellow_minutes',
        'timer_red_minutes',
    ];

    protected $casts = [
        'timer_yellow_minutes' => 'integer',
        'timer_red_minutes' => 'integer',
    ];

    protected static ?self $cachedSettings = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::$cachedSettings = null);
        static::deleted(fn () => static::$cachedSettings = null);
    }

    /**
     * Singleton retrieval for restaurant settings (memoized per request).
     */
    public static function getSettings(): self
    {
        if (static::$cachedSettings !== null) {
            return static::$cachedSettings;
        }

        return static::$cachedSettings = static::firstOrCreate([], [
            'restaurant_name' => 'ComandasRest',
            'timer_yellow_minutes' => 10,
            'timer_red_minutes' => 15,
        ]);
    }
}
