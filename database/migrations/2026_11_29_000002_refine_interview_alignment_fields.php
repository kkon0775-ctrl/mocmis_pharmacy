<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive, backward-compatible refinement fields aligned with Master Interview Findings:
     * 1. Idempotent non-destructive seeding of General Pharmacy & OI Distribution Areas (if absent)
     * 2. Medicine appearance/color LASA notes
     * 3. PHD Director permission record-keeping on Medicine Requests
     * 4. Optional need-based / stagnant Transfer Reason on Stock Transfers
     */
    public function up(): void
    {
        $now = now();

        if (!DB::table('warehouses')->where('code', 'WH-GEN-01')->exists()
            && !DB::table('warehouses')->where('type', 'general_pharmacy')->exists()) {
            DB::table('warehouses')->insertOrIgnore([
                'code'        => 'WH-GEN-01',
                'name'        => 'ឱសថស្ថានចែកចាយទូទៅ (General Pharmacy / Distribution Area)',
                'type'        => 'general_pharmacy',
                'location'    => 'អគារចែកចាយឱសថទូទៅ',
                'description' => 'General medicine pharmacy distribution area (Interview Q10)',
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        if (!DB::table('warehouses')->where('code', 'WH-OI-01')->exists()
            && !DB::table('warehouses')->where('type', 'oi_pharmacy')->exists()) {
            DB::table('warehouses')->insertOrIgnore([
                'code'        => 'WH-OI-01',
                'name'        => 'ឱសថស្ថានចែកចាយ OI (Pharmacy Distribution Area OI)',
                'type'        => 'oi_pharmacy',
                'location'    => 'ផ្នែកឱសថស្ថាន OI',
                'description' => 'OI medicine distribution area (Exact operational workflow [NEEDS VERIFICATION])',
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'appearance_notes')) {
                $table->string('appearance_notes', 255)->nullable()->after('strength');
            }
        });

        Schema::table('medicine_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_requests', 'phd_permission_status')) {
                $table->string('phd_permission_status', 40)->default('not_recorded')->after('approved_at');
            }
            if (!Schema::hasColumn('medicine_requests', 'phd_permission_date')) {
                $table->date('phd_permission_date')->nullable()->after('phd_permission_status');
            }
            if (!Schema::hasColumn('medicine_requests', 'phd_permission_reference')) {
                $table->string('phd_permission_reference', 255)->nullable()->after('phd_permission_date');
            }
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_transfers', 'transfer_reason')) {
                $table->string('transfer_reason', 60)->nullable()->after('required_approvals');
            }
        });
    }

    /**
     * Reverse only the added nullable columns safely (preserve existing warehouse records).
     */
    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('stock_transfers', 'transfer_reason')) {
                $table->dropColumn('transfer_reason');
            }
        });

        Schema::table('medicine_requests', function (Blueprint $table) {
            $cols = array_filter(
                ['phd_permission_status', 'phd_permission_date', 'phd_permission_reference'],
                fn ($c) => Schema::hasColumn('medicine_requests', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('medicines', function (Blueprint $table) {
            if (Schema::hasColumn('medicines', 'appearance_notes')) {
                $table->dropColumn('appearance_notes');
            }
        });
    }
};
