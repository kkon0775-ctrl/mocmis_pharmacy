<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockReceivingAdminActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
    }

    public function test_admin_sees_view_edit_delete_buttons_on_verified_receivings_while_regular_staff_only_sees_view(): void
    {
        $admin = $this->actingAsAdmin();
        [$receiving] = $this->createVerifiedReceiving($admin);

        $this->get(route('receivings.index'))
            ->assertOk()
            ->assertSee(route('receivings.show', $receiving))
            ->assertSee(route('receivings.edit', $receiving))
            ->assertSee('action="' . route('receivings.destroy', $receiving) . '"', false);

        $this->get(route('receivings.show', $receiving))
            ->assertOk()
            ->assertSee(route('receivings.edit', $receiving))
            ->assertSee('action="' . route('receivings.destroy', $receiving) . '"', false);

        $staff = $this->actingAsStaffWithStockReceive();

        $this->get(route('receivings.index'))
            ->assertOk()
            ->assertSee(route('receivings.show', $receiving))
            ->assertDontSee(route('receivings.edit', $receiving))
            ->assertDontSee('action="' . route('receivings.destroy', $receiving) . '"', false);

        $this->get(route('receivings.show', $receiving))
            ->assertOk()
            ->assertDontSee(route('receivings.edit', $receiving))
            ->assertDontSee('action="' . route('receivings.destroy', $receiving) . '"', false);

        $this->get(route('receivings.edit', $receiving))->assertForbidden();
        $this->delete(route('receivings.destroy', $receiving))->assertForbidden();
        $this->assertNotNull($staff->id);
    }

    public function test_admin_can_edit_and_update_verified_receiving_and_adjust_batch_stock(): void
    {
        $admin = $this->actingAsAdmin();
        [$receiving, $supplier, $medicine, $batch, $warehouse] = $this->createVerifiedReceiving($admin, 20, 2.50);

        $this->get(route('receivings.edit', $receiving))
            ->assertOk()
            ->assertSee('BAT-ADMIN-01')
            ->assertSee($receiving->invoice_bill_number);

        $newExpDate = Carbon::today()->addMonths(24)->toDateString();

        $response = $this->put(route('receivings.update', $receiving), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'receiving_date' => Carbon::today()->toDateString(),
            'invoice_bill_number' => 'INV-UPDATED-02',
            'notes' => 'Updated by admin',
            'items' => [
                [
                    'medicine_id' => $medicine->id,
                    'batch_number' => 'BAT-ADMIN-01',
                    'exp_date' => $newExpDate,
                    'quantity' => 35,
                    'unit_price' => 3.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('receivings.show', $receiving));

        $receiving->refresh();
        $this->assertSame('INV-UPDATED-02', $receiving->invoice_bill_number);
        $this->assertSame('Updated by admin', $receiving->notes);
        $this->assertSame('105.00', (string) $receiving->total_amount);

        $updatedBatch = MedicineBatch::where('medicine_id', $medicine->id)
            ->where('batch_number', 'BAT-ADMIN-01')
            ->where('warehouse_id', $warehouse->id)
            ->firstOrFail();

        $this->assertSame(35, $updatedBatch->received_quantity);
        $this->assertSame(35, $updatedBatch->remaining_quantity);
        $this->assertSame($newExpDate, $updatedBatch->expiration_date->toDateString());
        $this->assertSame('3.00', (string) $updatedBatch->unit_cost);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE_VERIFIED_RECEIVE',
            'module' => 'StockReceiving',
            'record_id' => $receiving->id,
        ]);
        $this->assertNotNull($batch->id);
    }

    public function test_admin_update_of_verified_receiving_respects_already_issued_quantity(): void
    {
        $admin = $this->actingAsAdmin();
        [$receiving, $supplier, $medicine, $batch, $warehouse] = $this->createVerifiedReceiving($admin, 50, 2.00);

        // Simulate 30 units already issued from this batch (20 remaining)
        $batch->update(['remaining_quantity' => 20]);
        $expDate = $batch->expiration_date->toDateString();

        // Reducing below already-issued quantity (30) must fail safely
        $this->from(route('receivings.edit', $receiving))
            ->put(route('receivings.update', $receiving), [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'receiving_date' => Carbon::today()->toDateString(),
                'invoice_bill_number' => 'INV-FAIL',
                'items' => [
                    [
                        'medicine_id' => $medicine->id,
                        'batch_number' => 'BAT-ADMIN-01',
                        'exp_date' => $expDate,
                        'quantity' => 25,
                        'unit_price' => 2.00,
                    ],
                ],
            ])
            ->assertSessionHasErrors('receiving_error');

        $this->assertSame(50, $batch->fresh()->received_quantity);
        $this->assertSame(20, $batch->fresh()->remaining_quantity);

        // Reducing to 40 (>= 30 already issued) succeeds and leaves 10 remaining
        $this->put(route('receivings.update', $receiving), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'receiving_date' => Carbon::today()->toDateString(),
            'invoice_bill_number' => 'INV-OK-40',
            'items' => [
                [
                    'medicine_id' => $medicine->id,
                    'batch_number' => 'BAT-ADMIN-01',
                    'exp_date' => $expDate,
                    'quantity' => 40,
                    'unit_price' => 2.00,
                ],
            ],
        ])->assertRedirect(route('receivings.show', $receiving));

        $this->assertSame(40, $batch->fresh()->received_quantity);
        $this->assertSame(10, $batch->fresh()->remaining_quantity);
    }

    public function test_admin_can_delete_verified_receiving_only_when_stock_is_unused(): void
    {
        $admin = $this->actingAsAdmin();
        [$usedReceiving, , , $usedBatch] = $this->createVerifiedReceiving($admin, 40, 1.50, 'BAT-USED-01');
        $usedBatch->update(['remaining_quantity' => 15]);

        $this->from(route('receivings.index'))
            ->delete(route('receivings.destroy', $usedReceiving))
            ->assertRedirect(route('receivings.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stock_receivings', ['id' => $usedReceiving->id]);

        [$unusedReceiving, , , $unusedBatch] = $this->createVerifiedReceiving($admin, 25, 1.50, 'BAT-UNUSED-01');

        $this->delete(route('receivings.destroy', $unusedReceiving))
            ->assertRedirect(route('receivings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stock_receivings', ['id' => $unusedReceiving->id]);
        $this->assertDatabaseMissing('medicine_batches', ['id' => $unusedBatch->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DELETE_RECEIVE',
            'module' => 'StockReceiving',
            'record_id' => $unusedReceiving->id,
        ]);
    }

    public function test_admin_can_delete_cancelled_receiving_while_non_admin_cannot(): void
    {
        $admin = $this->actingAsAdmin();
        [$receiving] = $this->createVerifiedReceiving($admin, 10, 1.00, 'BAT-CAN-01');
        $receiving->update(['status' => 'cancelled']);

        $this->actingAsStaffWithStockReceive();
        $this->delete(route('receivings.destroy', $receiving))->assertForbidden();

        $this->actingAs($admin);
        $this->delete(route('receivings.destroy', $receiving))
            ->assertRedirect(route('receivings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stock_receivings', ['id' => $receiving->id]);
    }

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create([
            'username' => 'admin-test-' . uniqid(),
            'is_active' => true,
        ]);
        $role = Role::firstOrCreate(
            ['name' => 'admin'],
            ['display_name' => 'Administrator', 'display_name_km' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ']
        );
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->actingAs($user);

        return $user;
    }

    private function actingAsStaffWithStockReceive(): User
    {
        $user = User::factory()->create([
            'username' => 'staff-test-' . uniqid(),
            'is_active' => true,
        ]);
        $role = Role::create([
            'name' => 'warehouse-staff-' . uniqid(),
            'display_name' => 'Warehouse Staff',
        ]);
        $permission = Permission::where('name', 'stock.receive')->firstOrFail();
        $role->permissions()->sync([$permission->id]);

        // A staff member needs an approved department to open a module.
        $department = Department::firstOrCreate(
            ['code' => 'DEP-RECEIVE'],
            ['name' => 'ទទួលថ្នាំចូល', 'name_km' => 'ទទួលថ្នាំចូល', 'is_active' => true]
        );
        $user->update([
            'department_id' => $department->id,
            'department_approved_at' => now(),
            'department_approved_by' => $user->id,
        ]);

        $user->roles()->attach($role);
        $this->actingAs($user);

        return $user;
    }

    /**
     * @return array{StockReceiving, Supplier, Medicine, MedicineBatch, Warehouse}
     */
    private function createVerifiedReceiving(
        User $user,
        int $qty = 20,
        float $unitPrice = 2.50,
        string $batchNumber = 'BAT-ADMIN-01'
    ): array {
        $warehouse = Warehouse::where('code', 'WH-MAIN')->firstOrFail();
        $supplier = Supplier::create([
            'name' => 'Supplier ' . uniqid(),
            'code' => 'SUP-' . uniqid(),
            'status' => 'active',
        ]);
        $category = MedicineCategory::firstOrCreate(
            ['code' => 'CAT-REC-TEST'],
            ['name' => 'Receiving Test Category', 'status' => 'active']
        );
        $medicine = Medicine::create([
            'code' => 'MED-' . uniqid(),
            'name' => 'Test Medicine ' . uniqid(),
            'category_id' => $category->id,
            'unit' => 'box',
            'min_stock_level' => 5,
            'status' => 'active',
        ]);

        $expDate = Carbon::today()->addMonths(12);
        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplier->id,
            'batch_number' => $batchNumber,
            'expiration_date' => $expDate,
            'received_quantity' => $qty,
            'remaining_quantity' => $qty,
            'unit_cost' => $unitPrice,
            'status' => 'active',
        ]);

        $receiving = StockReceiving::create([
            'receiving_number' => 'REC-TEST-' . uniqid(),
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'receiving_date' => Carbon::today()->toDateString(),
            'invoice_bill_number' => 'INV-TEST-01',
            'total_amount' => $qty * $unitPrice,
            'received_by' => $user->id,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'status' => 'completed',
            'verification_status' => 'verified',
        ]);

        StockReceivingItem::create([
            'stock_receiving_id' => $receiving->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'batch_number' => $batchNumber,
            'expiration_date' => $expDate,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'total_price' => $qty * $unitPrice,
        ]);

        return [$receiving, $supplier, $medicine, $batch, $warehouse];
    }
}
