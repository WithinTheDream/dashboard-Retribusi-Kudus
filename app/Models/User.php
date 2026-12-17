<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nama_lengkap',
        'username',
        'email',
        'no_hp',
        'password',
        'role',
        'role_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected ?Role $resolvedRoleCache = null;

    protected bool $roleResolved = false;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function canonicalRole(): string
    {
        return $this->resolveRoleRelation()?->name ?? ($this->role ?: 'user');
    }

    public function canAccessAdminPanel(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $roleRelation = $this->resolveRoleRelation();
        if ($roleRelation !== null) {
            return $roleRelation->hasPermission('dashboard.view');
        }

        return in_array($this->role, ['super_admin', 'admin', 'admin_dinas', 'bendahara', 'pimpinan'], true);
    }

    public function isAdmin(): bool
    {
        return $this->canAccessAdminPanel();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isPetugas(): bool
    {
        return $this->hasRole('petugas');
    }

    public function isBendahara(): bool
    {
        return $this->hasRole('bendahara');
    }

    public function isPimpinan(): bool
    {
        return $this->hasRole('pimpinan');
    }

    public function isUser(): bool
    {
        return $this->hasRole('user');
    }

    public function roleRelation(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    protected function resolveRoleRelation(): ?Role
    {
        if (! $this->roleResolved) {
            if ($this->relationLoaded('roleRelation')) {
                $this->resolvedRoleCache = $this->getRelation('roleRelation');
            } elseif ($this->role_id) {
                $this->resolvedRoleCache = $this->roleRelation()->with('permissions')->first();
                $this->setRelation('roleRelation', $this->resolvedRoleCache);
            } else {
                $this->resolvedRoleCache = null;
            }
            $this->roleResolved = true;
        }

        return $this->resolvedRoleCache;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->resolveRoleRelation()?->hasPermission($permission) ?? false;
    }

    public function hasRole(string $role): bool
    {
        $roleRelation = $this->resolveRoleRelation();

        if ($roleRelation !== null) {
            if ($roleRelation->name === $role) {
                return true;
            }

            // Legacy compatibility: seeded super_admin has legacy string role = 'admin'
            if ($role === 'admin' && $roleRelation->name === 'super_admin') {
                return true;
            }

            return false;
        }

        return $this->role === $role;
    }

    public function clearPermissionCache(): void
    {
        $this->resolvedRoleCache?->clearPermissionCache();
        $this->resolvedRoleCache = null;
        $this->roleResolved = false;
    }

    public function penugasanWilayahs(): HasMany
    {
        return $this->hasMany(PenugasanWilayah::class, 'user_id');
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(PengajuanWajibRetribusi::class, 'user_id');
    }

    public function wajibRetribusis(): HasMany
    {
        return $this->hasMany(WajibRetribusi::class, 'user_id');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'user_id');
    }

    public function setorans(): HasMany
    {
        return $this->hasMany(Setoran::class, 'user_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class, 'user_id');
    }

    public function notificationPreference(): HasOne
    {
        return $this->hasOne(NotificationPreference::class, 'user_id');
    }
}
