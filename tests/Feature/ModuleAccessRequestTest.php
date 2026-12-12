<?php

namespace Tests\Feature;

use App\Models\ModuleAccessRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class ModuleAccessRequestTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'username' => fake()->unique()->userName(),
            'is_active' => true,
        ], $attributes));
    }

    private function admin(): User
    {
        $admin = $this->user(['username' => 'module-admin']);
        $admin->roles()->attach(Role::where('name', 'admin')->firstOrFail());
        return $admin;
    }

    public function test_registration_creates_pending_requests_without_granting_permissions(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'New Staff',
            'username' => 'new-staff',
            'email' => 'new-staff@example.test',
            'phone_number' => '012345678',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'module_keys' => ['stock_receiving', 'reports'],
        ]);

        $response->assertRedirect(route('login'));
        $user = User::where('username', 'new-staff')->firstOrFail();

        $this->assertCount(0, $user->roles);
        $this->assertDatabaseHas('module_access_requests', [
            'user_id' => $user->id,
            'module_key' => 'stock_receiving',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('module_access_requests', [
            'user_id' => $user->id,
            'module_key' => 'reports',
            'status' => 'pending',
        ]);
        $this->assertFalse($user->fresh()->hasPermission('stock.receive'));
    }

    public function test_registration_requires_at_least_one_supported_module(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'No Module',
            'username' => 'no-module',
            'email' => 'no-module@example.test',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'module_keys' => [],
        ]);

        $response->assertRedirect(route('register'))->assertSessionHasErrors('module_keys');
        $this->assertDatabaseMissing('users', ['username' => 'no-module']);
    }

    public function test_admin_can_approve_and_reject_module_requests(): void
    {
        $admin = $this->admin();
        $user = $this->user(['username' => 'pending-staff']);
        $permission = Permission::where('name', 'stock.receive')->firstOrFail();
        $request = ModuleAccessRequest::create([
            'user_id' => $user->id,
            'module_key' => 'stock_receiving',
            'permission_id' => $permission->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('module-access-requests.approve', $request))
            ->assertRedirect();
        $this->assertDatabaseHas('module_access_requests', ['id' => $request->id, 'status' => 'approved']);
        $this->assertTrue($user->fresh()->hasPermission('stock.receive'));

        $reports = Permission::where('name', 'reports.view')->firstOrFail();
        $rejected = ModuleAccessRequest::create([
            'user_id' => $user->id,
            'module_key' => 'reports',
            'permission_id' => $reports->id,
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('module-access-requests.reject', $rejected), [
            'rejection_reason' => 'Not assigned to reporting.',
        ])->assertRedirect();

        $this->assertDatabaseHas('module_access_requests', [
            'id' => $rejected->id,
            'status' => 'rejected',
            'rejection_reason' => 'Not assigned to reporting.',
        ]);
        $this->assertFalse($user->fresh()->hasPermission('reports.view'));
    }

    public function test_non_admin_cannot_approve_module_requests(): void
    {
        $staff = $this->user(['username' => 'ordinary-staff']);
        $user = $this->user(['username' => 'requested-staff']);
        $permission = Permission::where('name', 'stock.receive')->firstOrFail();
        $request = ModuleAccessRequest::create([
            'user_id' => $user->id,
            'module_key' => 'stock_receiving',
            'permission_id' => $permission->id,
            'status' => 'pending',
        ]);

        $this->actingAs($staff)->post(route('module-access-requests.approve', $request))->assertForbidden();
        $this->assertDatabaseHas('module_access_requests', ['id' => $request->id, 'status' => 'pending']);
    }

    public function test_duplicate_permission_is_not_attached_twice_and_sidebar_is_permission_aware(): void
    {
        $admin = $this->admin();
        $user = $this->user(['username' => 'limited-staff']);
        $permission = Permission::where('name', 'medicines.view')->firstOrFail();

        foreach (['medicine_management', 'warehouse_inventory'] as $moduleKey) {
            $request = ModuleAccessRequest::create([
                'user_id' => $user->id,
                'module_key' => $moduleKey,
                'permission_id' => $permission->id,
                'status' => 'pending',
            ]);
            $this->actingAs($admin)->post(route('module-access-requests.approve', $request));
        }

        $this->assertDatabaseCount('permission_user', 1);
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Medicine Management')
            ->assertDontSee('Stock Receiving');

        $this->actingAs($this->user(['username' => 'blocked-staff']))
            ->get(route('receivings.index'))
            ->assertForbidden();
    }

    public function test_duplicate_module_request_is_rejected_by_database_constraint(): void
    {
        $user = $this->user(['username' => 'duplicate-request-user']);
        $permission = Permission::where('name', 'stock.receive')->firstOrFail();

        ModuleAccessRequest::create([
            'user_id' => $user->id,
            'module_key' => 'stock_receiving',
            'permission_id' => $permission->id,
            'status' => 'pending',
        ]);

        $this->expectException(QueryException::class);
        ModuleAccessRequest::create([
            'user_id' => $user->id,
            'module_key' => 'stock_receiving',
            'permission_id' => $permission->id,
            'status' => 'pending',
        ]);
    }
}
