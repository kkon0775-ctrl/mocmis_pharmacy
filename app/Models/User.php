<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone_number',
        'password',
        'profile_photo',
        'is_active',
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

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function directPermissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_user');
    }

    public function moduleAccessRequests()
    {
        return $this->hasMany(ModuleAccessRequest::class);
    }

    public function receivings()
    {
        return $this->hasMany(StockReceiving::class, 'received_by');
    }

    public function issuings()
    {
        return $this->hasMany(StockIssuing::class, 'issued_by');
    }

    public function adjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'adjusted_by');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'user_id');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $this->loadMissing('roles');

        if ($this->isAdmin()) {
            return true;
        }

        $roles = (array) $roles;
        return $this->roles->pluck('name')->intersect($roles)->isNotEmpty();
    }

    public function hasPermission(string $permission): bool
    {
        $this->loadMissing('roles.permissions', 'directPermissions');

        if ($this->isAdmin()) {
            return true;
        }

        foreach ($this->roles as $role) {
            if ($role->permissions->contains('name', $permission)) {
                return true;
            }
        }

        return $this->directPermissions->contains('name', $permission);
    }

    public function isAdmin(): bool
    {
        $this->loadMissing('roles');
        return $this->roles->contains('name', 'admin');
    }

    public function isManager(): bool
    {
        return $this->hasRole(['admin', 'manager']);
    }

    public function isWarehouseStaff(): bool
    {
        return $this->hasRole(['admin', 'manager', 'warehouse']);
    }

    public function getRoleNamesAttribute(): string
    {
        return $this->roles->pluck('display_name_km')->filter()->implode(', ') 
            ?: ($this->roles->pluck('display_name')->implode(', ') ?: 'គ្មានតួនាទី');
    }

    public function getPrimaryRoleAttribute()
    {
        return $this->roles->first();
    }

    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo && Storage::disk('public')->exists($this->profile_photo)) {
            return asset('storage/' . $this->profile_photo);
        }

        return asset('images/default-avatar.png');
    }
}
