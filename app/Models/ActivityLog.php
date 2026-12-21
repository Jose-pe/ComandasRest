<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'user_role',
        'action',
        'module',
        'description',
        'target_type',
        'target_ref',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record a user action in the system audit table.
     */
    public static function record(
        string $action,
        string $module,
        string $description,
        ?string $targetType = null,
        ?string $targetRef = null,
        ?User $user = null
    ): self {
        $actor = $user ?: Auth::user();

        return static::create([
            'user_id' => $actor?->id,
            'user_name' => $actor ? $actor->name : 'Sistema',
            'user_email' => $actor?->email,
            'user_role' => $actor ? $actor->role : 'system',
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'target_type' => $targetType,
            'target_ref' => $targetRef,
            'ip_address' => request()?->ip() ?: '127.0.0.1',
        ]);
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->user_role) {
            'admin' => '👑 Administrador',
            'waiter' => '🍽️ Mozo',
            'cook' => '👨‍🍳 Cocina',
            'bartender' => '🍹 Bar',
            'cashier' => '💰 Cajero',
            default => ucfirst($this->user_role),
        };
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->user_role) {
            'admin' => 'bg-purple-100 text-purple-800 border-purple-300',
            'waiter' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'cook' => 'bg-orange-100 text-orange-800 border-orange-300',
            'bartender' => 'bg-cyan-100 text-cyan-800 border-cyan-300',
            'cashier' => 'bg-teal-100 text-teal-800 border-teal-300',
            default => 'bg-slate-100 text-slate-700 border-slate-300',
        };
    }

    public function getActionLabelAttribute(): string
    {
        return str_replace('_', ' ', strtoupper($this->action));
    }
}
