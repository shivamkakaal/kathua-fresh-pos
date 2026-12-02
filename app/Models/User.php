<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'profile_photo',
        'is_active',
        'password',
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
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['admin', 'manager']);
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function isInventory(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'inventory']);
    }

    public function canAccess(string $module): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return match ($module) {
            'pos' => true, // all active users can do POS billing
            'sales' => true,
            'sale_cancel' => in_array($this->role, ['manager']),
            'shifts' => in_array($this->role, ['manager', 'cashier']),
            'customers', 'udhaar' => true,
            'products', 'inventory', 'categories' => in_array($this->role, ['manager', 'inventory']),
            'purchases', 'suppliers' => in_array($this->role, ['manager']),
            'returns' => true,
            'expenses', 'payments' => in_array($this->role, ['manager']),
            'reports' => in_array($this->role, ['manager']),
            'users', 'settings' => false,
            default => true,
        };
    }
}
