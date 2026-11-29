<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'phone',
        'pin_hash',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlets(): BelongsToMany
    {
        return $this->belongsToMany(Outlet::class, 'user_outlets');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPERADMIN';
    }

    public function isOwner(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER']);
    }

    public function isFinance(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'FINANCE']);
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'MANAGER']);
    }

    public function isCashier(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'MANAGER', 'FINANCE', 'CASHIER']);
    }

    public function canAccessBackoffice(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'MANAGER', 'FINANCE']);
    }

    public function canAccessPos(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'MANAGER', 'CASHIER']);
    }

    public function canViewOwnerSplit(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'FINANCE']);
    }

    public function canManagePayroll(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER', 'FINANCE']);
    }

    public function canManageUsers(): bool
    {
        return in_array($this->role, ['SUPERADMIN', 'OWNER']);
    }
}
