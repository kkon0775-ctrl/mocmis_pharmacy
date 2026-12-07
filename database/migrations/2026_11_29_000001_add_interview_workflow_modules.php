<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add non-destructive tables, columns, and indexes supporting
     * interview-confirmed workflows (Warehouses, Requests, Transfers,
     * Configurable Verification/Authorization, Audit/Search Indexes).
     */
    public function up(): void
    {
        // 1. Warehouses (Main & Sub-warehouses)
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type')->default('sub'); // main, sub
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Ensure default Main & Sub warehouses exist so existing batches stay linked
        $now = now();
        DB::table('warehouses')->insertOrIgnore([
            [
                'code' => 'WH-MAIN',
                'name' => 'ឃ្លាំងឱសថធំមន្ទីរពេទ្យ (Main Pharmacy Warehouse)',
                'type' => 'main',
                'location' => 'មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ',
                'description' => 'Default central hospital pharmacy storage warehouse',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'WH-SUB-01',
                'name' => 'ឃ្លាំងឱសថរង / ឱសថស្ថានចែកចាយ (Sub-Warehouse)',
                'type' => 'sub',
                'location' => 'អគារឱសថស្ថានមន្ទីរពេទ្យ',
                'description' => 'Secondary dispensary / sub-warehouse',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $mainWarehouseId = DB::table('warehouses')->where('code', 'WH-MAIN')->value('id');

        // 2. Medicine barcode (optional LASA aid)
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('barcode')->nullable()->after('code');
            $table->index('name');
            $table->index('generic_name');
            $table->index('barcode');
        });

        // 3. Warehouse link on medicine_batches & backfill existing rows safely
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('medicine_id')
                ->constrained('warehouses')->nullOnDelete();
            $table->index(['warehouse_id', 'medicine_id', 'expiration_date'], 'batches_wh_med_exp_idx');
        });

        if ($mainWarehouseId) {
            DB::table('medicine_batches')->whereNull('warehouse_id')->update(['warehouse_id' => $mainWarehouseId]);
        }

        // 4. Receiving Verification & Warehouse columns + Date Index
        Schema::table('stock_receivings', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('supplier_id')
                ->constrained('warehouses')->nullOnDelete();
            $table->string('verification_status')->default('verified')->after('status'); // pending, verified, rejected
            $table->foreignId('verified_by')->nullable()->after('received_by')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('verification_notes')->nullable()->after('notes');
            $table->json('pending_items')->nullable()->after('verification_notes');
            $table->foreignId('cancelled_by')->nullable()->after('verified_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->index('receiving_date');
        });

        if ($mainWarehouseId) {
            DB::table('stock_receivings')->whereNull('warehouse_id')->update(['warehouse_id' => $mainWarehouseId]);
        }

        // 5. Issuing Authorization & Warehouse columns + Date Index
        Schema::table('stock_issuings', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('issuing_date')
                ->constrained('warehouses')->nullOnDelete();
            $table->string('approval_status')->default('approved')->after('status'); // pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->after('issued_by')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('approval_notes')->nullable()->after('notes');
            $table->json('pending_items')->nullable()->after('approval_notes');
            $table->foreignId('cancelled_by')->nullable()->after('approved_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            $table->index('issuing_date');
        });

        if ($mainWarehouseId) {
            DB::table('stock_issuings')->whereNull('warehouse_id')->update(['warehouse_id' => $mainWarehouseId]);
        }

        // 6. Stock Adjustments index & timestamp
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->index(['adjustment_date', 'reason'], 'adjustments_date_reason_idx');
        });

        // 7. Extend Stock Movements (type varchar so TRANSFER_IN / TRANSFER_OUT work cleanly + warehouse_id)
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('batch_id')
                ->constrained('warehouses')->nullOnDelete();
            $table->string('type', 50)->change();
        });

        if ($mainWarehouseId) {
            DB::table('stock_movements')->whereNull('warehouse_id')->update(['warehouse_id' => $mainWarehouseId]);
        }

        // 8. Medicine Requests (Quarterly & Additional Shortage Requests)
        Schema::create('medicine_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->string('request_type')->default('quarterly'); // quarterly, additional_shortage
            $table->string('period_label')->nullable(); // e.g., Q4-2026 or custom period
            $table->date('request_date');
            $table->date('needed_by_date')->nullable();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('department_name')->nullable();
            $table->string('priority')->default('normal'); // normal, high, urgent
            $table->string('status')->default('submitted'); // draft, submitted, approved, rejected, fulfilled
            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['request_date', 'status']);
            $table->index('request_type');
        });

        Schema::create('medicine_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_request_id')->constrained('medicine_requests')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('restrict');
            $table->integer('current_stock_snapshot')->default(0);
            $table->integer('avg_usage_snapshot')->default(0);
            $table->integer('requested_quantity');
            $table->integer('approved_quantity')->nullable();
            $table->boolean('is_prioritized')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 9. Stock Transfers (Main <-> Sub Warehouse, Configurable Multi-Approvals)
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_number')->unique();
            $table->date('transfer_date');
            $table->foreignId('source_warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->foreignId('destination_warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->foreignId('requested_by')->constrained('users')->onDelete('restrict');
            $table->unsignedInteger('required_approvals')->default(1);
            $table->string('status')->default('pending'); // pending, partially_approved, completed, rejected, cancelled
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['transfer_date', 'status']);
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('restrict');
            $table->foreignId('source_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->foreignId('destination_batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->integer('requested_quantity');
            $table->integer('transferred_quantity')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_transfer_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
            $table->foreignId('approver_id')->constrained('users')->onDelete('restrict');
            $table->string('decision'); // approved, rejected
            $table->unsignedInteger('step_number')->default(1);
            $table->text('comments')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->unique(['stock_transfer_id', 'approver_id'], 'transfer_approver_unique');
        });

        // 10. Idempotently add new permissions for existing live databases
        $newPermissions = [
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

        $roleIds = DB::table('roles')->pluck('id', 'name');
        foreach ($newPermissions as $p) {
            $existing = DB::table('permissions')->where('name', $p['name'])->first();
            if ($existing) {
                $permId = $existing->id;
            } else {
                $permId = DB::table('permissions')->insertGetId(array_merge($p, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }

            // Grant to admin
            if (isset($roleIds['admin'])) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $roleIds['admin'],
                ]);
            }

            // Manager gets higher operational + approval authority
            if (isset($roleIds['manager'])) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $roleIds['manager'],
                ]);
            }

            // Warehouse staff gets operational requests/transfers (not approvals/audit admin)
            if (isset($roleIds['warehouse']) && in_array($p['name'], ['requests.manage', 'transfers.manage'], true)) {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $roleIds['warehouse'],
                ]);
            }

            // Pharmacy staff can submit requests
            if (isset($roleIds['pharmacy']) && $p['name'] === 'requests.manage') {
                DB::table('permission_role')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $roleIds['pharmacy'],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations cleanly.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_approvals');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('medicine_request_items');
        Schema::dropIfExists('medicine_requests');

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_id');
        });

        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropIndex('adjustments_date_reason_idx');
            $table->dropColumn('approved_at');
        });

        Schema::table('stock_issuings', function (Blueprint $table) {
            $table->dropIndex(['issuing_date']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['approval_status', 'approved_at', 'approval_notes', 'pending_items', 'cancelled_at']);
        });

        Schema::table('stock_receivings', function (Blueprint $table) {
            $table->dropIndex(['receiving_date']);
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['verification_status', 'verified_at', 'verification_notes', 'pending_items', 'cancelled_at']);
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropIndex('batches_wh_med_exp_idx');
            $table->dropConstrainedForeignId('warehouse_id');
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['generic_name']);
            $table->dropIndex(['barcode']);
            $table->dropColumn('barcode');
        });

        Schema::dropIfExists('warehouses');
    }
};
