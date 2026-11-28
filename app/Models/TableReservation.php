<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableReservation extends Model
{
    use HasFactory;

    const STATUS_RESERVED = 'reserved';   // Reservado (activo)
    const STATUS_SEATED = 'seated';       // Recibido (Sentados)
    const STATUS_CANCELLED = 'cancelled'; // Cancelada
    const STATUS_NO_SHOW = 'no_show';     // No llegaron (No Show)

    protected $fillable = [
        'dining_table_id',
        'customer_name',
        'customer_phone',
        'reservation_date',
        'reservation_time',
        'guests_count',
        'status',
        'notes',
        'resolved_at',
    ];

    protected $casts = [
        'guests_count' => 'integer',
        'resolved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (TableReservation $res) {
            if (empty($res->reservation_date)) {
                $res->reservation_date = Carbon::today()->toDateString();
            }
        });
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    /**
     * Exact Carbon datetime of the reservation (Date + Time).
     */
    public function getScheduledAtAttribute(): Carbon
    {
        $dateStr = $this->reservation_date
            ? Carbon::parse($this->reservation_date)->toDateString()
            : Carbon::today()->toDateString();

        $timeStr = $this->reservation_time ?: '00:00';

        return Carbon::parse("{$dateStr} {$timeStr}");
    }

    /**
     * Carbon datetime when the table must become blocked (20 minutes before reservation date and time).
     */
    public function getBlockStartsAtAttribute(): Carbon
    {
        return $this->scheduled_at->copy()->subMinutes(20);
    }

    /**
     * Requirement:
     * "si la reserva es para una fecha en especifico el mensaje de Reservada tendra que aparecer
     *  en esa fecha y 20 minutos antes de la hora de la reserva y se le tendra que notificar
     *  al administrador en tiempo real sobre la reserva al momento en el que falten 20 minutos para la reserva de esa fecha."
     */
    public function isWithinBlockingWindow(?Carbon $now = null): bool
    {
        if ($this->status !== self::STATUS_RESERVED) {
            return false;
        }

        $now = $now ?: Carbon::now();

        $resDate = $this->reservation_date
            ? Carbon::parse($this->reservation_date)->toDateString()
            : $now->toDateString();

        // Must be on the specific reservation date
        if ($resDate !== $now->toDateString()) {
            return false;
        }

        // Must be starting 20 minutes before the reservation time on that specific date
        return $now->greaterThanOrEqualTo($this->block_starts_at);
    }

    /**
     * Minutes remaining until the scheduled reservation time on that date.
     */
    public function getMinutesRemainingAttribute(): int
    {
        $diffSeconds = Carbon::now()->diffInSeconds($this->scheduled_at, false);

        return (int) ceil($diffSeconds / 60);
    }

    /**
     * Retrieve all active reservations that have entered the 20-minute window on today's date
     * to notify the Administrator in real time.
     */
    public static function getActiveTwentyMinuteAlerts(?Carbon $now = null)
    {
        $now = $now ?: Carbon::now();

        return static::with('table')
            ->where('status', self::STATUS_RESERVED)
            ->whereDate('reservation_date', $now->toDateString())
            ->orderBy('reservation_time', 'asc')
            ->get()
            ->filter(fn (self $res) => $res->isWithinBlockingWindow($now))
            ->values();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_RESERVED => $this->isWithinBlockingWindow()
                ? 'Reservada (Activa - Faltan ≤ 20 min)'
                : 'Programada para ' . ($this->reservation_date ?: Carbon::today()->toDateString()) . ' ' . $this->reservation_time . ' (Se activa 20m antes)',
            self::STATUS_SEATED => 'Recibido (Sentados)',
            self::STATUS_CANCELLED => 'Cancelada',
            self::STATUS_NO_SHOW => 'No llegaron (No Show)',
            default => ucfirst($this->status),
        };
    }
}
