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

    public function test_staff_sidebar_shows_only_the_assigned_department_modules(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');
        $issue = $this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ');

        $user = $this->employeeWithDepartment($receive, [
            'reports.view', 'stock.receive', 'stock.issue', 'medicines.view',
        ]);

        $html = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();

        // The assigned department module is visible, unrelated modules are not.
        $this->assertStringContainsString('href="' . route('receivings.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('issuings.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('medicines.index') . '"', $html);

        // No department list and no link to another department.
        $this->assertStringNotContainsString('href="' . route('departments.show', $issue) . '"', $html);
        $this->assertStringNotContainsString('Departments', $html);

        // The report menu points to the department report page.
        $this->assertStringContainsString('data-department-reports="' . $receive->id . '"', $html);
    }

    public function test_direct_url_to_another_department_returns_403(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $this->actingAs($user);
        $this->get(route('profile.show'))->assertOk();

        $this->get(route('departments.show', $ipd))->assertForbidden();
        $this->get(route('departments.reports', $ipd))->assertForbidden();
        $this->get(route('departments.reports.export', $ipd))->assertForbidden();

        $this->get(route('departments.show', $opd))->assertOk();
        $this->get(route('departments.reports', $opd))->assertOk();
    }

    public function test_an_assigned_department_grants_access_without_a_separate_approval_step(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view'], approved: false);

        $this->actingAs($user);

        // The assignment itself is the administrator decision.
        $this->get(route('departments.show', $opd))->assertOk();

        // Another department stays locked.
        $this->get(route('departments.show', $ipd))->assertForbidden();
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

    public function test_admin_can_access_all_departments(): void
    {
        [$opd, $ipd] = $this->departments();
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('departments.show', $opd))->assertOk();
        $this->get(route('departments.reports', $opd))->assertOk();
        $this->get(route('departments.show', $ipd))->assertOk();
        $this->get(route('departments.reports', $ipd))->assertOk();
    }

    public function test_administration_section_shows_only_with_admin_permissions(): void
    {
        [$opd] = $this->departments();
        $employee = $this->employeeWithDepartment($opd, ['reports.view']);

        $employeeHtml = $this->actingAs($employee)->get(route('profile.show'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/(Administration|រដ្ឋបាល)/u', $employeeHtml);
        $this->assertStringNotContainsString(route('users.index'), $employeeHtml);
        $this->assertStringNotContainsString(route('settings.index'), $employeeHtml);

        $adminHtml = $this->actingAs($this->adminUser())->get(route('profile.show'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/(Administration|រដ្ឋបាល)/u', $adminHtml);
        $this->assertStringContainsString(route('users.index'), $adminHtml);
    }

    public function test_employee_has_one_report_menu_and_the_global_report_page_is_admin_only(): void
    {
        [$opd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);

        $employeeHtml = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();
        $this->assertStringNotContainsString('href="' . route('reports.index') . '"', $employeeHtml);
        $this->assertStringContainsString('data-department-reports="' . $opd->id . '"', $employeeHtml);

        $adminHtml = $this->actingAs($this->adminUser())->get(route('profile.show'))->assertOk()->getContent();
        $this->assertStringContainsString('href="' . route('reports.index') . '"', $adminHtml);
    }

    public function test_admin_sidebar_shows_every_module_once(): void
    {
        $this->departments();
        $admin = $this->adminUser();

        $html = $this->actingAs($admin)->get(route('profile.show'))->assertOk()->getContent();

        foreach (['receivings', 'issuings', 'requests', 'transfers', 'warehouses', 'inventory', 'batches', 'expiration', 'suppliers', 'adjustments', 'movements'] as $route) {
            $this->assertSame(1, substr_count($html, 'href="' . route($route . '.index') . '"'), $route . ' must appear once.');
        }
    }

    public function test_dashboard_is_scoped_to_the_employee_department(): void
    {
        [$opd, $ipd] = $this->departments();
        $user = $this->employeeWithDepartment($opd, ['reports.view']);
        $otherUser = $this->employeeWithDepartment($ipd, ['reports.view']);

        $this->createIssuing($opd, $user, 'ISS-DASH-OWN');
        $this->createIssuing($ipd, $otherUser, 'ISS-DASH-OTHER');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ISS-DASH-OWN')
            ->assertDontSee('ISS-DASH-OTHER')
            ->assertSee('data-dashboard-department="' . $opd->id . '"', false);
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
        return [
            $this->department('DEP-TEST-OPD', 'ឱសថស្ថាន'),
            $this->department('DEP-TEST-IPD', 'ការិយាល័យអ្នកជំងឺ'),
        ];
    }

    private function department(string $code, string $name): Department
    {
        return Department::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'name_km' => $name, 'is_active' => true]
        );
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
