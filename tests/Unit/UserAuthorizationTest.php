<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_role_has_full_access_even_when_role_name_has_case_or_whitespace_variation(): void
    {
        $admin = User::factory()->create(['username' => 'admin_test']);
        $adminRole = Role::create([
            'name' => ' Admin ',
            'display_name' => 'Administrator',
        ]);
        $admin->roles()->attach($adminRole);

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasPermission('any.permission'));
        $this->assertTrue($admin->hasRole('roles.manage'));
    }
}
