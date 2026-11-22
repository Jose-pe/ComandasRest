<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    const DEST_KITCHEN = 'kitchen';
    const DEST_BAR = 'bar';

    protected $fillable = [
        'name',
        'icon',
        'destination',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function dishes(): HasMany
    {
        return $this->hasMany(Dish::class)->orderBy('name');
    }

    public function isBar(): bool
    {
        return $this->destination === self::DEST_BAR;
    }

    public function getDestinationLabelAttribute(): string
    {
        return $this->destination === self::DEST_BAR ? '🍹 Bar' : '🍳 Cocina';
    }

    /**
     * Auto-detect if a category name corresponds to Bar (bebidas, cocteles, limonadas, etc.)
     */
    public static function detectDestinationFromName(string $name, ?string $explicitDestination = null): string
    {
        if ($explicitDestination && in_array($explicitDestination, [self::DEST_KITCHEN, self::DEST_BAR])) {
            return $explicitDestination;
        }

        $lower = mb_strtolower($name, 'UTF-8');
        $barKeywords = ['bebida', 'coctel', 'cóctel', 'limonada', 'limoda', 'jugo', 'refresco', 'bar', 'licor', 'cerveza', 'vino', 'trago', 'café', 'cafe', 'infusion'];

        foreach ($barKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                return self::DEST_BAR;
            }
        }

        return self::DEST_KITCHEN;
    }
}
