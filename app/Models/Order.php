<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    // 3 Official States
    const STATUS_COOKING = 'cooking'; // En curso / En Cocina
    const STATUS_READY = 'ready';     // Listas para servir
    const STATUS_PAID = 'paid';       // Cobradas

    protected $fillable = [
        'order_number',
        'dining_table_id',
        'table_name',
        'user_id',
        'cash_collection_id',
        'status',
        'notes',
        'total',
        'dispatched_at',
        'paid_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'dispatched_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    protected $appends = [
        'elapsed_minutes',
        'elapsed_seconds',
        'timer_status',
        'status_label',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashCollection(): BelongsTo
    {
        return $this->belongsTo(CashCollection::class, 'cash_collection_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function kitchenItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->where('destination', Category::DEST_KITCHEN);
    }

    public function barItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->where('destination', Category::DEST_BAR);
    }

    public function pendingCancellation()
    {
        return $this->hasOne(CancellationLog::class, 'order_id')
            ->where('type', 'order')
            ->where('status', CancellationLog::STATUS_PENDING)
            ->latestOfMany();
    }

    /**
     * Recalculate the total of the order based on its current items.
     */
    public function recalculateTotal(): float
    {
        $newTotal = (float) $this->items()->sum(DB::raw('price * quantity'));
        $this->total = $newTotal;
        $this->save();

        return $newTotal;
    }

    /**
     * Synchronize the parent order status based on its items' readiness (Cocina + Bar).
     */
    public function syncStatusFromItems(): void
    {
        if ($this->status === self::STATUS_PAID) {
            return;
        }

        $totalItems = $this->items()->count();
        if ($totalItems === 0) {
            return;
        }

        $pendingCount = $this->items()->where('status', '!=', 'ready')->count();

        if ($pendingCount === 0) {
            $this->status = self::STATUS_READY;
            $this->dispatched_at = $this->dispatched_at ?: Carbon::now();
        } else {
            $this->status = self::STATUS_COOKING;
        }

        $this->save();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_COOKING => 'En curso / En Cocina',
            self::STATUS_READY => 'Lista para servir',
            self::STATUS_PAID => 'Cobrada',
            default => 'En curso / En Cocina',
        };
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
     * Configurable Kitchen/Bar Semáforo Rule:
     * - < yellow: blanco
     * - yellow a red: amarillo
     * - > red: rojo
     */
    public function getTimerStatusAttribute(): string
    {
        $minutes = $this->elapsed_minutes;
        $settings = RestaurantSetting::getSettings();
        $yellow = $settings->timer_yellow_minutes;
        $red = $settings->timer_red_minutes;

        if ($minutes < $yellow) {
            return 'white';
        } elseif ($minutes <= $red) {
            return 'yellow';
        } else {
            return 'red';
        }
    }
}
