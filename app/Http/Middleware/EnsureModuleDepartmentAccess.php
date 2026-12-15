<?php

namespace App\Http\Middleware;

use App\Models\Department;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleDepartmentAccess
{
    /**
     * Block a staff member from a module that belongs to another department.
     * Full-access roles (admin, pharmacist, super admin) pass.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'You do not have permission to access this module.');
        }

        if ($user->hasFullDepartmentAccess()) {
            return $next($request);
        }

        $requiredCode = Department::moduleDepartmentCode($module);
        $department = $user->hasApprovedDepartment() ? $user->department : null;

        if ($requiredCode === null || !$department || $department->code !== $requiredCode) {
            abort(403, 'You do not have permission to access this department.');
        }

        return $next($request);
    }
}
