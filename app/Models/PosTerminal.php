<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PosTerminal extends Model
{
    use HasFactory;

    public const DEFAULT_LIMIT = 7000.00;
    public const DEFAULT_WARNING_THRESHOLD = 6900.00;

    protected $fillable = [
        'name',
        'code',
        'assigned_waiter_id',
        'limit_amount',
        'warning_threshold',
        'is_active',
    ];

    protected $casts = [
        'limit_amount' => 'decimal:2',
        'warning_threshold' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function assignedWaiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_waiter_id');
    }

    public function collections(): HasMany
    {
        return $this->hasMany(CashCollection::class, 'pos_terminal_id');
    }

    /**
     * Ensure the 4 default POS terminals exist (useful in tests or fresh DBs).
     */
    public static function ensureDefaults(): void
    {
        if (static::count() >= 4) {
            return;
        }

        $waiterIds = User::where('role', User::ROLE_WAITER)->orderBy('id')->pluck('id')->all();

        for ($i = 1; $i <= 4; $i++) {
            $code = 'POS-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            static::firstOrCreate(
                ['code' => $code],
                [
                    'name' => "POS {$i}",
                    'assigned_waiter_id' => $waiterIds[$i - 1] ?? null,
                    'limit_amount' => self::DEFAULT_LIMIT,
                    'warning_threshold' => self::DEFAULT_WARNING_THRESHOLD,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Calculate card total charged on this POS for a given date (amount + tip_amount).
     */
    public function getCardTotalForDate(?string $date = null): float
    {
        $targetDate = $date ?: Carbon::today()->toDateString();

        return (float) $this->collections()
            ->whereDate('collected_at', $targetDate)
            ->where('payment_method', 'tarjeta')
            ->selectRaw('COALESCE(SUM(amount + tip_amount), 0) as total_charged')
            ->value('total_charged');
    }

    /**
     * Get enriched status summaries for all active POS terminals for a date.
     */
    public static function getStatusSummaries(?string $date = null): Collection
    {
        static::ensureDefaults();
        $targetDate = $date ?: Carbon::today()->toDateString();

        $totalsByPos = CashCollection::whereDate('collected_at', $targetDate)
            ->whereNotNull('pos_terminal_id')
            ->where('payment_method', 'tarjeta')
            ->selectRaw('pos_terminal_id, COUNT(*) as tx_count, COALESCE(SUM(amount + tip_amount), 0) as total_charged')
            ->groupBy('pos_terminal_id')
            ->get()
            ->keyBy('pos_terminal_id');

        return static::with('assignedWaiter')
            ->orderBy('code')
            ->get()
            ->map(function (self $pos) use ($totalsByPos) {
                $row = $totalsByPos->get($pos->id);
                $totalCharged = (float) ($row->total_charged ?? 0);
                $txCount = (int) ($row->tx_count ?? 0);
                $limit = (float) $pos->limit_amount;
                $warning = (float) $pos->warning_threshold;
                $remaining = max(0, $limit - $totalCharged);
                $percent = $limit > 0 ? min(100, round(($totalCharged / $limit) * 100, 1)) : 0;

                $alertLevel = 'ok';
                if ($totalCharged >= $limit) {
                    $alertLevel = 'blocked';
                } elseif ($totalCharged >= $warning) {
                    $alertLevel = 'warning';
                }

                return [
                    'id' => $pos->id,
                    'name' => $pos->name,
                    'code' => $pos->code,
                    'assigned_waiter_id' => $pos->assigned_waiter_id,
                    'assigned_waiter_name' => $pos->assignedWaiter?->name,
                    'limit_amount' => $limit,
                    'warning_threshold' => $warning,
                    'total_charged' => $totalCharged,
                    'remaining_amount' => $remaining,
                    'percent' => $percent,
                    'tx_count' => $txCount,
                    'alert_level' => $alertLevel, // 'ok' | 'warning' | 'blocked'
                    'is_warning' => $alertLevel === 'warning',
                    'is_blocked' => $alertLevel === 'blocked',
                    'needs_alert' => $alertLevel !== 'ok',
                ];
            });
    }
}
