<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DiningTable extends Model
{
    use HasFactory;

    protected $table = 'dining_tables';

    protected $fillable = [
        'table_number',
        'capacity',
        'status', // 'available', 'occupied', 'reserved'
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'dining_table_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(TableReservation::class, 'dining_table_id');
    }

    public function activeReservation(): HasOne
    {
        return $this->hasOne(TableReservation::class, 'dining_table_id')
            ->where('status', TableReservation::STATUS_RESERVED)
            ->whereDate('reservation_date', '>=', Carbon::today()->toDateString())
            ->orderBy('reservation_date', 'asc')
            ->orderBy('reservation_time', 'asc');
    }

    /**
     * Active orders for this table (Cooking or Ready to serve, not yet Paid).
     */
    public function activeOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'dining_table_id')
            ->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY]);
    }

    public function activeOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'dining_table_id')
            ->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])
            ->latestOfMany();
    }

    public function seatedReservations(): HasMany
    {
        return $this->hasMany(TableReservation::class, 'dining_table_id')
            ->where('status', TableReservation::STATUS_SEATED)
            ->orderByDesc('resolved_at')
            ->orderByDesc('id');
    }

    public function latestPaidOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'dining_table_id')
            ->where('status', Order::STATUS_PAID)
            ->whereNotNull('paid_at')
            ->latestOfMany('paid_at');
    }

    /**
     * Total sum of all active orders belonging to this table.
     */
    public function getActiveOrdersTotalAttribute(): float
    {
        if ($this->relationLoaded('activeOrders')) {
            return (float) $this->activeOrders->sum('total');
        }

        return (float) $this->activeOrders()->sum('total');
    }

    /**
     * Count of active orders for this table.
     */
    public function getActiveOrdersCountAttribute(): int
    {
        if ($this->relationLoaded('activeOrders')) {
            return $this->activeOrders->count();
        }

        return (int) $this->activeOrders()->count();
    }

    /**
     * Check if all active orders on this table are Ready to Serve ('ready').
     * Requirement: "los botones de ver y cobrar cuenta de mesa solo pararezca cuando las comandas esten listas para servir"
     */
    public function getCanBeChargedAttribute(): bool
    {
        $active = $this->relationLoaded('activeOrders')
            ? $this->activeOrders
            : $this->activeOrders()->get();

        if ($active->isEmpty()) {
            return false;
        }

        return $active->every(fn (Order $order) => $order->status === Order::STATUS_READY);
    }

    /**
     * Get the waiter currently attending this table (if occupied).
     */
    public function getCurrentWaiterAttribute(): ?User
    {
        $firstOrder = $this->relationLoaded('activeOrders')
            ? $this->activeOrders->first()
            : $this->activeOrders()->with('user')->first();

        return $firstOrder ? $firstOrder->user : null;
    }

    /**
     * Get the currently active "Recibido (Sentados)" reservation on this table.
     * Requirement: "Al marcar una mesa que fue reservada y fue marcada como Recibido (Sentados)
     * se vea la ficha de la reserva y aparezca el boton de tomar pedido hasta que esta sea cobrada."
     */
    public function getCurrentSeatedReservationAttribute(): ?TableReservation
    {
        $seatedRes = $this->relationLoaded('seatedReservations')
            ? $this->seatedReservations->first()
            : $this->reservations()
                ->where('status', TableReservation::STATUS_SEATED)
                ->latest('resolved_at')
                ->latest('id')
                ->first();

        if (! $seatedRes) {
            return null;
        }

        // If the table currently has active orders (cooking or ready, not yet paid), the seated reservation is still active
        $hasActiveOrders = $this->relationLoaded('activeOrders')
            ? $this->activeOrders->isNotEmpty()
            : $this->activeOrders()->exists();

        if ($hasActiveOrders) {
            return $seatedRes;
        }

        // If no active orders exist, check if an order on this table was already paid AFTER the reservation was marked seated
        if ($seatedRes->resolved_at) {
            if ($this->relationLoaded('latestPaidOrder')) {
                $latestPaid = $this->latestPaidOrder;
                if ($latestPaid && $latestPaid->paid_at && $latestPaid->paid_at->gt($seatedRes->resolved_at)) {
                    return null;
                }
            } else {
                $wasPaidAfterSeated = $this->orders()
                    ->where('status', Order::STATUS_PAID)
                    ->whereNotNull('paid_at')
                    ->where('paid_at', '>', $seatedRes->resolved_at)
                    ->exists();

                if ($wasPaidAfterSeated) {
                    return null;
                }
            }
        }

        return $seatedRes;
    }

    /**
     * Check if the table is currently blocked by an active reservation
     * (ONLY blocked starting 20 minutes before the reservation date and time).
     */
    public function isBlockedByReservation(): bool
    {
        $res = $this->relationLoaded('activeReservation')
            ? $this->activeReservation
            : $this->activeReservation()->first();

        if (! $res) {
            return false;
        }

        return $res->isWithinBlockingWindow();
    }

    /**
     * Check if the given user (waiter or admin) is allowed to add orders, modify, or charge this table.
     */
    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $ownerOrder = $this->relationLoaded('activeOrders')
            ? $this->activeOrders->first()
            : $this->activeOrders()->first();

        if (! $ownerOrder) {
            // If table has no active orders, check if it is currently blocked by the 20-min reservation window
            if ($this->isBlockedByReservation()) {
                return false;
            }

            return true; // Table is free (even if it has a reservation > 20 mins in the future!)
        }

        return (int) $ownerOrder->user_id === (int) $user->id;
    }

    /**
     * Synchronize table availability status based on whether it has active orders
     * or an active reservation within its 20-minute blocking window.
     */
    public function syncAvailability(): void
    {
        if ($this->activeOrders()->exists()) {
            $newStatus = 'occupied';
        } else {
            $res = $this->activeReservation()->first();
            if ($res && $res->isWithinBlockingWindow()) {
                $newStatus = 'reserved';
            } else {
                $newStatus = 'available';
            }
        }

        if ($this->status !== $newStatus) {
            $this->status = $newStatus;
            $this->save();
        }
    }

    /**
     * Automatically synchronize all tables' reservation locks according to the 20-minute rule.
     */
    public static function syncAllReservationWindows(): void
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        $occupiedTableIds = Order::whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY])
            ->whereNotNull('dining_table_id')
            ->distinct()
            ->pluck('dining_table_id')
            ->all();

        $blockingReservedTableIds = TableReservation::where('status', TableReservation::STATUS_RESERVED)
            ->whereDate('reservation_date', $today)
            ->get(['id', 'dining_table_id', 'reservation_date', 'reservation_time', 'status'])
            ->filter(fn (TableReservation $res) => $res->isWithinBlockingWindow($now))
            ->pluck('dining_table_id')
            ->unique()
            ->all();

        $tables = static::all(['id', 'status']);
        $toOccupied = [];
        $toReserved = [];
        $toAvailable = [];

        foreach ($tables as $t) {
            if (in_array($t->id, $occupiedTableIds, true)) {
                if ($t->status !== 'occupied') {
                    $toOccupied[] = $t->id;
                }
            } elseif (in_array($t->id, $blockingReservedTableIds, true)) {
                if ($t->status !== 'reserved') {
                    $toReserved[] = $t->id;
                }
            } elseif ($t->status === 'reserved') {
                $toAvailable[] = $t->id;
            }
        }

        if (! empty($toOccupied)) {
            static::whereIn('id', $toOccupied)->update(['status' => 'occupied']);
        }
        if (! empty($toReserved)) {
            static::whereIn('id', $toReserved)->update(['status' => 'reserved']);
        }
        if (! empty($toAvailable)) {
            static::whereIn('id', $toAvailable)->update(['status' => 'available']);
        }
    }
}
