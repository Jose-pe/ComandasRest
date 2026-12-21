<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class CashCollection extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RECEIVED = 'received';

    public const PAYMENT_METHODS = [
        'efectivo' => 'Efectivo',
        'yape_plin' => 'Yape / Plin',
        'tarjeta' => 'Tarjeta',
        'mixto' => 'Mixto',
    ];

    protected $fillable = [
        'collection_code',
        'dining_table_id',
        'table_name',
        'waiter_id',
        'waiter_name',
        'cashier_id',
        'cashier_name',
        'amount',
        'tip_amount',
        'orders_count',
        'order_numbers',
        'consolidated_items',
        'status',
        'payment_method',
        'pos_terminal_id',
        'cashier_notes',
        'collected_at',
        'received_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'tip_amount' => 'decimal:2',
        'orders_count' => 'integer',
        'consolidated_items' => 'array',
        'collected_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function posTerminal(): BelongsTo
    {
        return $this->belongsTo(PosTerminal::class, 'pos_terminal_id');
    }

    public function getTotalWithTipAttribute(): float
    {
        return (float) $this->amount + (float) $this->tip_amount;
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cash_collection_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isReceived(): bool
    {
        return $this->status === self::STATUS_RECEIVED;
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->isReceived() ? 'Ingresado a Caja' : 'Pendiente de Recepción';
    }

    /**
     * Create a consolidated CashCollection record from one or more paid orders
     * and link every consolidated Order to it.
     */
    public static function createFromOrders(
        Collection $orders,
        ?DiningTable $table,
        User $waiter,
        Carbon $collectedAt,
        string $paymentMethod = 'efectivo',
        float $tipAmount = 0.0,
        ?int $posTerminalId = null
    ): self {
        $orders->loadMissing('items');

        $consolidated = [];
        $totalAmount = 0.0;
        $orderNumbers = [];

        foreach ($orders as $order) {
            $totalAmount += (float) $order->total;
            $orderNumbers[] = $order->order_number;

            foreach ($order->items as $item) {
                $key = ($item->dish_id ?: $item->dish_name) . '|' . number_format((float) $item->price, 2, '.', '');
                if (! isset($consolidated[$key])) {
                    $consolidated[$key] = [
                        'dish_name' => $item->dish_name,
                        'destination' => $item->destination ?: 'kitchen',
                        'price' => (float) $item->price,
                        'quantity' => 0,
                        'subtotal' => 0.0,
                    ];
                }
                $consolidated[$key]['quantity'] += (int) $item->quantity;
                $consolidated[$key]['subtotal'] += ((float) $item->price * (int) $item->quantity);
            }
        }

        $nextId = (static::max('id') ?? 0) + 1;
        $code = 'COB-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

        $firstOrder = $orders->first();
        $tableName = $table?->table_number ?? ($firstOrder?->table_name ?? 'Mesa');

        $collection = static::create([
            'collection_code' => $code,
            'dining_table_id' => $table?->id ?? $firstOrder?->dining_table_id,
            'table_name' => $tableName,
            'waiter_id' => $waiter->id,
            'waiter_name' => $waiter->name,
            'amount' => $totalAmount,
            'tip_amount' => max(0, round($tipAmount, 2)),
            'orders_count' => $orders->count(),
            'order_numbers' => implode(', ', $orderNumbers),
            'consolidated_items' => array_values($consolidated),
            'status' => self::STATUS_PENDING,
            'payment_method' => array_key_exists($paymentMethod, self::PAYMENT_METHODS) ? $paymentMethod : 'efectivo',
            'pos_terminal_id' => $posTerminalId,
            'collected_at' => $collectedAt,
        ]);

        Order::whereIn('id', $orders->pluck('id')->all())
            ->update(['cash_collection_id' => $collection->id]);

        return $collection;
    }
}
