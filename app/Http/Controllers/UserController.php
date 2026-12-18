<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\AuditLog;
use App\Models\Department;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['roles', 'department']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($rq) => $rq->where('name', $request->role));
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'pending' => $query->where('is_active', false)->whereNull('approved_at')->whereNull('suspended_at'),
                'active' => $query->where('is_active', true),
                'suspended' => $query->where('is_active', false)->where(function ($q) {
                    $q->whereNotNull('suspended_at')->orWhereNotNull('approved_at');
                }),
                default => null,
            };
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $users = $query->latest('id')->paginate(12)->withQueryString();
        $roles = Role::all();

        return view('users.index', compact('users', 'roles'));
    }

    public function create()
    {
        User::ensureAccountColumns();

        $roles = Role::all();
        $departments = Department::active()->orderBy('name')->get();
        $suggestedEmployeeId = User::nextEmployeeId();

        return view('users.create', compact('roles', 'departments', 'suggestedEmployeeId'));
    }

    public function store(Request $request)
    {
        User::ensureAccountColumns();

        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'employee_id'  => ['nullable', 'string', 'max:20', 'regex:' . User::EMPLOYEE_ID_REGEX, 'unique:users,employee_id'],
            'job_title'    => ['nullable', 'string', 'max:100'],
            'username'     => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'gender'        => ['nullable', Rule::in(User::GENDERS)],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'profile_photo' => RegisteredUserController::photoRules(false),
            'password'     => ['required', 'confirmed', Rules\Password::defaults()],
            'role_ids'     => ['required', 'array', 'min:1'],
            'role_ids.*'   => ['exists:roles,id'],
            'is_active'    => ['boolean'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ], array_merge(RegisteredUserController::profileMessages(), [
            'name.required'     => 'សូមបញ្ចូលឈ្មោះពេញ',
            'username.required' => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'   => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ',
            'email.required'    => 'សូមបញ្ចូលអ៊ីមែល',
            'email.unique'      => 'អ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'role_ids.required' => 'សូមជ្រើសរើសតួនាទីយ៉ាងហោចណាស់មួយ',
        ]));

        $isActive = $request->boolean('is_active', true);
        $photoPath = $request->hasFile('profile_photo')
            ? $request->file('profile_photo')->store('profile-photos', 'public')
            : null;

        $user = DB::transaction(function () use ($request, $isActive, $photoPath) {
            // The photo bytes go to the database; the disk file is only a local copy.
            $user = User::create([
                'employee_id'   => $request->filled('employee_id') ? User::normalizeEmployeeId($request->employee_id) : null,
                'job_title'     => $request->filled('job_title') ? trim((string) $request->job_title) : null,
                'name'          => $request->name,
                'username'      => strtolower(trim($request->username)),
                'email'         => strtolower(trim($request->email)),
                'phone_number'  => $request->phone_number,
                'gender'        => $request->gender ?: null,
                'date_of_birth' => $request->date_of_birth ?: null,
                'profile_photo' => $photoPath,
                'password'      => Hash::make($request->password),
                'is_active'    => $isActive,
                'approved_at'  => $isActive ? now() : null,
                'approved_by'  => $isActive ? auth()->id() : null,
                'approval_seen_at' => $isActive ? now() : null,
                'department_id' => $request->input('department_id') ?: null,
                'department_approved_at' => $request->filled('department_id') ? now() : null,
                'department_approved_by' => $request->filled('department_id') ? auth()->id() : null,
            ]);

            $user->roles()->sync($request->role_ids);

            AuditLog::log('CREATE', 'Users', $user->id, null, [
                'username' => $user->username,
                'roles'    => $user->roles->pluck('name')->toArray()
            ]);

            if ($photoPath !== null) {
                User::storePhotoData($user->id, $request->file('profile_photo'));
            }

            return $user->fresh('roles');
        });

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserCreatedSafely(
            $user,
            auth()->user(),
            $user->roles->pluck('name')->all()
        ));

        return redirect()->route('users.index')
            ->with('success', "គណនីបុគ្គលិក «{$user->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function show(User $user)
    {
        $user->load(['roles', 'department']);

        $auditLogs = AuditLog::where('user_id', $user->id)->latest('id')->limit(20)->get();

        return view('users.show', compact('user', 'auditLogs'));
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        $departments = Department::active()->orderBy('name')->get();

        return view('users.edit', compact('user', 'roles', 'departments'));
    }

    /**
     * Admin assigns and approves exactly one department per employee.
     * Access changes take effect on the employee's next request.
     */
    public function updateDepartment(Request $request, User $user)
    {
        $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'department_approved' => ['nullable', 'boolean'],
        ]);

        $departmentId = $request->input('department_id') ?: null;
        $approved = $departmentId !== null && $request->boolean('department_approved', true);

        $oldDepartmentId = $user->department_id;

        $user->update([
            'department_id' => $departmentId,
            'department_approved_at' => $approved ? now() : null,
            'department_approved_by' => $approved ? auth()->id() : null,
        ]);

        AuditLog::log('UPDATE_DEPARTMENT', 'Users', $user->id, ['department_id' => $oldDepartmentId], [
            'department_id' => $user->department_id,
            'approved' => $approved,
        ]);

        return back()->with('success', "ផ្នែកទទួលបន្ទុករបស់ «{$user->name}» ត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ!");
    }

    public function update(Request $request, User $user)
    {
        User::ensureAccountColumns();

        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'employee_id'  => ['nullable', 'string', 'max:20', 'regex:' . User::EMPLOYEE_ID_REGEX, 'unique:users,employee_id,' . $user->id],
            'job_title'    => ['nullable', 'string', 'max:100'],
            'username'     => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,' . $user->id],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'gender'        => ['nullable', Rule::in(User::GENDERS)],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'profile_photo' => RegisteredUserController::photoRules(false),
            'password'     => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role_ids'     => ['required', 'array', 'min:1'],
            'role_ids.*'   => ['exists:roles,id'],
            'is_active'    => ['boolean'],
        ], array_merge(RegisteredUserController::profileMessages(), [
            'name.required'     => 'សូមបញ្ចូលឈ្មោះពេញ',
            'username.required' => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'   => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ',
            'email.required'    => 'សូមបញ្ចូលអ៊ីមែល',
            'email.unique'      => 'អ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'role_ids.required' => 'សូមជ្រើសរើសតួនាទីយ៉ាងហោចណាស់មួយ',
        ]));

        $oldRoleNames = $user->roles()->orderBy('name')->pluck('name')->all();
        $oldUserData = [
            'employee_id'   => $user->employee_id,
            'job_title'     => $user->job_title,
            'name'          => $user->name,
            'username'      => $user->username,
            'email'         => $user->email,
            'phone_number'  => $user->phone_number,
            'gender'        => $user->gender,
            'date_of_birth' => $user->date_of_birth?->toDateString(),
            'profile_photo' => $user->profile_photo,
        ];
        $wasActive = (bool) $user->is_active;
        $oldPhoto = $user->profile_photo;
        $newPhoto = $request->hasFile('profile_photo')
            ? $request->file('profile_photo')->store('profile-photos', 'public')
            : null;
        if ($newPhoto !== null) {
            User::storePhotoData($user->id, $request->file('profile_photo'));
        }
        [$updatedUser, $auditLogId] = DB::transaction(function () use ($request, $user, $wasActive, $newPhoto) {
            $isActive = $request->boolean('is_active');
            $userData = [
                'employee_id'   => $request->filled('employee_id') ? User::normalizeEmployeeId($request->employee_id) : null,
                'job_title'     => $request->filled('job_title') ? trim((string) $request->job_title) : null,
                'name'          => $request->name,
                'username'      => strtolower(trim($request->username)),
                'email'         => strtolower(trim($request->email)),
                'phone_number'  => $request->phone_number,
                'gender'        => $request->gender ?: null,
                'date_of_birth' => $request->date_of_birth ?: null,
                'is_active'     => $isActive,
            ];

            if ($newPhoto !== null) {
                $userData['profile_photo'] = $newPhoto;
            }

            // Keep the approval columns in line with the is_active flag.
            if ($isActive && !$wasActive) {
                $userData['suspended_at'] = null;

                if ($user->approved_at === null) {
                    $userData['approved_at'] = now();
                    $userData['approved_by'] = auth()->id();
                    $userData['approval_seen_at'] = now();
                }
            } elseif (!$isActive && $wasActive) {
                $userData['suspended_at'] = now();
            }

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);
            $user->roles()->sync($request->role_ids);

            $auditLog = AuditLog::log('UPDATE', 'Users', $user->id, null, [
                'username' => $user->username,
                'roles'    => $user->roles->pluck('name')->toArray()
            ]);

            return [$user->fresh('roles'), $auditLog->id];
        });
        if ($newPhoto !== null && $oldPhoto && $oldPhoto !== $newPhoto && Storage::disk('public')->exists($oldPhoto)) {
            Storage::disk('public')->delete($oldPhoto);
        }

        $newRoleNames = $updatedUser->roles->pluck('name')->sort()->values()->all();
        $eventKey = 'audit-' . $auditLogId;
        $newUserData = [
            'employee_id'   => $updatedUser->employee_id,
            'job_title'     => $updatedUser->job_title,
            'name'          => $updatedUser->name,
            'username'      => $updatedUser->username,
            'email'         => $updatedUser->email,
            'phone_number'  => $updatedUser->phone_number,
            'gender'        => $updatedUser->gender,
            'date_of_birth' => $updatedUser->date_of_birth?->toDateString(),
            'profile_photo' => $updatedUser->profile_photo,
        ];
        $changedFields = array_keys(array_filter(
            $oldUserData,
            fn ($oldValue, $field): bool => $oldValue !== $newUserData[$field],
            ARRAY_FILTER_USE_BOTH
        ));
        if ($request->filled('password')) {
            $changedFields[] = 'password';
        }

        if ($wasActive !== (bool) $updatedUser->is_active) {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserStatusSafely($updatedUser, auth()->user(), $eventKey));
        }

        if ($changedFields !== []) {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserInfoChangedSafely(
                $updatedUser,
                $changedFields,
                auth()->user(),
                $eventKey
            ));
        }

        if ($oldRoleNames !== $newRoleNames) {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserRolesChangedSafely(
                $updatedUser,
                $newRoleNames,
                auth()->user(),
                $eventKey
            ));
        }

        return redirect()->route('users.index')
            ->with('success', "គណនីបុគ្គលិក «{$user->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    /**
     * Approve a pending account. Only pending accounts can be approved.
     */
    public function approve(Request $request, User $user)
    {
        User::ensureAccountColumns();

        if (!$user->isPendingApproval()) {
            return $this->statusError('Cannot Approve Account', 'គណនីនេះមិនមានស្ថានភាពរង់ចាំការអនុម័តទេ។');
        }

        try {
            $this->applyAccountStatus($user, [
                'is_active' => true,
                'approved_at' => $user->approved_at ?? now(),
                'approved_by' => $user->approved_by ?? auth()->id(),
                'suspended_at' => null,
                'approval_seen_at' => null,
            ], 'APPROVE', ['status' => 'approved']);
        } catch (\Throwable $e) {
            report($e);

            return $this->statusError('Account Update Failed', 'មិនអាចអនុម័តគណនីបានឡើយ។ សូមព្យាយាមម្តងទៀត។');
        }

        return back()->with('swal', [
            'icon' => 'success',
            'title' => 'Account Approved!',
            'text' => 'គណនីត្រូវបានអនុម័តដោយជោគជ័យ។',
        ]);
    }

    /**
     * Suspend an active account. The user cannot sign in until an administrator activates it.
     */
    public function suspend(Request $request, User $user)
    {
        User::ensureAccountColumns();

        if ($user->id === auth()->id()) {
            return $this->statusError('Cannot Suspend Your Own Account', 'អ្នកមិនអាចផ្អាកគណនីផ្ទាល់ខ្លួនរបស់អ្នកបានឡើយ។');
        }

        if (!$user->is_active) {
            return $this->statusError('Account Is Not Active', 'គណនីនេះមិនមែនជាគណនីសកម្មទេ។');
        }

        try {
            $this->applyAccountStatus($user, [
                'is_active' => false,
                'suspended_at' => now(),
                // A new remember token invalidates saved "remember me" cookies.
                'remember_token' => Str::random(60),
            ], 'SUSPEND', ['status' => 'suspended']);
        } catch (\Throwable $e) {
            report($e);

            return $this->statusError('Account Update Failed', 'មិនអាចផ្អាកគណនីបានឡើយ។ សូមព្យាយាមម្តងទៀត។');
        }

        // End active server-side sessions of the suspended user.
        $this->invalidateUserSessions($user);

        return back()->with('swal', [
            'icon' => 'success',
            'title' => 'Account Suspended!',
            'text' => 'គណនីត្រូវបានផ្អាកដំណើរការដោយជោគជ័យ។ អ្នកប្រើប្រាស់មិនអាចចូលប្រើប្រាស់ប្រព័ន្ធបានទេ។',
        ]);
    }

    /**
     * Reactivate a suspended account. A pending account must be approved instead.
     */
    public function activate(Request $request, User $user)
    {
        User::ensureAccountColumns();

        if ($user->is_active) {
            return $this->statusError('Account Is Already Active', 'គណនីនេះសកម្មរួចហើយ។');
        }

        if ($user->isPendingApproval()) {
            return $this->statusError('Account Needs Approval', 'គណនីនេះនៅរង់ចាំការអនុម័ត។ សូមប្រើប៊ូតុងអនុម័តគណនី (Approve) ជំនួសវិញ។');
        }

        try {
            $this->applyAccountStatus($user, [
                'is_active' => true,
                'suspended_at' => null,
            ], 'ACTIVATE', ['status' => 'active']);
        } catch (\Throwable $e) {
            report($e);

            return $this->statusError('Account Update Failed', 'មិនអាចបើកគណនីឡើងវិញបានឡើយ។ សូមព្យាយាមម្តងទៀត។');
        }

        return back()->with('swal', [
            'icon' => 'success',
            'title' => 'Account Activated!',
            'text' => 'គណនីត្រូវបានបើកដំណើរការឡើងវិញដោយជោគជ័យ។',
        ]);
    }

    /**
     * Admin-assisted password reset.
     *
     * Used only when staff cannot get the email reset link. The administrator
     * gets a strong temporary password one time and must give it to the staff
     * member in person. Only the password hash and remember token change.
     * Roles, departments, approval status and permissions stay the same.
     */
    public function resetPassword(Request $request, User $user)
    {
        User::ensureAccountColumns();

        if ($user->id === auth()->id()) {
            return $this->statusError('Cannot Reset Your Own Password', 'អ្នកមិនអាចប្រើមុខងារនេះលើគណនីផ្ទាល់ខ្លួនបានឡើយ។ សូមប្រើទំព័រ Profile ឬ ភ្លេចពាក្យសម្ងាត់។');
        }

        $temporaryPassword = self::generateTemporaryPassword();

        try {
            DB::transaction(function () use ($user, $temporaryPassword): void {
                $user->forceFill([
                    'password' => Hash::make($temporaryPassword),
                    // A new remember token invalidates saved "remember me" cookies.
                    'remember_token' => Str::random(60),
                ])->save();

                // Old email reset links stop working at once.
                DB::table(config('auth.passwords.' . config('auth.defaults.passwords') . '.table', 'password_reset_tokens'))
                    ->where('email', $user->email)
                    ->delete();

                AuditLog::log('RESET_PASSWORD_ADMIN', 'Users', $user->id, null, [
                    'username' => $user->username,
                    'method' => 'admin_assisted',
                    'status' => $user->accountStatus(),
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->statusError('Password Reset Failed', 'មិនអាចកំណត់ពាក្យសម្ងាត់ឡើងវិញបានឡើយ។ សូមព្យាយាមម្តងទៀត។');
        }

        $this->invalidateUserSessions($user);

        $safePassword = e($temporaryPassword);

        return back()->with('swal', [
            'icon' => 'success',
            'title' => 'Password Reset',
            'html' => '<div class="text-left space-y-2"><p class="text-xs sm:text-sm">ពាក្យសម្ងាត់បណ្តោះអាសន្នសម្រាប់ <strong>' . e($user->name) . '</strong> ត្រូវបានបង្កើត។ វានឹងមិនបង្ហាញម្តងទៀតទេ។</p><p class="font-mono text-sm font-bold px-3 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 select-all">' . $safePassword . '</p><p class="text-[11px] text-slate-500 dark:text-slate-400">សូមផ្តល់ពាក្យសម្ងាត់នេះដល់បុគ្គលិកដោយផ្ទាល់។ គាត់គួរផ្លាស់ប្តូរវានៅ Profile បន្ទាប់ពីចូលប្រើ។</p></div>',
        ]);
    }

    /**
     * Strong temporary password that meets the 8-15 character password rule.
     */
    public static function generateTemporaryPassword(int $length = 12): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '@#!$%';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher-Yates shuffle with a secure random source.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /**
     * Legacy toggle: picks the action that fits the current account status.
     */
    public function toggleActive(Request $request, User $user)
    {
        if ($user->is_active) {
            return $this->suspend($request, $user);
        }

        return $user->isPendingApproval()
            ? $this->approve($request, $user)
            : $this->activate($request, $user);
    }

    /**
     * Save an account status change, write the audit log, then send the Telegram notice.
     */
    private function applyAccountStatus(User $user, array $attributes, string $auditAction, array $auditValues): void
    {
        [$freshUser, $auditLogId] = DB::transaction(function () use ($user, $attributes, $auditAction, $auditValues) {
            // forceFill also saves remember_token, which is not mass assignable.
            $user->forceFill($attributes)->save();

            $auditLog = AuditLog::log($auditAction, 'Users', $user->id, null, array_merge([
                'username' => $user->username,
            ], $auditValues));

            return [$user->fresh(), $auditLog->id];
        });

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserStatusSafely(
            $freshUser,
            auth()->user(),
            'audit-' . $auditLogId
        ));
    }

    /**
     * Remove database sessions of a user so an old browser session ends.
     */
    private function invalidateUserSessions(User $user): void
    {
        $table = config('session.table', 'sessions');

        if (config('session.driver') === 'database' && Schema::hasTable($table)) {
            DB::table($table)->where('user_id', $user->id)->delete();
        }
    }

    private function statusError(string $title, string $text)
    {
        return back()->with('swal', [
            'icon' => 'error',
            'title' => $title,
            'text' => $text,
        ]);
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'អ្នកមិនអាចលុបគណនីផ្ទាល់ខ្លួនរបស់អ្នកបានឡើយ!');
        }

        if ($user->isAdmin() && User::whereHas('roles', fn($q) => $q->where('name', 'admin'))->count() <= 1) {
            return back()->with('error', 'មិនអាចលុបអ្នកគ្រប់គ្រងប្រព័ន្ធចុងក្រោយគេបង្អស់បានឡើយ!');
        }

        $name = $user->name;
        $user->delete();

        AuditLog::log('DELETE', 'Users', null, ['name' => $name]);

        return redirect()->route('users.index')
            ->with('success', "គណនី «{$name}» ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }
}
