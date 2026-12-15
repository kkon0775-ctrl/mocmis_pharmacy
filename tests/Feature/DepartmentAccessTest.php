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

class DepartmentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
    }

    public function test_pharmacist_has_the_same_full_access_as_admin(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');
        $issue = $this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ');

        $pharmacist = $this->userWithRole('pharmacist');

        $this->assertTrue($pharmacist->hasFullDepartmentAccess());
        $this->assertTrue($pharmacist->hasPermission('users.manage'));
        $this->assertTrue($pharmacist->hasPermission('settings.manage'));

        $this->actingAs($pharmacist);
        $this->get(route('departments.show', $receive))->assertOk();
        $this->get(route('departments.reports', $issue))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-dashboard-department', false);

        $html = $this->get(route('profile.show'))->assertOk()->getContent();
        $this->assertStringContainsString('href="' . route('users.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('medicines.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('receivings.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('issuings.index') . '"', $html);
    }

    public function test_staff_cannot_open_modules_of_another_department(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');

        $staff = $this->employee($receive, [
            'stock.receive', 'stock.issue', 'medicines.view', 'reports.view',
        ]);

        $this->actingAs($staff);
        $this->get(route('receivings.index'))->assertOk();
        $this->get(route('issuings.index'))->assertForbidden();
        $this->get(route('inventory.index'))->assertForbidden();
        $this->get(route('requests.index'))->assertForbidden();
    }

    public function test_staff_cannot_open_global_reports_other_than_issuing(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');
        $staff = $this->employee($receive, ['reports.view']);

        $this->actingAs($staff);
        $this->get(route('reports.index', ['type' => 'current_stock']))->assertForbidden();
        $this->get(route('reports.index', ['type' => 'current_stock', 'export' => 'csv']))->assertForbidden();
        $this->get(route('reports.index', ['type' => 'issuing']))->assertOk();
    }

    public function test_staff_cannot_view_an_issuing_made_by_another_department(): void
    {
        $issue = $this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ');
        $stock = $this->department('DEP-STOCK', 'គ្រប់គ្រងស្តុក');

        $staff = $this->employee($issue, ['stock.issue', 'reports.view']);
        $outsider = $this->employee($stock, ['stock.issue']);

        $own = $this->createIssuing($staff, 'ISS-OWN-DEPT');
        $other = $this->createIssuing($outsider, 'ISS-OTHER-DEPT');

        $this->actingAs($staff);
        $this->get(route('issuings.show', $own))->assertOk();
        $this->get(route('issuings.show', $other))->assertForbidden();
        $this->get(route('issuings.edit', $other))->assertForbidden();
        $this->get(route('issuings.destroy', $other))->assertForbidden();

        $this->get(route('issuings.index'))
            ->assertOk()
            ->assertSee('ISS-OWN-DEPT')
            ->assertDontSee('ISS-OTHER-DEPT');
    }

    private function department(string $code, string $name): Department
    {
        return Department::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'name_km' => $name, 'is_active' => true]
        );
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create([
            'username' => 'access-' . $roleName . '-' . uniqid(),
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucfirst($roleName)]
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user->fresh('roles');
    }

    private function employee(Department $department, array $permissions): User
    {
        $role = Role::create([
            'name' => 'access-role-' . uniqid(),
            'display_name' => 'Access Test Role',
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
            'username' => 'access-user-' . uniqid(),
            'is_active' => true,
            'department_id' => $department->id,
            'department_approved_at' => Carbon::now(),
            'department_approved_by' => 1,
        ]);

        $user->roles()->attach($role);

        return $user->fresh('roles');
    }

    private function createIssuing(User $issuer, string $number): StockIssuing
    {
        return StockIssuing::create([
            'issuing_number' => $number,
            'issuing_date' => Carbon::today()->toDateString(),
            'receiving_department' => 'ផ្នែកជំងឺក្រៅ (OPD Consultation)',
            'purpose' => 'Department access test',
            'issued_by' => $issuer->id,
            'status' => 'completed',
            'approval_status' => 'approved',
        ]);
    }
}
