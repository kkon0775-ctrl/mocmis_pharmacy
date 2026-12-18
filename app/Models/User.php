<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;
use App\Notifications\ResetPasswordMail;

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

    /** Account waits for an administrator to approve it. */
    public const ACCOUNT_PENDING = 'pending';

    /** Account can sign in. */
    public const ACCOUNT_ACTIVE = 'active';

    /** Account was approved before and an administrator suspended it. */
    public const ACCOUNT_SUSPENDED = 'suspended';

    /** Allowed values of the users.gender column. */
    public const GENDERS = ['male', 'female', 'other'];

    /** Employee ID format, for example OMH-000001. */
    public const EMPLOYEE_ID_REGEX = '/^OMH-\d{6}$/';

    /**
     * Normalize an Employee ID to upper case without extra spaces.
     */
    public static function normalizeEmployeeId(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }

    /**
     * Next free Employee ID in the OMH-000001 format.
     */
    public static function nextEmployeeId(): string
    {
        try {
            if (!Schema::hasTable('users')) {
                return 'OMH-000001';
            }

            $max = 0;

            if (Schema::hasColumn('users', 'employee_id')) {
                foreach (DB::table('users')->whereNotNull('employee_id')->pluck('employee_id') as $existing) {
                    if (preg_match('/^OMH-(\d{6})$/', (string) $existing, $match)) {
                        $max = max($max, (int) $match[1]);
                    }
                }
            }

            $max = max($max, (int) DB::table('users')->max('id'));

            return 'OMH-' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
        } catch (Throwable $e) {
            return 'OMH-000001';
        }
    }

    /**
     * Create the profile, approval and department columns when an old
     * database does not have them yet. Existing rows keep their data.
     */
    public static function ensureAccountColumns(): void
    {
        try {
            if (!Schema::hasTable('users')) {
                return;
            }

            // Profile photos live in the database so they survive cold starts on Vercel.
            if (!Schema::hasTable('user_profile_photos')) {
                Schema::create('user_profile_photos', function (Blueprint $table): void {
                    $table->unsignedBigInteger('user_id')->primary();
                    $table->string('mime', 30);
                    $table->longText('data');
                    $table->timestamp('updated_at')->nullable();
                });
            }

            $existing = Schema::getColumnListing('users');
            $wanted = [
                'employee_id', 'job_title',
                'gender', 'date_of_birth',
                'approved_at', 'approved_by', 'suspended_at', 'approval_seen_at',
                'department_id', 'department_approved_at', 'department_approved_by',
                'profile_photo_stored_at',
            ];
            $missing = array_values(array_diff($wanted, $existing));

            if ($missing === []) {
                return;
            }

            Schema::table('users', function (Blueprint $table) use ($missing): void {
                if (in_array('employee_id', $missing, true)) {
                    $table->string('employee_id', 20)->nullable();
                }
                if (in_array('job_title', $missing, true)) {
                    $table->string('job_title', 100)->nullable();
                }
                if (in_array('gender', $missing, true)) {
                    $table->string('gender', 20)->nullable();
                }
                if (in_array('date_of_birth', $missing, true)) {
                    $table->date('date_of_birth')->nullable();
                }
                if (in_array('approved_at', $missing, true)) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (in_array('approved_by', $missing, true)) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (in_array('suspended_at', $missing, true)) {
                    $table->timestamp('suspended_at')->nullable();
                }
                if (in_array('approval_seen_at', $missing, true)) {
                    $table->timestamp('approval_seen_at')->nullable();
                }
                if (in_array('department_id', $missing, true)) {
                    $table->unsignedBigInteger('department_id')->nullable()->index();
                }
                if (in_array('department_approved_at', $missing, true)) {
                    $table->timestamp('department_approved_at')->nullable();
                }
                if (in_array('department_approved_by', $missing, true)) {
                    $table->unsignedBigInteger('department_approved_by')->nullable();
                }
                if (in_array('profile_photo_stored_at', $missing, true)) {
                    $table->timestamp('profile_photo_stored_at')->nullable();
                }
            });

            // When the approval columns are new, mark existing active accounts as approved.
            if (in_array('approved_at', $missing, true) && in_array('approval_seen_at', $missing, true)) {
                $now = now();

                DB::table('users')
                    ->where('is_active', true)
                    ->whereNull('approved_at')
                    ->update([
                        'approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                        'approval_seen_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                    ]);

                if (Schema::hasTable('audit_logs')) {
                    $previouslyActive = DB::table('audit_logs')
                        ->where('action', 'LOGIN')
                        ->whereNotNull('user_id')
                        ->distinct()
                        ->pluck('user_id');

                    if ($previouslyActive->isNotEmpty()) {
                        DB::table('users')
                            ->where('is_active', false)
                            ->whereIn('id', $previouslyActive)
                            ->whereNull('approved_at')
                            ->update([
                                'approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                                'approval_seen_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                                'suspended_at' => $now,
                            ]);
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected $fillable = [
        'employee_id',
        'job_title',
        'name',
        'username',
        'email',
        'phone_number',
        'gender',
        'date_of_birth',
        'password',
        'profile_photo',
        'is_active',
        'approved_at',
        'approved_by',
        'suspended_at',
        'approval_seen_at',
        'department_id',
        'department_approved_at',
        'department_approved_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cache of the permissions that the assigned department grants.
     *
     * @var array<int, string>|null
     */
    private ?array $departmentModulePermissionsCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'date_of_birth' => 'date',
            'profile_photo_stored_at' => 'datetime',
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'approval_seen_at' => 'datetime',
            'department_approved_at' => 'datetime',
        ];
    }

    /**
     * Send the custom reset password email (HTML and plain text versions).
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordMail($token));
    }

    /**
     * Account status: pending approval, active, or suspended.
     */
    public function accountStatus(): string
    {
        if ((bool) $this->is_active) {
            return self::ACCOUNT_ACTIVE;
        }

        if ($this->suspended_at !== null || $this->approved_at !== null) {
            return self::ACCOUNT_SUSPENDED;
        }

        return self::ACCOUNT_PENDING;
    }

    public function isPendingApproval(): bool
    {
        return $this->accountStatus() === self::ACCOUNT_PENDING;
    }

    public function isSuspended(): bool
    {
        return $this->accountStatus() === self::ACCOUNT_SUSPENDED;
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function departmentApprover()
    {
        return $this->belongsTo(User::class, 'department_approved_by');
    }

    /**
     * The active department assigned to the user.
     *
     * The assignment (users.department_id) is the source of truth. The
     * department_approved_at column records who assigned the department and
     * when; it is an audit value, not a second gate, because an assignment is
     * already an administrator decision. A department that is missing or
     * inactive gives no access.
     */
    public function assignedDepartment(): ?Department
    {
        if ($this->department_id === null) {
            return null;
        }

        $department = $this->relationLoaded('department') ? $this->department : $this->department()->first();

        return ($department !== null && (bool) $department->is_active) ? $department : null;
    }

    public function hasApprovedDepartment(): bool
    {
        return $this->assignedDepartment() !== null;
    }

    /**
     * Permissions that the assigned department grants by itself.
     *
     * A department owns one module, and the module lists the permissions it
     * needs. A staff member gets those permissions from the department, so the
     * role does not have to repeat them.
     *
     * @return array<int, string>
     */
    public function departmentModulePermissions(): array
    {
        if ($this->departmentModulePermissionsCache !== null) {
            return $this->departmentModulePermissionsCache;
        }

        $code = $this->assignedDepartment()?->code;
        $permissions = [];

        if ($code !== null) {
            foreach (Department::MODULES as $module) {
                if (Department::moduleDepartmentCode($module['slug']) === $code) {
                    $permissions = array_merge($permissions, $module['permissions']);
                }
            }
        }

        return $this->departmentModulePermissionsCache = array_values(array_unique($permissions));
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

        // The assigned department grants the permissions of its own module.
        if (in_array($permission, $this->departmentModulePermissions(), true)) {
            return true;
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

    /**
     * Employee ID shown to users. Old rows without one use the account number.
     */
    public function getEmployeeIdLabelAttribute(): string
    {
        if ($this->employee_id) {
            return $this->employee_id;
        }

        return 'OMH-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'male' => 'ប្រុស (Male)',
            'female' => 'ស្រី (Female)',
            'other' => 'ផ្សេងៗ (Other)',
            default => '-',
        };
    }

    /**
     * Save the photo bytes in the database. Serverless hosts (Vercel) do not
     * keep uploaded files, so the database is the source of truth.
     */
    public static function storePhotoData(int $userId, UploadedFile $file): void
    {
        self::ensureAccountColumns();

        $mime = $file->getMimeType();
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return;
        }

        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false) {
            return;
        }

        DB::table('user_profile_photos')->updateOrInsert(
            ['user_id' => $userId],
            ['mime' => $mime, 'data' => base64_encode($bytes), 'updated_at' => now()]
        );

        DB::table('users')->where('id', $userId)->update(['profile_photo_stored_at' => now()]);
    }

    public static function clearPhotoData(int $userId): void
    {
        try {
            if (Schema::hasTable('user_profile_photos')) {
                DB::table('user_profile_photos')->where('user_id', $userId)->delete();
            }

            DB::table('users')->where('id', $userId)->update(['profile_photo_stored_at' => null]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo_stored_at !== null) {
            return route('users.photo', [
                'user' => $this->id,
                'v' => $this->profile_photo_stored_at->timestamp,
            ]);
        }

        if ($this->profile_photo && Storage::disk('public')->exists($this->profile_photo)) {
            return asset('storage/' . $this->profile_photo);
        }

        return asset('images/default-avatar.png');
    }
}
