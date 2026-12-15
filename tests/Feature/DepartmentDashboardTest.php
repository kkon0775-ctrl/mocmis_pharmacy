<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\MedicineRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StockIssuing;
use App\Models\StockReceiving;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
    }

    public function test_stock_receiving_staff_sees_only_the_receiving_menu_and_data(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');
        $staff = $this->staff($receive, ['stock.receive', 'stock.issue', 'reports.view']);

        $this->receiving($staff, 'RCV-OWN-1');
        $this->issuing($this->staff($this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ'), ['stock.issue']), 'ISS-OTHER-1');

        $html = $this->actingAs($staff)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('receivings.index') . '"', $html);
        $this->assertStringContainsString('ប្រតិបត្តិការឃ្លាំង', $html);

        foreach (['issuings', 'requests', 'transfers', 'warehouses', 'inventory', 'batches', 'expiration', 'suppliers', 'adjustments', 'movements'] as $module) {
            $this->assertStringNotContainsString('href="' . route($module . '.index') . '"', $html, $module . ' must be hidden.');
        }

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('RCV-OWN-1')
            ->assertDontSee('ISS-OTHER-1')
            ->assertDontSee('Out of Stock')
            ->assertSee('data-dashboard-department="' . $receive->id . '"', false);
    }

    public function test_stock_issuing_staff_sees_only_the_issuing_menu_and_data(): void
    {
        $issue = $this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ');
        $staff = $this->staff($issue, ['stock.issue', 'stock.receive', 'reports.view']);

        $this->issuing($staff, 'ISS-OWN-1');
        $this->receiving($this->staff($this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល'), ['stock.receive']), 'RCV-OTHER-1');

        $html = $this->actingAs($staff)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('issuings.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('receivings.index') . '"', $html);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ISS-OWN-1')
            ->assertDontSee('RCV-OTHER-1')
            ->assertSee('data-dashboard-department="' . $issue->id . '"', false);
    }

    public function test_medicine_request_staff_sees_only_the_request_menu_and_data(): void
    {
        $request = $this->department('DEP-REQUEST', 'សំណើសុំថ្នាំ');
        $staff = $this->staff($request, ['requests.manage', 'stock.receive', 'stock.issue', 'reports.view']);

        $this->medicineRequest($staff, 'REQ-OWN-1');
        $this->issuing($this->staff($this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ'), ['stock.issue']), 'ISS-OTHER-2');

        $html = $this->actingAs($staff)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('requests.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('issuings.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('receivings.index') . '"', $html);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('REQ-OWN-1')
            ->assertDontSee('ISS-OTHER-2')
            ->assertSee('data-dashboard-department="' . $request->id . '"', false);
    }

    public function test_a_department_without_a_module_shows_no_empty_section_heading(): void
    {
        $department = $this->department('DEP-TEST-NONE', 'ផ្នែកសាកល្បង');
        $staff = $this->staff($department, ['reports.view']);

        $html = $this->actingAs($staff)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringNotContainsString('ប្រតិបត្តិការឃ្លាំង', $html);
        $this->assertStringNotContainsString('Warehouse Operations', $html);
        $this->assertStringContainsString('href="' . route('dashboard') . '"', $html);
    }

    public function test_every_department_dashboard_renders(): void
    {
        $codes = [
            'DEP-RECEIVE', 'DEP-ISSUE', 'DEP-REQUEST', 'DEP-TRANSFER', 'DEP-WAREHOUSE',
            'DEP-STOCK', 'DEP-BATCH', 'DEP-EXPIRY', 'DEP-SUPPLIER', 'DEP-ADJUST', 'DEP-MOVEMENT',
        ];

        $permissions = [
            'medicines.view', 'stock.receive', 'stock.issue', 'requests.manage',
            'transfers.manage', 'warehouses.manage', 'suppliers.manage', 'stock.adjust',
            'batches.manage', 'reports.view',
        ];

        foreach ($codes as $code) {
            $department = $this->department($code, $code);
            $staff = $this->staff($department, $permissions);

            $this->actingAs($staff)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-dashboard-department="' . $department->id . '"', false);
        }
    }

    public function test_a_staff_member_without_an_approval_timestamp_still_sees_the_department_data(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');

        // The real staff accounts hold the pharmacy role and no approval date.
        $staff = $this->staff($receive, ['medicines.view', 'stock.issue', 'reports.view'], approved: false);

        $this->receiving($staff, 'RCV-REAL-1');

        $html = $this->actingAs($staff)->get(route('profile.show'))->assertOk()->getContent();
        $this->assertStringContainsString('href="' . route('receivings.index') . '"', $html);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('RCV-REAL-1')
            ->assertSee('data-dashboard-department="' . $receive->id . '"', false)
            ->assertDontSee('មិនទាន់មានផ្នែកដែលបានអនុម័ត');
    }

    public function test_the_department_grants_the_permission_of_its_own_module(): void
    {
        $receive = $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');

        // The role has no stock.receive permission at all.
        $staff = $this->staff($receive, ['medicines.view']);

        $this->assertTrue($staff->hasPermission('stock.receive'));
        $this->assertFalse($staff->hasPermission('stock.issue'));

        $this->actingAs($staff)->get(route('receivings.index'))->assertOk();
        $this->actingAs($staff)->get(route('issuings.index'))->assertForbidden();
    }

    public function test_a_department_without_records_shows_a_clear_empty_state(): void
    {
        $adjust = $this->department('DEP-ADJUST', 'កែតម្រូវស្តុក');
        $staff = $this->staff($adjust, ['stock.adjust']);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-dashboard-department="' . $adjust->id . '"', false)
            ->assertSee('មិនទាន់មានការកែតម្រូវស្តុក');
    }

    public function test_admin_keeps_every_menu_and_the_full_dashboard(): void
    {
        $this->department('DEP-RECEIVE', 'ទទួលថ្នាំចូល');
        $admin = $this->fullAccessUser('admin');

        $html = $this->actingAs($admin)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('ប្រតិបត្តិការឃ្លាំង', $html);

        foreach (['receivings', 'issuings', 'requests', 'transfers', 'warehouses', 'inventory', 'batches', 'expiration', 'suppliers', 'adjustments', 'movements', 'medicines', 'reports', 'users', 'roles', 'settings', 'audit-logs'] as $module) {
            $this->assertStringContainsString('href="' . route($module . '.index') . '"', $html, $module . ' must be visible.');
        }

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-dashboard-department', false)
            ->assertSee('ថ្នាំសរុប');
    }

    public function test_pharmacist_keeps_every_menu_and_the_full_dashboard(): void
    {
        $this->department('DEP-ISSUE', 'បញ្ចេញថ្នាំ');
        $pharmacist = $this->fullAccessUser('pharmacist');

        $html = $this->actingAs($pharmacist)->get(route('profile.show'))->assertOk()->getContent();

        $this->assertStringContainsString('ប្រតិបត្តិការឃ្លាំង', $html);
        $this->assertStringContainsString('href="' . route('receivings.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('issuings.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('reports.index') . '"', $html);

        $this->actingAs($pharmacist)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-dashboard-department', false)
            ->assertSee('ថ្នាំសរុប');
    }

    private function department(string $code, string $name): Department
    {
        return Department::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'name_km' => $name, 'is_active' => true]
        );
    }

    /**
     * @param array<int, string> $permissions
     */
    private function staff(Department $department, array $permissions, bool $approved = true): User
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

    private function fullAccessUser(string $roleName): User
    {
        $user = User::factory()->create([
            'username' => $roleName . '-' . uniqid(),
            'is_active' => true,
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['display_name' => ucfirst($roleName)]
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user->fresh('roles');
    }

    private function receiving(User $user, string $number): StockReceiving
    {
        $supplier = Supplier::firstOrCreate(
            ['code' => 'SUP-TEST'],
            ['name' => 'Test Supplier', 'status' => 'active']
        );

        return StockReceiving::create([
            'receiving_number' => $number,
            'supplier_id' => $supplier->id,
            'receiving_date' => Carbon::today()->toDateString(),
            'received_by' => $user->id,
            'status' => 'completed',
            'verification_status' => 'verified',
        ]);
    }

    private function issuing(User $user, string $number): StockIssuing
    {
        return StockIssuing::create([
            'issuing_number' => $number,
            'issuing_date' => Carbon::today()->toDateString(),
            'receiving_department' => 'Test Department',
            'purpose' => 'Department dashboard test',
            'issued_by' => $user->id,
            'status' => 'completed',
            'approval_status' => 'approved',
        ]);
    }

    private function medicineRequest(User $user, string $number): MedicineRequest
    {
        return MedicineRequest::create([
            'request_number' => $number,
            'request_type' => 'quarterly',
            'request_date' => Carbon::today()->toDateString(),
            'department_name' => 'Test Department',
            'status' => 'submitted',
            'requested_by' => $user->id,
        ]);
    }
}
