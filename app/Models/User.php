<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_WAITER = 'waiter';
    public const ROLE_COOK = 'cook';
    public const ROLE_BARTENDER = 'bartender';
    public const ROLE_CASHIER = 'cashier';

    public const STAFF_ROLES = [
        self::ROLE_WAITER,
        self::ROLE_COOK,
        self::ROLE_BARTENDER,
        self::ROLE_CASHIER,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isWaiter(): bool
    {
        return $this->role === self::ROLE_WAITER;
    }

    public function isCook(): bool
    {
        return $this->role === self::ROLE_COOK;
    }

    public function isBartender(): bool
    {
        return $this->role === self::ROLE_BARTENDER;
    }

    public function isCashier(): bool
    {
        return $this->role === self::ROLE_CASHIER;
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Administrador',
            self::ROLE_WAITER => 'Mozo',
            self::ROLE_COOK => 'Cocinero',
            self::ROLE_BARTENDER => 'Bartender',
            self::ROLE_CASHIER => 'Cajero',
            default => ucfirst((string) $this->role),
        };
    }

    public function getRoleAccessSummaryAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Acceso total al sistema, personal, reportes y caja',
            self::ROLE_WAITER => 'Solo Salón, Mesas, Mis Comandas y Cuenta de Mesa (/mozo)',
            self::ROLE_COOK => 'Solo Monitor de Cocina KDS (/cocina)',
            self::ROLE_BARTENDER => 'Solo Monitor de Bar (/bar)',
            self::ROLE_CASHIER => 'Solo Módulo de Caja, Recepción de Cobros y Reporte Diario (/caja)',
            default => 'Acceso restringido',
        };
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function waiterCollections(): HasMany
    {
        return $this->hasMany(CashCollection::class, 'waiter_id');
    }

    public function cashierCollections(): HasMany
    {
        return $this->hasMany(CashCollection::class, 'cashier_id');
    }
}
