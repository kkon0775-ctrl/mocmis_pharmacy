<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permission;
use App\Models\AuditLog;
use Illuminate\Http\Request;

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

        $role->permissions()->sync($request->permission_ids ?? []);

        AuditLog::log('UPDATE_PERMISSIONS', 'Roles', $role->id, null, [
            'role' => $role->name,
            'permissions_count' => count($request->permission_ids ?? [])
        ]);

        return redirect()->route('roles.index')
            ->with('success', "សិទ្ធិអនុញ្ញាតសម្រាប់តួនាទី «{$role->display_name_km}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }
}
