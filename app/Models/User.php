<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Roles that have full access to every department and every module.
     * Admin and pharmacist are the same full-access role.
     *
     * @var array<int, string>
     */
    public const FULL_ACCESS_ROLES = ['admin', 'pharmacist', 'super_admin'];

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone_number',
        'password',
        'profile_photo',
        'is_active',
        'department_id',
        'department_approved_at',
        'department_approved_by',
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
            'department_approved_at' => 'datetime',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function departmentApprover()
    {
        return $this->belongsTo(User::class, 'department_approved_by');
    }

    public function hasApprovedDepartment(): bool
    {
        if ($this->department_id === null || $this->department_approved_at === null) {
            return false;
        }

        $department = $this->relationLoaded('department') ? $this->department : $this->department()->first();

        return $department !== null && (bool) $department->is_active;
    }

    /**
     * Admin, pharmacist and super admin roles bypass the department lock.
     */
    public function hasFullDepartmentAccess(): bool
    {
        $this->loadMissing('roles');

        return $this->roles->contains(function (Role $role): bool {
            return in_array(mb_strtolower(trim((string) $role->name)), self::FULL_ACCESS_ROLES, true);
        });
    }

    public function isPharmacist(): bool
    {
        return $this->hasRole('pharmacist');
    }

    public function canAccessDepartment(Department|int|null $department): bool
    {
        $departmentId = $department instanceof Department ? $department->getKey() : $department;

        if ($departmentId === null) {
            return false;
        }

        if ($this->hasFullDepartmentAccess()) {
            return true;
        }

        return $this->hasApprovedDepartment() && (int) $this->department_id === (int) $departmentId;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user');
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

        $requestedRoles = collect((array) $roles)
            ->map(fn ($role) => mb_strtolower(trim((string) $role)))
            ->filter();

        return $this->roles->contains(function (Role $role) use ($requestedRoles): bool {
            return $requestedRoles->contains(
                mb_strtolower(trim((string) $role->name))
            );
        });
    }

    public function hasPermission(string $permission): bool
    {
        $this->loadMissing('roles');

        // Full-access roles (admin, pharmacist) hold every permission.
        if ($this->hasFullDepartmentAccess()) {
            return true;
        }

        $this->loadMissing('roles.permissions');

        foreach ($this->roles as $role) {
            if ($role->permissions->contains('name', $permission)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        $this->loadMissing('roles');

        return $this->roles->contains(function (Role $role): bool {
            return mb_strtolower(trim((string) $role->name)) === 'admin';
        });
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
