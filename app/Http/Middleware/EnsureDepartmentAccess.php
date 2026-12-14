<?php

namespace App\Http\Middleware;

use App\Models\Department;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDepartmentAccess
{
    /**
     * Block access to any department other than the user's approved department.
     * Admins and authorized super admins bypass the department lock.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'You do not have permission to access this department.');
        }

        $department = $request->route('department');

        if (!$department instanceof Department) {
            $department = Department::find($department);
        }

        if (!$department) {
            abort(404);
        }

        if (!$user->canAccessDepartment($department)) {
            abort(403, 'You do not have permission to access this department.');
        }

        return $next($request);
    }
}
