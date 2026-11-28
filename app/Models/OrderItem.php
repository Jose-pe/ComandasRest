<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'dish_id',
        'dish_name',
        'destination',
        'price',
        'quantity',
        'notes',
        'status',
        'dispatched_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'dispatched_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (OrderItem $item) {
            if (empty($item->destination)) {
                $dish = $item->dish_id ? Dish::with('category')->find($item->dish_id) : null;
                if ($dish && $dish->category) {
                    $item->destination = $dish->category->destination ?: Category::detectDestinationFromName($dish->category->name);
                } else {
                    $item->destination = Category::detectDestinationFromName($item->dish_name ?? '');
                }
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }

    public function pendingCancellation()
    {
        return $this->hasOne(CancellationLog::class, 'order_item_id')
            ->where('type', 'item')
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latestOfMany();
    }

    public function getSubtotalAttribute(): float
    {
        return (float) ($this->price * $this->quantity);
    }
}
