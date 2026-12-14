<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function view(User $user, Department $department): bool
    {
        return $user->canAccessDepartment($department);
    }

    public function viewReports(User $user, Department $department): bool
    {
        return $user->canAccessDepartment($department);
    }
}
