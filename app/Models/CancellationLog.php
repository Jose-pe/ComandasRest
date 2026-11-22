<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CancellationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', // 'item' or 'order'
        'order_number',
        'table_name',
        'user_id',
        'waiter_name',
        'description',
        'quantity',
        'amount',
        'reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'order' ? 'Comanda Entera' : 'Plato Individual';
    }
}
