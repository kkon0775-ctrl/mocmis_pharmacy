<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StockIssuing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
    }

    public function test_assigned_department_is_unlocked_and_other_departments_are_visible_but_locked(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $response = $this->actingAs($user)->get(route('profile.show'));

        $response->assertOk();
        $response->assertSee('data-department-unlocked="' . $opd->id . '"', false);
        $response->assertSee(route('departments.show', $opd));
        $response->assertSee('data-department-locked="' . $ipd->id . '"', false);
        $response->assertSee('You do not have permission to access this department.');
        $response->assertDontSee(route('departments.show', $ipd));
    }

    public function test_locked_menu_has_no_link_and_direct_url_returns_403(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $this->actingAs($user);
        $this->get(route('profile.show'))
            ->assertOk()
            ->assertDontSee('href="' . route('departments.show', $ipd) . '"', false);

        $this->get(route('departments.show', $ipd))->assertForbidden();
        $this->get(route('departments.reports', $ipd))->assertForbidden();
        $this->get(route('departments.reports.export', $ipd))->assertForbidden();

        $this->get(route('departments.show', $opd))->assertOk();
        $this->get(route('departments.reports', $opd))->assertOk();
    }

    public function test_unapproved_department_assignment_stays_locked(): void
    {
        [$opd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view'], approved: false);

        $this->actingAs($user)->get(route('departments.show', $opd))->assertForbidden();
    }

    public function test_department_reports_are_scoped_and_export_is_scoped(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $this->createIssuing($opd, $user, 'ISS-OPD-1');
        $this->createIssuing($ipd, $user, 'ISS-IPD-1');

        $this->actingAs($user)
            ->get(route('departments.reports', $opd))
            ->assertOk()
            ->assertSee('ISS-OPD-1')
            ->assertDontSee('ISS-IPD-1');

        $export = $this->get(route('departments.reports.export', $opd))->assertOk();
        $this->assertStringContainsString('ISS-OPD-1', $export->getContent());
        $this->assertStringNotContainsString('ISS-IPD-1', $export->getContent());
    }

    public function test_report_url_parameter_cannot_reach_another_department(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $this->actingAs($user)
            ->get(route('reports.index', ['type' => 'issuing', 'department' => $ipd->name]))
            ->assertForbidden();

        $this->get(route('reports.index', ['type' => 'issuing', 'department' => $ipd->name, 'export' => 'csv']))
            ->assertForbidden();

        $this->get(route('reports.index', ['type' => 'issuing', 'department' => $opd->name]))
            ->assertOk();
    }

    public function test_admin_can_access_all_departments_without_locks(): void
    {
        [$opd, $ipd] = $this->departments();
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('departments.show', $opd))->assertOk();
        $this->get(route('departments.reports', $opd))->assertOk();
        $this->get(route('departments.show', $ipd))->assertOk();
        $this->get(route('departments.reports', $ipd))->assertOk();

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertDontSee('data-department-locked', false);
    }

    public function test_changing_department_updates_access_immediately(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);
        $admin = $this->adminUser();

        $this->actingAs($user);
        $this->get(route('departments.show', $opd))->assertOk();
        $this->get(route('departments.show', $ipd))->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('users.department.update', $user), [
                'department_id' => $ipd->id,
                'department_approved' => 1,
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame($ipd->id, (int) $user->department_id);
        $this->assertNotNull($user->department_approved_at);

        $this->actingAs($user);
        $this->get(route('departments.show', $opd))->assertForbidden();
        $this->get(route('departments.show', $ipd))->assertOk();
    }

    /**
     * @return array{0: Department, 1: Department}
     */
    private function departments(): array
    {
        $opd = Department::where('code', 'DEP-RECEIVE')->firstOrFail();
        $ipd = Department::where('code', 'DEP-ISSUE')->firstOrFail();

        return [$opd, $ipd];
    }

    private function employeeWithDepartment(Department $department, array $permissions, bool $approved = true): User
    {
        $role = Role::create([
            'name' => 'dept-role-' . uniqid(),
            'display_name' => 'Department Test Role',
        ]);

        $ids = [];

        foreach ($permissions as $name) {
            $ids[] = Permission::firstOrCreate(
                ['name' => $name],
                ['display_name' => $name, 'display_name_km' => $name, 'group' => 'Test']
            )->id;
        }

        $role->permissions()->sync($ids);

        $user = User::factory()->create([
            'username' => 'dept-user-' . uniqid(),
            'is_active' => true,
            'department_id' => $department->id,
            'department_approved_at' => $approved ? Carbon::now() : null,
            'department_approved_by' => $approved ? 1 : null,
        ]);

        $user->roles()->attach($role);

        return $user->fresh('roles');
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'username' => 'dept-admin-' . uniqid(),
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'display_name_km' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ']
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user->fresh('roles');
    }

    private function createIssuing(Department $department, User $issuer, string $number): StockIssuing
    {
        return StockIssuing::create([
            'issuing_number' => $number,
            'issuing_date' => Carbon::today()->toDateString(),
            'receiving_department' => $department->name,
            'purpose' => 'Department scoping test',
            'issued_by' => $issuer->id,
            'status' => 'completed',
            'approval_status' => 'approved',
        ]);
    }
}
