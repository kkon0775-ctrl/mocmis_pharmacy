<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use App\Models\Department;
use App\Models\Permission;
use App\Models\MedicineCategory;
use App\Models\Medicine;
use App\Models\Supplier;
use App\Models\MedicineBatch;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\Setting;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \LogicException('DatabaseSeeder contains demo accounts and sample data and cannot run in production.');
        }

        // 1. Roles
        $rolesData = [
            [
                'name' => 'admin',
                'display_name' => 'System Administrator',
                'display_name_km' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ',
                'description' => 'Full control over system, settings, users, and warehouse operations'
            ],
            [
                'name' => 'pharmacist',
                'display_name' => 'Pharmacist (Full Access)',
                'display_name_km' => 'ឱសថការី',
                'description' => 'Same full access as the administrator: all departments, modules, reports, and user management'
            ],
            [
                'name' => 'manager',
                'display_name' => 'Warehouse Head / Pharmacy Manager',
                'display_name_km' => 'ប្រធានឃ្លាំងឱសថ / ប្រធានឱសថស្ថាន',
                'description' => 'Warehouse head responsible for requests, additional requests, damaged/stagnant management, final approvals, and oversight'
            ],
            [
                'name' => 'warehouse',
                'display_name' => 'Warehouse Staff',
                'display_name_km' => 'បុគ្គលិកឃ្លាំង',
                'description' => 'Data entry and operational staff (receiving, issuing, counting, and requests preparation; final approvals belong to Warehouse Head)'
            ],
            [
                'name' => 'pharmacy',
                'display_name' => 'Pharmacy Staff',
                'display_name_km' => 'បុគ្គលិកឱសថស្ថាន',
                'description' => 'Requests stock, receives distributed medicines, and dispenses'
            ],
            [
                'name' => 'viewer',
                'display_name' => 'Report Viewer',
                'display_name_km' => 'អ្នកមើលរបាយការណ៍',
                'description' => 'Read-only access to view and export warehouse reports and statistics'
            ],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['name']] = Role::firstOrCreate(['name' => $r['name']], $r);
        }

        // 2. Permissions
        $permissionsData = [
            // Medicines & Categories
            ['name' => 'medicines.view', 'display_name' => 'View Medicines', 'display_name_km' => 'មើលបញ្ជីឱសថ', 'group' => 'Medicines'],
            ['name' => 'medicines.create', 'display_name' => 'Create Medicine', 'display_name_km' => 'បង្កើតឱសថថ្មី', 'group' => 'Medicines'],
            ['name' => 'medicines.edit', 'display_name' => 'Edit Medicine', 'display_name_km' => 'កែប្រែឱសថ', 'group' => 'Medicines'],
            ['name' => 'medicines.delete', 'display_name' => 'Delete Medicine', 'display_name_km' => 'លុបឱសថ', 'group' => 'Medicines'],
            ['name' => 'categories.manage', 'display_name' => 'Manage Categories', 'display_name_km' => 'គ្រប់គ្រងប្រភេទឱសថ', 'group' => 'Categories'],
            
            // Stock Operations
            ['name' => 'stock.receive', 'display_name' => 'Receive Stock', 'display_name_km' => 'ទទួលឱសថចូលឃ្លាំង', 'group' => 'Stock Operations'],
            ['name' => 'stock.issue', 'display_name' => 'Issue Stock', 'display_name_km' => 'បញ្ចេញឱសថចេញពីឃ្លាំង', 'group' => 'Stock Operations'],
            ['name' => 'stock.adjust', 'display_name' => 'Adjust Stock', 'display_name_km' => 'កែតម្រូវស្តុក', 'group' => 'Stock Operations'],
            ['name' => 'batches.manage', 'display_name' => 'Manage Batches & Expiry', 'display_name_km' => 'គ្រប់គ្រងលេខ Batch & ថ្ងៃផុតកំណត់', 'group' => 'Batches'],
            ['name' => 'suppliers.manage', 'display_name' => 'Manage Suppliers', 'display_name_km' => 'គ្រប់គ្រងអ្នកផ្គត់ផ្គង់', 'group' => 'Suppliers'],
            
            // System Administration
            ['name' => 'users.manage', 'display_name' => 'Manage Users', 'display_name_km' => 'គ្រប់គ្រងអ្នកប្រើប្រាស់', 'group' => 'User Management'],
            ['name' => 'roles.manage', 'display_name' => 'Manage Roles & Permissions', 'display_name_km' => 'គ្រប់គ្រងតួនាទី និងសិទ្ធិ', 'group' => 'User Management'],
            ['name' => 'reports.view', 'display_name' => 'View & Export Reports', 'display_name_km' => 'មើល និងទាញយករបាយការណ៍', 'group' => 'Reports'],
            ['name' => 'settings.manage', 'display_name' => 'Manage System Settings', 'display_name_km' => 'ការកំណត់ប្រព័ន្ធ', 'group' => 'Settings'],
            ['name' => 'receivings.verify', 'display_name' => 'Verify Received Stock', 'display_name_km' => 'ផ្ទៀងផ្ទាត់ការទទួលថ្នាំចូល', 'group' => 'Stock Operations'],
            ['name' => 'issuings.approve', 'display_name' => 'Approve Stock Issuing', 'display_name_km' => 'អនុម័តការបញ្ចេញថ្នាំ', 'group' => 'Stock Operations'],
            ['name' => 'adjustments.approve', 'display_name' => 'Approve Stock Adjustments', 'display_name_km' => 'អនុម័តការកែតម្រូវស្តុក', 'group' => 'Stock Operations'],
            ['name' => 'requests.manage', 'display_name' => 'Manage Medicine Requests', 'display_name_km' => 'រៀបចំសំណើសុំថ្នាំ', 'group' => 'Requests & Transfers'],
            ['name' => 'requests.approve', 'display_name' => 'Approve Medicine Requests', 'display_name_km' => 'អនុម័តសំណើសុំថ្នាំ', 'group' => 'Requests & Transfers'],
            ['name' => 'transfers.manage', 'display_name' => 'Manage Warehouse Transfers', 'display_name_km' => 'ផ្ទេរថ្នាំរវាងឃ្លាំង', 'group' => 'Requests & Transfers'],
            ['name' => 'transfers.approve', 'display_name' => 'Approve Warehouse Transfers', 'display_name_km' => 'អនុម័តការផ្ទេរថ្នាំ', 'group' => 'Requests & Transfers'],
            ['name' => 'warehouses.manage', 'display_name' => 'Manage Warehouses', 'display_name_km' => 'គ្រប់គ្រងឃ្លាំងឱសថ', 'group' => 'Warehouses'],
            ['name' => 'audit_logs.view', 'display_name' => 'View System Audit Logs', 'display_name_km' => 'មើលកំណត់ត្រាសវនកម្មប្រព័ន្ធ', 'group' => 'Administration'],
        ];

        $allPermissionIds = [];
        foreach ($permissionsData as $p) {
            $perm = Permission::firstOrCreate(['name' => $p['name']], $p);
            $allPermissionIds[] = $perm->id;
        }

        // Admin has all permissions
        $roles['admin']->permissions()->sync($allPermissionIds);

        // Pharmacist is the same full-access role as admin
        $roles['pharmacist']->permissions()->sync($allPermissionIds);

        // Manager permissions
        $managerPerms = Permission::whereIn('name', [
            'medicines.view', 'medicines.create', 'medicines.edit',
            'categories.manage', 'stock.receive', 'stock.issue', 'stock.adjust',
            'batches.manage', 'suppliers.manage', 'reports.view',
            'receivings.verify', 'issuings.approve', 'adjustments.approve',
            'requests.manage', 'requests.approve', 'transfers.manage', 'transfers.approve',
            'warehouses.manage', 'audit_logs.view',
        ])->pluck('id');
        $roles['manager']->permissions()->sync($managerPerms);

        // Warehouse staff permissions
        $warehousePerms = Permission::whereIn('name', [
            'medicines.view', 'stock.receive', 'stock.issue', 'stock.adjust',
            'batches.manage', 'suppliers.manage', 'reports.view',
            'requests.manage', 'transfers.manage',
        ])->pluck('id');
        $roles['warehouse']->permissions()->sync($warehousePerms);

        // Pharmacy staff permissions
        $pharmacyPerms = Permission::whereIn('name', [
            'medicines.view', 'stock.issue', 'reports.view', 'requests.manage'
        ])->pluck('id');
        $roles['pharmacy']->permissions()->sync($pharmacyPerms);

        // Viewer permissions
        $viewerPerms = Permission::whereIn('name', [
            'medicines.view', 'reports.view'
        ])->pluck('id');
        $roles['viewer']->permissions()->sync($viewerPerms);

        // 3. System Users
        $adminUser = User::create([
            'name' => 'Administrator OMCMIS',
            'username' => 'admin',
            'email' => 'admin@omcmis.gov.kh',
            'phone_number' => '012345678',
            'password' => Hash::make('Password@123'),
            'is_active' => true,
        ]);
        $adminUser->roles()->attach($roles['admin']->id);

        $pharmacistUser = User::create([
            'name' => 'Pharmacist OMCMIS',
            'username' => 'pharmacist',
            'email' => 'pharmacist@omcmis.gov.kh',
            'phone_number' => '012345679',
            'password' => Hash::make('Password@123'),
            'is_active' => true,
        ]);
        $pharmacistUser->roles()->attach($roles['pharmacist']->id);

        $managerUser = User::create([
            'name' => 'Pharmacy Manager',
            'username' => 'manager',
            'email' => 'manager@omcmis.gov.kh',
            'phone_number' => '098765432',
            'password' => Hash::make('Password@123'),
            'is_active' => true,
        ]);
        $managerUser->roles()->attach($roles['manager']->id);

        // A staff member needs an approved department to open its modules.
        $managerDepartment = Department::where('code', 'DEP-WAREHOUSE')->first();
        if ($managerDepartment) {
            $managerUser->update([
                'department_id' => $managerDepartment->id,
                'department_approved_at' => now(),
                'department_approved_by' => $adminUser->id,
            ]);
        }

        $warehouseUser = User::create([
            'name' => 'Warehouse Staff',
            'username' => 'warehouse',
            'email' => 'warehouse@omcmis.gov.kh',
            'phone_number' => '087654321',
            'password' => Hash::make('Password@123'),
            'is_active' => true,
        ]);
        $warehouseUser->roles()->attach($roles['warehouse']->id);

        $warehouseDepartment = Department::where('code', 'DEP-RECEIVE')->first();
        if ($warehouseDepartment) {
            $warehouseUser->update([
                'department_id' => $warehouseDepartment->id,
                'department_approved_at' => now(),
                'department_approved_by' => $adminUser->id,
            ]);
        }

        // 4. System Settings
        $settings = [
            'hospital_name_km' => 'មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ',
            'hospital_name_en' => 'Oddar Meanchey Provincial Referral Hospital',
            'system_title_km' => 'ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន',
            'system_title_en' => 'Hospital Pharmacy Warehouse Management System',
            'system_abbr' => 'OMCMIS',
            'hospital_address' => 'ភូមិសំរោង សង្កាត់សំរោង ក្រុងសំរោង ខេត្តឧត្តរមានជ័យ',
            'hospital_phone' => '065 941 114 / 012 345 678',
            'hospital_email' => 'info@omcmis.gov.kh',
            'low_stock_threshold' => '20',
            'near_expiry_days' => '90',
            'currency' => 'KHR / USD',
        ];
        foreach ($settings as $key => $val) {
            Setting::set($key, $val);
        }

        // 5. Medicine Categories
        $categoriesData = [
            ['code' => 'CAT-ANTI', 'name' => 'ថ្នាំផ្សះ / អង់ទីប៊ីយ៉ូទិក (Antibiotics)', 'description' => 'Medicines that destroy or slow down the growth of bacteria.'],
            ['code' => 'CAT-ANAL', 'name' => 'ថ្នាំបំបាត់ការឈឺចាប់ និងបញ្ចុះកម្តៅ (Analgesics & Antipyretics)', 'description' => 'Painkillers and fever-reducing medicines.'],
            ['code' => 'CAT-CARD', 'name' => 'ថ្នាំបេះដូង និងសរសៃឈាម (Cardiovascular)', 'description' => 'Medications for heart and blood pressure conditions.'],
            ['code' => 'CAT-GAST', 'name' => 'ថ្នាំក្រពះ និងពោះវៀន (Gastrointestinal)', 'description' => 'Treatment for ulcers, reflux, and digestion issues.'],
            ['code' => 'CAT-RESP', 'name' => 'ថ្នាំផ្លូវដង្ហើម (Respiratory)', 'description' => 'Medicines for asthma, cough, and allergies.'],
            ['code' => 'CAT-VITA', 'name' => 'វីតាមីន និងសារធាតុរ៉ែ (Vitamins & Minerals)', 'description' => 'Dietary supplements and essential electrolytes.'],
            ['code' => 'CAT-DIAB', 'name' => 'ថ្នាំជំងឺទឹកនោមផ្អែម (Antidiabetic)', 'description' => 'Insulin and oral glucose-lowering drugs.'],
            ['code' => 'CAT-ANES', 'name' => 'ថ្នាំសន្លប់ និងវះកាត់ (Anesthetics & Surgery)', 'description' => 'Anesthetic agents and intraoperative medications.'],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['code']] = MedicineCategory::create($c);
        }

        // 6. Suppliers
        $suppliersData = [
            [
                'code' => 'SUP-CMS',
                'name' => 'Central Medical Store (CMS Cambodia / ឃ្លាំងឱសថកណ្តាល)',
                'contact_person' => 'លោក ប្រធានផ្គត់ផ្គង់ CMS',
                'phone' => '023 880 123',
                'email' => 'cms@moh.gov.kh',
                'address' => 'រាជធានីភ្នំពេញ (ក្រសួងសុខាភិបាល)',
                'description' => 'Main government distribution warehouse for public hospitals in Cambodia'
            ],
            [
                'code' => 'SUP-PPM',
                'name' => 'Pharma Product Manufacturing (PPM Cambodia)',
                'contact_person' => 'អ្នកស្រី តំណាងចែកចាយ PPM',
                'phone' => '023 430 256',
                'email' => 'sales@ppmcambodia.com',
                'address' => 'រាជធានីភ្នំពេញ',
                'description' => 'Local pharmaceutical manufacturing laboratory'
            ],
            [
                'code' => 'SUP-ZUE',
                'name' => 'Zuellig Pharma Cambodia',
                'contact_person' => 'លោក ហេង សុខា',
                'phone' => '023 998 776',
                'email' => 'contact@zuelligpharma.com',
                'address' => 'រាជធានីភ្នំពេញ',
                'description' => 'International healthcare distributor'
            ],
            [
                'code' => 'SUP-DKSH',
                'name' => 'DKSH Cambodia Healthcare',
                'contact_person' => 'កញ្ញា ម៉េង ចាន់ធី',
                'phone' => '023 212 900',
                'email' => 'healthcare@dksh.com',
                'address' => 'រាជធានីភ្នំពេញ',
                'description' => 'Medical and pharmaceutical distribution partner'
            ],
        ];

        $suppliers = [];
        foreach ($suppliersData as $s) {
            $suppliers[$s['code']] = Supplier::create($s);
        }

        // 7. Medicines
        $medicinesData = [
            [
                'code' => 'MED-0001',
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin Trihydrate',
                'brand_name' => 'Amoxil',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Capsule',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'Broad-spectrum penicillin antibiotic'
            ],
            [
                'code' => 'MED-0002',
                'name' => 'Paracetamol 500mg',
                'generic_name' => 'Acetaminophen',
                'brand_name' => 'Kinal / Tylenol',
                'category_code' => 'CAT-ANAL',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 50,
                'description' => 'Fever reducer and pain reliever'
            ],
            [
                'code' => 'MED-0003',
                'name' => 'Ciprofloxacin 500mg',
                'generic_name' => 'Ciprofloxacin HCl',
                'brand_name' => 'Cipro',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'Fluoroquinolone antibiotic'
            ],
            [
                'code' => 'MED-0004',
                'name' => 'Omeprazole 20mg',
                'generic_name' => 'Omeprazole',
                'brand_name' => 'Losec',
                'category_code' => 'CAT-GAST',
                'dosage_form' => 'Capsule',
                'strength' => '20mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 25,
                'description' => 'Proton-pump inhibitor for gastric acid'
            ],
            [
                'code' => 'MED-0005',
                'name' => 'Metformin 500mg',
                'generic_name' => 'Metformin Hydrochloride',
                'brand_name' => 'Glucophage',
                'category_code' => 'CAT-DIAB',
                'dosage_form' => 'Tablet',
                'strength' => '500mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 30,
                'description' => 'First-line medication for type 2 diabetes'
            ],
            [
                'code' => 'MED-0006',
                'name' => 'Ceftriaxone 1g Injection',
                'generic_name' => 'Ceftriaxone Sodium',
                'brand_name' => 'Rocephin',
                'category_code' => 'CAT-ANTI',
                'dosage_form' => 'Vial',
                'strength' => '1g',
                'unit' => 'អំពូល (Vial)',
                'min_stock_level' => 50,
                'description' => 'Third-generation cephalosporin antibiotic'
            ],
            [
                'code' => 'MED-0007',
                'name' => 'Normal Saline 0.9% 500ml',
                'generic_name' => 'Sodium Chloride 0.9%',
                'brand_name' => 'Saline Solution',
                'category_code' => 'CAT-VITA',
                'dosage_form' => 'Bottle',
                'strength' => '0.9%',
                'unit' => 'ដបសេរ៉ូម (Bottle)',
                'min_stock_level' => 100,
                'description' => 'Sterile intravenous fluid solution'
            ],
            [
                'code' => 'MED-0008',
                'name' => 'Amlodipine 5mg',
                'generic_name' => 'Amlodipine Besylate',
                'brand_name' => 'Norvasc',
                'category_code' => 'CAT-CARD',
                'dosage_form' => 'Tablet',
                'strength' => '5mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 25,
                'description' => 'Calcium channel blocker for hypertension'
            ],
            [
                'code' => 'MED-0009',
                'name' => 'Salbutamol Inhaler 100mcg',
                'generic_name' => 'Albuterol / Salbutamol',
                'brand_name' => 'Ventolin',
                'category_code' => 'CAT-RESP',
                'dosage_form' => 'Inhaler',
                'strength' => '100mcg / dose',
                'unit' => 'ដបបាញ់ (Canister)',
                'min_stock_level' => 15,
                'description' => 'Bronchodilator for asthma and bronchospasm'
            ],
            [
                'code' => 'MED-0010',
                'name' => 'Diclofenac Sodium 50mg',
                'generic_name' => 'Diclofenac Sodium',
                'brand_name' => 'Voltaren',
                'category_code' => 'CAT-ANAL',
                'dosage_form' => 'Tablet',
                'strength' => '50mg',
                'unit' => 'ប្រអប់ (Box of 100)',
                'min_stock_level' => 20,
                'description' => 'Nonsteroidal anti-inflammatory drug (NSAID)'
            ]
        ];

        $medicines = [];
        foreach ($medicinesData as $m) {
            $cat = $categories[$m['category_code']];
            unset($m['category_code']);
            $m['category_id'] = $cat->id;
            $medicines[$m['code']] = Medicine::create($m);
        }

        // 8. Medicine Batches (Some good, some near-expiry, some expired for realistic testing)
        $today = Carbon::today();
        $batchesData = [
            // Amoxicillin: Batch 1 (Good), Batch 2 (Near expiry: 20 days)
            [
                'med' => 'MED-0001',
                'batch_number' => 'AMX-2025-01',
                'supplier' => 'SUP-CMS',
                'mfg' => $today->copy()->subMonths(12),
                'exp' => $today->copy()->addMonths(14),
                'qty' => 150,
                'rem' => 120,
                'cost' => 12.50,
                'status' => 'active',
            ],
            [
                'med' => 'MED-0001',
                'batch_number' => 'AMX-2024-09',
                'supplier' => 'SUP-PPM',
                'mfg' => $today->copy()->subMonths(23),
                'exp' => $today->copy()->addDays(20), // Near expiry: 20 days!
                'qty' => 50,
                'rem' => 25,
                'cost' => 11.00,
                'status' => 'active',
            ],

            // Paracetamol: Batch 1 (Good), Batch 2 (Near expiry: 65 days)
            [
                'med' => 'MED-0002',
                'batch_number' => 'PAR-2025-B1',
                'supplier' => 'SUP-CMS',
                'mfg' => $today->copy()->subMonths(6),
                'exp' => $today->copy()->addMonths(18),
                'qty' => 200,
                'rem' => 180,
                'cost' => 5.50,
                'status' => 'active',
            ],
            [
                'med' => 'MED-0002',
                'batch_number' => 'PAR-2024-B8',
                'supplier' => 'SUP-PPM',
                'mfg' => $today->copy()->subMonths(22),
                'exp' => $today->copy()->addDays(65), // Near expiry: 65 days
                'qty' => 80,
                'rem' => 40,
                'cost' => 5.00,
                'status' => 'active',
            ],

            // Ciprofloxacin: Batch (Low remaining stock)
            [
                'med' => 'MED-0003',
                'batch_number' => 'CIP-2025-X1',
                'supplier' => 'SUP-ZUE',
                'mfg' => $today->copy()->subMonths(8),
                'exp' => $today->copy()->addMonths(16),
                'qty' => 50,
                'rem' => 8, // Low stock: <= 20
                'cost' => 18.00,
                'status' => 'active',
            ],

            // Omeprazole: Good batch
            [
                'med' => 'MED-0004',
                'batch_number' => 'OMP-2025-A2',
                'supplier' => 'SUP-DKSH',
                'mfg' => $today->copy()->subMonths(4),
                'exp' => $today->copy()->addMonths(20),
                'qty' => 100,
                'rem' => 85,
                'cost' => 9.20,
                'status' => 'active',
            ],

            // Metformin: Batch
            [
                'med' => 'MED-0005',
                'batch_number' => 'MET-2025-M3',
                'supplier' => 'SUP-CMS',
                'mfg' => $today->copy()->subMonths(7),
                'exp' => $today->copy()->addMonths(17),
                'qty' => 90,
                'rem' => 70,
                'cost' => 7.80,
                'status' => 'active',
            ],

            // Ceftriaxone: Batch 1 (Good), Batch 2 (Expired 10 days ago!)
            [
                'med' => 'MED-0006',
                'batch_number' => 'CEF-2025-05',
                'supplier' => 'SUP-CMS',
                'mfg' => $today->copy()->subMonths(5),
                'exp' => $today->copy()->addMonths(19),
                'qty' => 200,
                'rem' => 160,
                'cost' => 2.50,
                'status' => 'active',
            ],
            [
                'med' => 'MED-0006',
                'batch_number' => 'CEF-2024-EXP',
                'supplier' => 'SUP-PPM',
                'mfg' => $today->copy()->subMonths(24),
                'exp' => $today->copy()->subDays(10), // Expired!
                'qty' => 40,
                'rem' => 15,
                'cost' => 2.20,
                'status' => 'expired',
            ],

            // Normal Saline: Large Stock
            [
                'med' => 'MED-0007',
                'batch_number' => 'SAL-2025-S1',
                'supplier' => 'SUP-CMS',
                'mfg' => $today->copy()->subMonths(3),
                'exp' => $today->copy()->addMonths(24),
                'qty' => 500,
                'rem' => 450,
                'cost' => 0.85,
                'status' => 'active',
            ],

            // Amlodipine: Out of Stock (0 remaining)
            [
                'med' => 'MED-0008',
                'batch_number' => 'AML-2024-01',
                'supplier' => 'SUP-ZUE',
                'mfg' => $today->copy()->subMonths(20),
                'exp' => $today->copy()->addMonths(4),
                'qty' => 100,
                'rem' => 0, // Depleted!
                'cost' => 8.00,
                'status' => 'depleted',
            ],

            // Salbutamol Inhaler: Near Expiry (45 days)
            [
                'med' => 'MED-0009',
                'batch_number' => 'SAL-2024-INH',
                'supplier' => 'SUP-DKSH',
                'mfg' => $today->copy()->subMonths(18),
                'exp' => $today->copy()->addDays(45), // Near expiry: 45 days
                'qty' => 30,
                'rem' => 12, // Low stock: <= 15
                'cost' => 6.50,
                'status' => 'active',
            ],

            // Diclofenac: Good batch
            [
                'med' => 'MED-0010',
                'batch_number' => 'DIC-2025-D1',
                'supplier' => 'SUP-PPM',
                'mfg' => $today->copy()->subMonths(6),
                'exp' => $today->copy()->addMonths(18),
                'qty' => 80,
                'rem' => 65,
                'cost' => 4.50,
                'status' => 'active',
            ],
        ];

        $batches = [];
        foreach ($batchesData as $b) {
            $med = $medicines[$b['med']];
            $sup = $suppliers[$b['supplier']];
            $batch = MedicineBatch::create([
                'medicine_id' => $med->id,
                'supplier_id' => $sup->id,
                'batch_number' => $b['batch_number'],
                'manufacturing_date' => $b['mfg'],
                'expiration_date' => $b['exp'],
                'received_quantity' => $b['qty'],
                'remaining_quantity' => $b['rem'],
                'unit_cost' => $b['cost'],
                'status' => $b['status'],
            ]);
            $batches[$b['batch_number']] = $batch;

            // Initial Receiving Movement record
            StockMovement::create([
                'medicine_id' => $med->id,
                'batch_id' => $batch->id,
                'type' => 'RECEIVING',
                'reference_type' => 'StockReceiving',
                'reference_id' => 1,
                'reference_number' => 'REC-INIT-001',
                'quantity' => $b['qty'],
                'previous_stock' => 0,
                'current_stock' => $b['qty'],
                'user_id' => $adminUser->id,
                'movement_date' => $b['mfg']->addDays(5),
                'notes' => 'ស្តុកដំបូងផ្ទេរចូលឃ្លាំងមន្ទីរពេទ្យ',
            ]);
        }

        // 9. Stock Receiving Sample
        $rec1 = StockReceiving::create([
            'receiving_number' => 'REC-' . date('Ymd') . '-0001',
            'supplier_id' => $suppliers['SUP-CMS']->id,
            'receiving_date' => $today,
            'invoice_bill_number' => 'CMS-INV-2026-998',
            'total_amount' => 1875.00,
            'received_by' => $adminUser->id,
            'notes' => 'ទទួលឱសថប្រចាំខែពីឃ្លាំងឱសថកណ្តាលក្រសួងសុខាភិបាល',
            'status' => 'completed',
        ]);

        StockReceivingItem::create([
            'stock_receiving_id' => $rec1->id,
            'medicine_id' => $medicines['MED-0001']->id,
            'batch_id' => $batches['AMX-2025-01']->id,
            'batch_number' => 'AMX-2025-01',
            'manufacturing_date' => $today->copy()->subMonths(12),
            'expiration_date' => $today->copy()->addMonths(14),
            'quantity' => 150,
            'unit_price' => 12.50,
            'total_price' => 1875.00,
            'notes' => 'ត្រួតពិនិត្យគុណភាពរួចរាល់',
        ]);

        // 10. Stock Issuing Sample (FEFO demonstration)
        $iss1 = StockIssuing::create([
            'issuing_number' => 'ISS-' . date('Ymd') . '-0001',
            'issuing_date' => $today,
            'receiving_department' => 'ផ្នែកជំងឺក្រៅ (OPD Consultation)',
            'purpose' => 'ផ្គត់ផ្គង់សម្រាប់ចែកជូនអ្នកជំងឺក្រៅប្រចាំថ្ងៃ',
            'issued_by' => $warehouseUser->id,
            'notes' => 'បញ្ចេញតាមគោលការណ៍ FEFO',
            'status' => 'completed',
        ]);

        StockIssuingItem::create([
            'stock_issuing_id' => $iss1->id,
            'medicine_id' => $medicines['MED-0001']->id,
            'batch_id' => $batches['AMX-2024-09']->id, // Near expiry batch issued first!
            'quantity' => 25,
            'unit_price' => 11.00,
            'notes' => 'បញ្ចេញកញ្ចប់ជិតផុតកំណត់មុន (FEFO)',
        ]);

        StockMovement::create([
            'medicine_id' => $medicines['MED-0001']->id,
            'batch_id' => $batches['AMX-2024-09']->id,
            'type' => 'ISSUING',
            'reference_type' => 'StockIssuing',
            'reference_id' => $iss1->id,
            'reference_number' => $iss1->issuing_number,
            'quantity' => -25,
            'previous_stock' => 50,
            'current_stock' => 25,
            'user_id' => $warehouseUser->id,
            'movement_date' => $today,
            'notes' => 'បញ្ចេញទៅផ្នែកជំងឺក្រៅ (OPD)',
        ]);

        // 11. Stock Adjustment Sample
        $adj1 = StockAdjustment::create([
            'adjustment_number' => 'ADJ-' . date('Ymd') . '-0001',
            'adjustment_date' => $today,
            'adjusted_by' => $warehouseUser->id,
            'authorized_by' => $managerUser->id,
            'reason' => 'physical_count',
            'notes' => 'ការផ្ទៀងផ្ទាត់ស្តុកជាក់ស្តែងប្រចាំខែ',
            'status' => 'approved',
        ]);

        StockAdjustmentItem::create([
            'stock_adjustment_id' => $adj1->id,
            'medicine_id' => $medicines['MED-0002']->id,
            'batch_id' => $batches['PAR-2025-B1']->id,
            'system_quantity' => 185,
            'physical_quantity' => 180,
            'difference_quantity' => -5,
            'type' => 'decrease',
            'notes' => 'ខូចកញ្ចប់វេចខ្ចប់ពេលផ្លាស់ទី',
        ]);

        StockMovement::create([
            'medicine_id' => $medicines['MED-0002']->id,
            'batch_id' => $batches['PAR-2025-B1']->id,
            'type' => 'ADJUSTMENT_OUT',
            'reference_type' => 'StockAdjustment',
            'reference_id' => $adj1->id,
            'reference_number' => $adj1->adjustment_number,
            'quantity' => -5,
            'previous_stock' => 185,
            'current_stock' => 180,
            'user_id' => $warehouseUser->id,
            'movement_date' => $today,
            'notes' => 'កែតម្រូវតាមការរាប់ជាក់ស្តែង (ខូចប្រអប់ ៥)',
        ]);

        $this->call(RealMedicinesSeeder::class);
    }
}
