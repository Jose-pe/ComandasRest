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

    /**
     * Singleton retrieval for restaurant settings.
     */
    public static function getSettings(): self
    {
        return static::firstOrCreate([], [
            'restaurant_name' => 'ComandasRest',
            'timer_yellow_minutes' => 10,
            'timer_red_minutes' => 15,
        ]);
    }
}
