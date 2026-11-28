<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationLog extends Model
{
    use HasFactory;

    const STATUS_PENDING = 'pending';   // En análisis por el Administrador
    const STATUS_APPROVED = 'approved'; // Aprobada la eliminación
    const STATUS_REJECTED = 'rejected'; // Rechazada la eliminación

    protected $fillable = [
        'type', // 'item' or 'order'
        'order_id',
        'order_item_id',
        'order_number',
        'table_name',
        'user_id',
        'waiter_name',
        'description',
        'quantity',
        'amount',
        'reason',
        'status',
        'admin_notes',
        'resolved_at',
        'waiter_ack',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'amount' => 'decimal:2',
        'resolved_at' => 'datetime',
        'waiter_ack' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'order' ? 'Comanda Entera' : 'Plato Individual';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'En análisis por el Administrador',
            self::STATUS_APPROVED => 'Aprobada (Eliminado)',
            self::STATUS_REJECTED => 'Rechazada (Continúa activo)',
            default => ucfirst($this->status),
        };
    }
}
