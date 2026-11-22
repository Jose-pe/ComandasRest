<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    use HasFactory;

    protected $table = 'dining_tables';

    protected $fillable = [
        'table_number',
        'capacity',
        'status',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'dining_table_id');
    }

    /**
     * Active orders for this table (Cooking or Ready to serve, not yet Paid).
     */
    public function activeOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'dining_table_id')
            ->whereIn('status', [Order::STATUS_COOKING, Order::STATUS_READY]);
    }

    public function activeOrder()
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
     * Get the waiter currently attending this table (if occupied).
     */
    public function getCurrentWaiterAttribute(): ?User
    {
        $firstOrder = $this->activeOrders->first() ?? $this->activeOrders()->with('user')->first();
        return $firstOrder ? $firstOrder->user : null;
    }

    /**
     * Check if the given user (waiter or admin) is allowed to add orders, modify, or charge this table.
     * Requirement: "cada mozo solo pueda agregar, cobrar y modificar solo sus pedidos o comandas"
     */
    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $ownerOrder = $this->activeOrders()->first();
        if (! $ownerOrder) {
            return true; // Table is free, any waiter can open it
        }

        return (int) $ownerOrder->user_id === (int) $user->id;
    }

    /**
     * Synchronize table availability status based on whether it still has active orders.
     */
    public function syncAvailability(): void
    {
        $hasActive = $this->activeOrders()->exists();
        $this->status = $hasActive ? 'occupied' : 'available';
        $this->save();
    }
}
