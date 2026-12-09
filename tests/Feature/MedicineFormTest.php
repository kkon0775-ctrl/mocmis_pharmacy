<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private MedicineCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'medicine-form-admin',
            'is_active' => true,
        ]);
        $this->admin->roles()->attach(Role::where('name', 'admin')->firstOrFail());
        $this->actingAs($this->admin);

        $this->category = MedicineCategory::create([
            'code' => 'CAT-TEST',
            'name' => 'Test medicines',
            'status' => 'active',
        ]);
    }

    public function test_medicine_can_be_created_without_a_barcode_and_with_a_company(): void
    {
        $company = $this->company('Acme Pharma', 'SUP-001');

        $this->post(route('medicines.store'), $this->medicineData([
            'manufacturer_id' => $company->id,
            'brand_name' => 'Acme Brand',
        ]))
            ->assertRedirect();

        $this->assertDatabaseHas('medicines', [
            'name' => 'Test medicine',
            'barcode' => null,
            'manufacturer_id' => $company->id,
            'brand_name' => 'Acme Brand',
        ]);
    }

    public function test_manual_barcode_is_saved_and_duplicates_are_rejected(): void
    {
        $this->post(route('medicines.store'), $this->medicineData([
            'barcode' => '0123456789012',
        ]))->assertRedirect();

        $this->assertDatabaseHas('medicines', [
            'name' => 'Test medicine',
            'barcode' => '0123456789012',
        ]);

        $this->post(route('medicines.store'), $this->medicineData([
            'name' => 'Duplicate medicine',
            'code' => 'MED-0002',
            'barcode' => '0123456789012',
        ]))
            ->assertSessionHasErrors('barcode');

        $this->assertDatabaseCount('medicines', 1);
    }

    public function test_edit_keeps_an_existing_barcode_when_older_clients_omit_the_field(): void
    {
        $medicine = $this->medicine([
            'barcode' => '0123456789012',
        ]);

        $this->put(route('medicines.update', $medicine), $this->medicineData([
            'name' => $medicine->name,
            'code' => $medicine->code,
        ]))
            ->assertRedirect();

        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
            'barcode' => '0123456789012',
        ]);
    }

    public function test_barcode_generation_returns_a_unique_ean13_value(): void
    {
        $first = $this->getJson(route('medicines.barcode.generate'))
            ->assertOk()
            ->json('barcode');
        $second = $this->getJson(route('medicines.barcode.generate'))
            ->assertOk()
            ->json('barcode');

        $this->assertMatchesRegularExpression('/^2\d{12}$/', $first);
        $this->assertNotSame($first, $second);

        $sum = 0;
        foreach (str_split(substr($first, 0, 12)) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }
        $this->assertSame(0, ($sum + (int) substr($first, -1)) % 10);
    }

    public function test_company_can_be_added_and_duplicate_names_are_rejected_case_insensitively(): void
    {
        $this->postJson(route('medicines.companies.store'), ['name' => 'Acme Pharma'])
            ->assertCreated()
            ->assertJsonPath('company.name', 'Acme Pharma');

        $this->assertTrue(Supplier::nameExists('  ACME   PHARMA  '));
        $duplicateResponse = $this->postJson(route('medicines.companies.store'), ['name' => '  ACME   PHARMA  ']);
        $duplicateResponse->assertUnprocessable();
        $this->assertArrayHasKey('name', $duplicateResponse->json('errors'));

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_create_and_edit_forms_include_search_scan_generate_and_responsive_controls(): void
    {
        $company = $this->company('Acme Pharma', 'SUP-001');
        $medicine = $this->medicine([
            'barcode' => '0123456789012',
            'manufacturer_id' => $company->id,
        ]);

        $createResponse = $this->get(route('medicines.create'))
            ->assertOk()
            ->assertSee('manufacturer_search')
            ->assertSee('Add New Company')
            ->assertSee('medicineFormTools')
            ->assertSee('ស្កេន ឬបញ្ចូលលេខ Barcode')
            ->assertSee('USB/Bluetooth scanner')
            ->assertSee('grid-cols-1 sm:grid-cols-2');

        preg_match('/<input\b[^>]*id="new_company_name"[^>]*>/s', $createResponse->getContent(), $companyNameInput);
        $this->assertNotEmpty($companyNameInput, 'The add-company modal input should be rendered.');
        $this->assertStringContainsString(':disabled="!companyModalOpen"', $companyNameInput[0]);
        $this->assertStringContainsString(':required="companyModalOpen"', $companyNameInput[0]);
        $this->assertDoesNotMatchRegularExpression('/(?<![:\w-])required(?:\s|=|>)/', $companyNameInput[0]);

        $this->get(route('medicines.edit', $medicine))
            ->assertOk()
            ->assertSee('value="0123456789012"', false)
            ->assertSee('Acme Pharma')
            ->assertSee('manufacturer_id');
    }

    private function medicineData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test medicine',
            'code' => 'MED-0001',
            'category_id' => $this->category->id,
            'unit' => 'Box',
            'min_stock_level' => 5,
            'status' => 'active',
        ], $overrides);
    }

    private function company(string $name, string $code): Supplier
    {
        return Supplier::create([
            'name' => $name,
            'code' => $code,
            'status' => 'active',
        ]);
    }

    private function medicine(array $overrides = []): Medicine
    {
        return Medicine::create($this->medicineData(array_merge([
            'barcode' => null,
        ], $overrides)));
    }
}
