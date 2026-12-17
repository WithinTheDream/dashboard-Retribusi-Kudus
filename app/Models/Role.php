<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected ?array $cachedPermissionNames = null;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'permission_role'
        );
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->cachedPermissionNames === null) {
            if ($this->relationLoaded('permissions')) {
                $this->cachedPermissionNames = $this->permissions
                    ->pluck('name')
                    ->flip()
                    ->all();
            } else {
                $this->cachedPermissionNames = $this->permissions()
                    ->pluck('name')
                    ->flip()
                    ->all();
            }
        }

        return isset($this->cachedPermissionNames[$permission]);
    }

    public function clearPermissionCache(): void
    {
        $this->cachedPermissionNames = null;
    }
}
