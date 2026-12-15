<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->string('display_name_km')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->string('display_name_km')->nullable();
            $table->string('group')->default('General');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->foreignId('permission_id')->constrained('permissions')->onDelete('cascade');
            $table->primary(['role_id', 'permission_id']);
        });

        $roles = [
            ['name' => 'admin', 'display_name' => 'System Administrator', 'display_name_km' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ', 'description' => 'Full control over the system and warehouse operations'],
            ['name' => 'pharmacist', 'display_name' => 'Pharmacist (Full Access)', 'display_name_km' => 'ឱសថការី', 'description' => 'Same full access as the system administrator'],
            ['name' => 'manager', 'display_name' => 'Warehouse Head / Pharmacy Manager', 'display_name_km' => 'ប្រធានឃ្លាំងឱសថ / ប្រធានឱសថស្ថាន', 'description' => 'Oversees pharmacy warehouse operations and approvals'],
            ['name' => 'warehouse', 'display_name' => 'Warehouse Staff', 'display_name_km' => 'បុគ្គលិកឃ្លាំង', 'description' => 'Handles receiving, issuing, counting, and requests'],
            ['name' => 'pharmacy', 'display_name' => 'Pharmacy Staff', 'display_name_km' => 'បុគ្គលិកឱសថស្ថាន', 'description' => 'Requests stock, receives distributed medicines, and dispenses'],
            ['name' => 'viewer', 'display_name' => 'Report Viewer', 'display_name_km' => 'អ្នកមើលរបាយការណ៍', 'description' => 'Read-only access to reports and statistics'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->insertOrIgnore($role + [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissions = [
            ['name' => 'medicines.view', 'display_name' => 'View Medicines', 'display_name_km' => 'មើលបញ្ជីឱសថ', 'group' => 'Medicines'],
            ['name' => 'medicines.create', 'display_name' => 'Create Medicine', 'display_name_km' => 'បង្កើតឱសថថ្មី', 'group' => 'Medicines'],
            ['name' => 'medicines.edit', 'display_name' => 'Edit Medicine', 'display_name_km' => 'កែប្រែឱសថ', 'group' => 'Medicines'],
            ['name' => 'medicines.delete', 'display_name' => 'Delete Medicine', 'display_name_km' => 'លុបឱសថ', 'group' => 'Medicines'],
            ['name' => 'categories.manage', 'display_name' => 'Manage Categories', 'display_name_km' => 'គ្រប់គ្រងប្រភេទឱសថ', 'group' => 'Categories'],
            ['name' => 'stock.receive', 'display_name' => 'Receive Stock', 'display_name_km' => 'ទទួលឱសថចូលឃ្លាំង', 'group' => 'Stock Operations'],
            ['name' => 'stock.issue', 'display_name' => 'Issue Stock', 'display_name_km' => 'បញ្ចេញឱសថចេញពីឃ្លាំង', 'group' => 'Stock Operations'],
            ['name' => 'stock.adjust', 'display_name' => 'Adjust Stock', 'display_name_km' => 'កែតម្រូវស្តុក', 'group' => 'Stock Operations'],
            ['name' => 'batches.manage', 'display_name' => 'Manage Batches & Expiry', 'display_name_km' => 'គ្រប់គ្រងលេខ Batch & ថ្ងៃផុតកំណត់', 'group' => 'Batches'],
            ['name' => 'suppliers.manage', 'display_name' => 'Manage Suppliers', 'display_name_km' => 'គ្រប់គ្រងអ្នកផ្គត់ផ្គង់', 'group' => 'Suppliers'],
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

        foreach ($permissions as $permission) {
            DB::table('permissions')->insertOrIgnore($permission + [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $managerPermissions = [
            'medicines.view', 'medicines.create', 'medicines.edit', 'categories.manage',
            'stock.receive', 'stock.issue', 'stock.adjust', 'batches.manage', 'suppliers.manage',
            'reports.view', 'receivings.verify', 'issuings.approve', 'adjustments.approve',
            'requests.manage', 'requests.approve', 'transfers.manage', 'transfers.approve',
            'warehouses.manage', 'audit_logs.view',
        ];
        $rolePermissions = [
            'admin' => array_column($permissions, 'name'),
            'pharmacist' => array_column($permissions, 'name'),
            'manager' => $managerPermissions,
            'warehouse' => [
                'medicines.view', 'stock.receive', 'stock.issue', 'stock.adjust',
                'batches.manage', 'suppliers.manage', 'reports.view',
                'requests.manage', 'transfers.manage',
            ],
            'pharmacy' => ['medicines.view', 'stock.issue', 'reports.view', 'requests.manage'],
            'viewer' => ['medicines.view', 'reports.view'],
        ];

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $permissionIds = DB::table('permissions')->pluck('id', 'name');

        foreach ($rolePermissions as $roleName => $permissionNames) {
            foreach ($permissionNames as $permissionName) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleIds[$roleName],
                    'permission_id' => $permissionIds[$permissionName],
                ]);
            }
        }

        if (Schema::hasColumn('users', 'role')) {
            $legacyRoleMap = [
                'admin' => 'admin',
                'manager' => 'manager',
                'warehouse' => 'warehouse',
                'pharmacist' => 'pharmacist',
                'pharmacy' => 'pharmacy',
            ];

            foreach (DB::table('users')->select('id', 'role')->get() as $user) {
                $legacyRole = strtolower(trim((string) $user->role));
                $roleName = $legacyRoleMap[$legacyRole] ?? 'viewer';

                DB::table('role_user')->insertOrIgnore([
                    'user_id' => $user->id,
                    'role_id' => $roleIds[$roleName],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
