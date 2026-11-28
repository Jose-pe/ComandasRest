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

    /**
     * Total sum of all active orders belonging to this table.
     */
    public function getActiveOrdersTotalAttribute(): float
    {
        return (float) $this->activeOrders()->sum('total');
    }

    /**
     * Count of active orders for this table.
     */
    public function getActiveOrdersCountAttribute(): int
    {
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
        $firstOrder = $this->activeOrders->first() ?? $this->activeOrders()->with('user')->first();
        return $firstOrder ? $firstOrder->user : null;
    }

    /**
     * Get the currently active "Recibido (Sentados)" reservation on this table.
     * Requirement: "Al marcar una mesa que fue reservada y fue marcada como Recibido (Sentados)
     * se vea la ficha de la reserva y aparezca el boton de tomar pedido hasta que esta sea cobrada."
     */
    public function getCurrentSeatedReservationAttribute(): ?TableReservation
    {
        $seatedRes = $this->reservations()
            ->where('status', TableReservation::STATUS_SEATED)
            ->latest('resolved_at')
            ->latest('id')
            ->first();

        if (! $seatedRes) {
            return null;
        }

        // If the table currently has active orders (cooking or ready, not yet paid), the seated reservation is still active
        if ($this->activeOrders()->exists()) {
            return $seatedRes;
        }

        // If no active orders exist, check if an order on this table was already paid AFTER the reservation was marked seated
        if ($seatedRes->resolved_at) {
            $wasPaidAfterSeated = $this->orders()
                ->where('status', Order::STATUS_PAID)
                ->whereNotNull('paid_at')
                ->where('paid_at', '>', $seatedRes->resolved_at)
                ->exists();

            if ($wasPaidAfterSeated) {
                return null;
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

        $ownerOrder = $this->activeOrders()->first();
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
        $tables = static::with(['activeReservation', 'activeOrders'])->get();
        foreach ($tables as $t) {
            if ($t->activeOrders->isNotEmpty()) {
                if ($t->status !== 'occupied') {
                    $t->update(['status' => 'occupied']);
                }
            } elseif ($t->activeReservation && $t->activeReservation->isWithinBlockingWindow()) {
                if ($t->status !== 'reserved') {
                    $t->update(['status' => 'reserved']);
                }
            } else {
                if ($t->status === 'reserved') {
                    $t->update(['status' => 'available']);
                }
            }
        }
    }
}
