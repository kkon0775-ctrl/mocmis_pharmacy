<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class MedicineFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32))]);
        $this->withoutVite();
    }

    public function test_medicine_can_be_created_with_a_manufacturer_and_normalized_barcode(): void
    {
        $this->actingAsWithPermissions(['medicines.create', 'medicines.view']);
        $this->get(route('medicines.create'))
            ->assertOk()
            ->assertSee('manufacturer_search')
            ->assertSee('barcode');

        $manufacturer = $this->createSupplier('Acme Manufacturing', 'SUP-101');

        $response = $this->post(route('medicines.store'), $this->medicineData([
            'barcode' => '  ab- 12  ',
            'manufacturer_id' => $manufacturer->id,
        ]));

        $medicine = Medicine::where('code', 'MED-TEST-01')->firstOrFail();
        $response->assertRedirect(route('medicines.show', $medicine));
        $this->assertSame('AB12', $medicine->barcode);
        $this->assertSame($manufacturer->id, $medicine->manufacturer->id);
        $this->get(route('medicines.show', $medicine))
            ->assertSee('Acme Manufacturing')
            ->assertSee('AB12');

        $this->post(route('medicines.store'), $this->medicineData([
            'code' => 'MED-TEST-02',
            'barcode' => 'ab-12',
        ]))->assertSessionHasErrors('barcode');
    }

    public function test_array_barcode_on_create_returns_a_json_validation_error(): void
    {
        $this->actingAsWithPermissions(['medicines.create']);

        $response = $this->postJson(route('medicines.store'), $this->medicineData([
            'barcode' => ['AB123'],
        ]));

        $this->assertSame(422, $response->status(), $response->getContent());
        $this->assertArrayHasKey('barcode', $response->json('errors'));

        $this->assertDatabaseCount('medicines', 0);
    }

    public function test_array_barcode_on_update_returns_a_json_validation_error_without_changing_the_barcode(): void
    {
        $this->actingAsWithPermissions(['medicines.edit']);
        $medicine = Medicine::create($this->medicineData(['barcode' => 'KEEP-123']));

        $response = $this->putJson(route('medicines.update', $medicine), $this->medicineData([
            'code' => $medicine->code,
            'name' => $medicine->name,
            'barcode' => ['AB123'],
        ]));

        $this->assertSame(422, $response->status(), $response->getContent());
        $this->assertArrayHasKey('barcode', $response->json('errors'));

        $this->assertSame('KEEP-123', $medicine->fresh()->barcode);
    }

    public function test_non_string_barcode_on_create_returns_a_json_validation_error(): void
    {
        $this->actingAsWithPermissions(['medicines.create']);

        foreach ([12345, (object) ['value' => 'AB123']] as $barcode) {
            $response = $this->postJson(route('medicines.store'), $this->medicineData([
                'barcode' => $barcode,
            ]));

            $this->assertSame(422, $response->status(), $response->getContent());
            $this->assertArrayHasKey('barcode', $response->json('errors'));
        }

        $this->assertDatabaseCount('medicines', 0);
    }

    public function test_edit_form_keeps_an_inactive_manufacturer_available_for_existing_medicines(): void
    {
        $this->actingAsWithPermissions(['medicines.edit']);
        $manufacturer = $this->createSupplier('Inactive Manufacturer', 'SUP-107');
        $manufacturer->update(['status' => 'inactive']);
        $medicine = Medicine::create($this->medicineData(['manufacturer_id' => $manufacturer->id]));

        $this->get(route('medicines.edit', $medicine))
            ->assertOk()
            ->assertSee('manufacturer_search')
            ->assertSee('Inactive Manufacturer')
            ->assertSee('value="'.$manufacturer->id.'"', false);
    }

    public function test_medicine_update_preserves_an_omitted_barcode_and_allows_clearing_manufacturer(): void
    {
        $this->actingAsWithPermissions(['medicines.edit']);
        $manufacturer = $this->createSupplier('Existing Manufacturer', 'SUP-102');
        $medicine = Medicine::create($this->medicineData([
            'manufacturer_id' => $manufacturer->id,
            'barcode' => 'KEEP-123',
        ]));
        $update = $this->medicineData([
            'code' => $medicine->code,
            'name' => $medicine->name,
            'manufacturer_id' => null,
        ]);
        unset($update['barcode']);

        $this->put(route('medicines.update', $medicine), $update)
            ->assertRedirect(route('medicines.show', $medicine));

        $medicine->refresh();
        $this->assertSame('KEEP-123', $medicine->barcode);
        $this->assertNull($medicine->manufacturer_id);
    }

    public function test_generated_barcode_is_a_valid_ean13_value(): void
    {
        $this->actingAsWithPermissions(['medicines.create']);

        $response = $this->getJson(route('medicines.generate-barcode'));
        $response->assertOk();

        $barcode = $response->json('barcode');
        $this->assertMatchesRegularExpression('/^\d{13}$/', $barcode);
        $sum = 0;
        foreach (str_split(substr($barcode, 0, 12)) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }
        $this->assertSame((10 - ($sum % 10)) % 10, (int) substr($barcode, 12, 1));
    }

    public function test_inline_company_creation_requires_suppliers_manage_permission(): void
    {
        $this->actingAsWithPermissions(['medicines.create']);
        $this->postJson(route('medicine-companies.store'), ['name' => 'Restricted Company'])->assertForbidden();
        $this->assertSame(0, Supplier::count());

        $this->actingAsWithPermissions(['suppliers.manage']);
        $this->postJson(route('medicine-companies.store'), ['name' => '  Inline   Company  '])
            ->assertCreated()
            ->assertJsonPath('name', 'Inline   Company');

        $supplier = Supplier::firstOrFail();
        $this->assertSame('inline company', $supplier->name_key);
    }

    public function test_supplier_duplicate_creation_and_update_are_rejected_but_valid_update_is_normalized(): void
    {
        $this->actingAsWithPermissions(['suppliers.manage']);
        $this->createSupplier('North  Medical', 'SUP-103');

        $this->post(route('suppliers.store'), [
            'name' => ' north medical ',
            'code' => 'SUP-104',
            'status' => 'active',
        ])->assertSessionHasErrors('name');

        $target = $this->createSupplier('South Medical', 'SUP-105');
        $this->put(route('suppliers.update', $target), [
            'name' => 'NORTH MEDICAL',
            'code' => 'SUP-105',
            'status' => 'active',
        ])->assertSessionHasErrors('name');

        $this->put(route('suppliers.update', $target), [
            'name' => '  Updated   Supplier ',
            'code' => 'SUP-105',
            'status' => 'active',
        ])->assertRedirect(route('suppliers.show', $target));

        $this->assertSame('updated supplier', $target->fresh()->name_key);
    }

    public function test_supplier_in_use_by_a_medicine_is_deactivated_and_database_restricts_deletion(): void
    {
        $this->actingAsWithPermissions(['suppliers.manage']);
        $supplier = $this->createSupplier('Used Manufacturer', 'SUP-106');
        $medicine = Medicine::create($this->medicineData(['manufacturer_id' => $supplier->id]));

        $this->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHas('info');

        $this->assertSame('inactive', $supplier->fresh()->status);
        $this->assertSame($supplier->id, $medicine->fresh()->manufacturer_id);

        try {
            $supplier->delete();
            $this->fail('The manufacturer foreign key should prevent deletion.');
        } catch (QueryException) {
            $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        }
    }

    public function test_migration_stops_before_schema_changes_when_normalized_supplier_names_duplicate(): void
    {
        $connectionName = 'supplier_name_key_migration_test';
        $previousConnection = DB::getDefaultConnection();
        config([
            "database.connections.{$connectionName}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge($connectionName);
        DB::setDefaultConnection($connectionName);

        try {
            Schema::create('suppliers', function ($table) {
                $table->id();
                $table->string('name');
            });
            Schema::create('medicines', function ($table) {
                $table->id();
                $table->string('brand_name')->nullable();
            });
            DB::table('suppliers')->insert([
                ['name' => 'Acme   Medical'],
                ['name' => ' acme medical '],
            ]);

            $migration = require database_path('migrations/2026_12_10_000001_add_manufacturer_and_supplier_name_key.php');
            try {
                $migration->up();
                $this->fail('The migration should reject duplicate normalized supplier names.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('duplicate normalized supplier IDs', $exception->getMessage());
            }

            $this->assertFalse(Schema::hasColumn('suppliers', 'name_key'));
            $this->assertFalse(Schema::hasColumn('medicines', 'manufacturer_id'));
        } finally {
            DB::setDefaultConnection($previousConnection);
            DB::purge($connectionName);
        }
    }

    private function actingAsWithPermissions(array $permissionNames): User
    {
        $user = User::factory()->create([
            'username' => 'medicine-test-'.uniqid(),
            'is_active' => true,
        ]);
        $role = Role::create([
            'name' => 'test-role-'.uniqid(),
            'display_name' => 'Medicine feature test',
        ]);
        $permissions = Permission::whereIn('name', $permissionNames)->get();
        $this->assertCount(count($permissionNames), $permissions);

        $role->permissions()->sync($permissions->modelKeys());
        $user->roles()->attach($role);

        $this->actingAs($user);

        return $user;
    }

    private function createSupplier(string $name, string $code): Supplier
    {
        return Supplier::create([
            'name' => $name,
            'code' => $code,
            'status' => 'active',
        ]);
    }

    private function medicineData(array $overrides = []): array
    {
        $category = MedicineCategory::firstOrCreate(
            ['code' => 'CAT-TEST'],
            ['name' => 'Test Category', 'status' => 'active']
        );

        return array_merge([
            'code' => 'MED-TEST-01',
            'name' => 'Test Medicine',
            'category_id' => $category->id,
            'unit' => 'tablet',
            'min_stock_level' => 5,
            'status' => 'active',
        ], $overrides);
    }
}
