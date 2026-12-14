<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\AuditLog;
use App\Models\Department;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($rq) => $rq->where('name', $request->role));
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
        $roles = Role::all();
        $departments = Department::active()->orderBy('name')->get();

        return view('users.create', compact('roles', 'departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'password'     => ['required', 'confirmed', Rules\Password::defaults()],
            'role_ids'     => ['required', 'array', 'min:1'],
            'role_ids.*'   => ['exists:roles,id'],
            'is_active'    => ['boolean'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ], [
            'name.required'     => 'សូមបញ្ចូលឈ្មោះពេញ',
            'username.required' => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'   => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ',
            'email.required'    => 'សូមបញ្ចូលអ៊ីមែល',
            'email.unique'      => 'អ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'role_ids.required' => 'សូមជ្រើសរើសតួនាទីយ៉ាងហោចណាស់មួយ',
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'         => $request->name,
                'username'     => strtolower(trim($request->username)),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'password'     => Hash::make($request->password),
                'is_active'    => $request->boolean('is_active', true),
                'department_id' => $request->input('department_id') ?: null,
                'department_approved_at' => $request->filled('department_id') ? now() : null,
                'department_approved_by' => $request->filled('department_id') ? auth()->id() : null,
            ]);

            $user->roles()->sync($request->role_ids);

            AuditLog::log('CREATE', 'Users', $user->id, null, [
                'username' => $user->username,
                'roles'    => $user->roles->pluck('name')->toArray()
            ]);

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
        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,' . $user->id],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'password'     => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role_ids'     => ['required', 'array', 'min:1'],
            'role_ids.*'   => ['exists:roles,id'],
            'is_active'    => ['boolean'],
        ]);

        $oldRoleNames = $user->roles()->orderBy('name')->pluck('name')->all();
        $oldUserData = $user->only(['name', 'username', 'email', 'phone_number']);
        $wasActive = (bool) $user->is_active;
        [$updatedUser, $auditLogId] = DB::transaction(function () use ($request, $user) {
            $userData = [
                'name'         => $request->name,
                'username'     => strtolower(trim($request->username)),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'is_active'    => $request->boolean('is_active'),
            ];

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
        $newRoleNames = $updatedUser->roles->pluck('name')->sort()->values()->all();
        $eventKey = 'audit-' . $auditLogId;
        $changedFields = array_keys(array_filter(
            $oldUserData,
            fn ($oldValue, $field): bool => $oldValue !== $updatedUser->{$field},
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

    public function toggleActive(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'អ្នកមិនអាចផ្អាកគណនីផ្ទាល់ខ្លួនរបស់អ្នកបានឡើយ!');
        }

        [$user, $auditLogId] = DB::transaction(function () use ($user) {
            $user->is_active = !$user->is_active;
            $user->save();

            $auditLog = AuditLog::log('TOGGLE_ACTIVE', 'Users', $user->id, null, ['is_active' => $user->is_active]);

            return [$user->fresh(), $auditLog->id];
        });
        $statusText = $user->is_active ? 'សកម្ម (Active)' : 'អសកម្ម (Deactivated)';
        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendUserStatusSafely($user, auth()->user(), 'audit-' . $auditLogId));

        return back()->with('success', "គណនីបុគ្គលិក «{$user->name}» ត្រូវបានប្តូរទៅជា «{$statusText}»!");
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
