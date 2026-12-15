<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account approval: keep pending, active and suspended accounts apart.
     *
     * - Pending:   is_active = false, approved_at = null, suspended_at = null
     * - Active:    is_active = true
     * - Suspended: is_active = false, approved_at or suspended_at is set
     */
    public function up(): void
    {
        $columns = ['approved_at', 'approved_by', 'suspended_at', 'approval_seen_at'];

        foreach ($columns as $column) {
            if (!Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column): void {
                    if ($column === 'approved_by') {
                        $table->unsignedBigInteger($column)->nullable();
                    } else {
                        $table->timestamp($column)->nullable();
                    }
                });
            }
        }

        $now = now();

        // Existing active accounts were already approved by an administrator.
        DB::table('users')
            ->where('is_active', true)
            ->whereNull('approved_at')
            ->update([
                'approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                'approval_seen_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            ]);

        // Inactive accounts that signed in before were suspended by an administrator.
        // Inactive accounts that never signed in stay as pending approval.
        if (Schema::hasTable('audit_logs')) {
            $previouslyActive = DB::table('audit_logs')
                ->where('action', 'LOGIN')
                ->whereNotNull('user_id')
                ->distinct()
                ->pluck('user_id');

            if ($previouslyActive->isNotEmpty()) {
                DB::table('users')
                    ->where('is_active', false)
                    ->whereIn('id', $previouslyActive)
                    ->whereNull('approved_at')
                    ->update([
                        'approved_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                        'approval_seen_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
                        'suspended_at' => $now,
                    ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['approval_seen_at', 'suspended_at', 'approved_by', 'approved_at'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
