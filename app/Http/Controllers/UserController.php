<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\AuditLog;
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
        return view('users.create', compact('roles'));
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
        ], [
            'name.required'     => 'សូមបញ្ចូលឈ្មោះពេញ',
            'username.required' => 'សូមបញ្ចូលឈ្មោះអ្នកប្រើប្រាស់ (Username)',
            'username.unique'   => 'ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ',
            'email.required'    => 'សូមបញ្ចូលអ៊ីមែល',
            'email.unique'      => 'អ៊ីមែលនេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'role_ids.required' => 'សូមជ្រើសរើសតួនាទីយ៉ាងហោចណាស់មួយ',
        ]);

        $this->validateStaffRoleAssignment($request->role_ids);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name'         => $request->name,
                'username'     => strtolower(trim($request->username)),
                'email'        => strtolower(trim($request->email)),
                'phone_number' => $request->phone_number,
                'password'     => Hash::make($request->password),
                'is_active'    => $request->boolean('is_active', true),
            ]);

            $user->roles()->sync($request->role_ids);

            AuditLog::log('CREATE', 'Users', $user->id, null, [
                'username' => $user->username,
                'roles'    => $user->roles->pluck('name')->toArray()
            ]);

            return $user->fresh('roles');
        });

        app(TelegramNotificationService::class)->sendUserCreatedSafely(
            $user,
            auth()->user(),
            $user->roles->pluck('name')->all()
        );

        return redirect()->route('users.index')
            ->with('success', "គណនីបុគ្គលិក «{$user->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        return view('users.edit', compact('user', 'roles'));
    }

    public function show(User $user)
    {
        $user->load('roles');

        return view('users.show', compact('user'));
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

        $this->validateStaffRoleAssignment($request->role_ids, $user);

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
            app(TelegramNotificationService::class)->sendUserStatusSafely($updatedUser, auth()->user(), $eventKey);
        }

        if ($changedFields !== []) {
            app(TelegramNotificationService::class)->sendUserInfoChangedSafely(
                $updatedUser,
                $changedFields,
                auth()->user(),
                $eventKey
            );
        }

        if ($oldRoleNames !== $newRoleNames) {
            app(TelegramNotificationService::class)->sendUserRolesChangedSafely(
                $updatedUser,
                $newRoleNames,
                auth()->user(),
                $eventKey
            );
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
        app(TelegramNotificationService::class)->sendUserStatusSafely($user, auth()->user(), 'audit-' . $auditLogId);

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

    private function validateStaffRoleAssignment(array $roleIds, ?User $user = null): void
    {
        $roles = Role::whereIn('id', $roleIds)->get();

        if ($roles->contains('name', 'admin')) {
            $isExistingAdmin = $user?->isAdmin() === true;
            $isOnlyAdminRole = $roles->count() === 1;
            $hasAnotherAdmin = User::query()
                ->when($user, fn ($query) => $query->where('id', '!=', $user->getKey()))
                ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
                ->exists();

            if (!$isExistingAdmin || !$isOnlyAdminRole || $hasAnotherAdmin) {
                abort(422, 'តួនាទី Admin ត្រូវបានកំណត់សម្រាប់អ្នកគ្រប់គ្រងតែម្នាក់ប៉ុណ្ណោះ។');
            }

            return;
        }

        if ($roles->count() !== 1) {
            abort(422, 'បុគ្គលិកម្នាក់អាចកាន់កាប់បានតែផ្នែកមួយប៉ុណ្ណោះ។');
        }
    }
}
