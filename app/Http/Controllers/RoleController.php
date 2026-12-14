<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\AuditLog;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with(['users'])->withCount('users', 'permissions')->get();
        $permissions = Permission::all()->groupBy('group');

        return view('roles.index', compact('roles', 'permissions'));
    }

    public function edit(Role $role)
    {
        $role->load(['permissions', 'users']);
        $permissions = Permission::all()->groupBy('group');

        return view('roles.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, Role $role)
    {
        $request->validate([
            'permission_ids'   => ['nullable', 'array'],
            'permission_ids.*' => ['exists:permissions,id'],
        ]);

        $newPermissionIds = collect($request->permission_ids ?? [])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
        $oldPermissionIds = $role->permissions()->pluck('permissions.id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        $auditLogId = DB::transaction(function () use ($role, $request) {
            $role->permissions()->sync($request->permission_ids ?? []);

            $auditLog = AuditLog::log('UPDATE_PERMISSIONS', 'Roles', $role->id, null, [
                'role' => $role->name,
                'permissions_count' => count($request->permission_ids ?? [])
            ]);

            return $auditLog->id;
        });

        if ($oldPermissionIds !== $newPermissionIds) {
            $permissionNames = Permission::whereIn('id', $newPermissionIds)
                ->orderBy('name')
                ->pluck('display_name')
                ->all();

            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendRolePermissionsChangedSafely(
                $role,
                $permissionNames,
                auth()->user(),
                'audit-' . $auditLogId
            ));
        }

        return redirect()->route('roles.index')
            ->with('success', "សិទ្ធិអនុញ្ញាតសម្រាប់តួនាទី «{$role->display_name_km}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'admin') {
            return back()->with('error', 'មិនអាចលុបតួនាទី admin បានឡើយ!');
        }

        if ($role->users()->exists()) {
            return back()->with('error', "មិនអាចលុបតួនាទី «{$role->display_name_km}» បានទេ ពីព្រោះនៅមានអ្នកប្រើប្រាស់ភ្ជាប់នឹងតួនាទីនេះ!");
        }

        $displayName = $role->display_name_km;
        $name = $role->name;

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();

            AuditLog::log('DELETE', 'Roles', null, ['role' => $role->name]);
        });

        return redirect()->route('roles.index')
            ->with('success', "តួនាទី «{$displayName}» ({$name}) ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }
}
