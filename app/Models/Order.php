<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'dining_table_id',
        'table_name',
        'user_id',
        'status',
        'notes',
        'total',
        'dispatched_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'dispatched_at' => 'datetime',
    ];

    protected $appends = [
        'elapsed_minutes',
        'elapsed_seconds',
        'timer_status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Elapsed minutes since order creation or until dispatch.
     */
    public function getElapsedMinutesAttribute(): int
    {
        $endTime = $this->dispatched_at ?: Carbon::now();
        return (int) $this->created_at->diffInMinutes($endTime);
    }

    /**
     * Total elapsed seconds for high-precision live countdown.
     */
    public function getElapsedSecondsAttribute(): int
    {
        $endTime = $this->dispatched_at ?: Carbon::now();
        return (int) $this->created_at->diffInSeconds($endTime);
    }

    /**
     * Requirement:
     * - De 1 a 10 minutos: blanco
     * - De 10 a 15 minutos: amarillo
     * - Pasado los 15 minutos: rojo
     */
    public function getTimerStatusAttribute(): string
    {
        $minutes = $this->elapsed_minutes;

        if ($minutes < 10) {
            return 'white';
        } elseif ($minutes <= 15) {
            return 'yellow';
        } else {
            return 'red';
        }
    }
}
