<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Department Lock: one approved department per employee.
     */
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->nullable()->unique();
                $table->string('name')->unique();
                $table->string('name_km')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedBigInteger('department_id')->nullable()->index();
            });
        }

        if (!Schema::hasColumn('users', 'department_approved_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('department_approved_at')->nullable();
                $table->unsignedBigInteger('department_approved_by')->nullable();
            });
        }

        $now = now();

        foreach (\App\Models\Department::DEFAULTS as [$code, $name]) {
            $existing = DB::table('departments')->where('name', $name)->first();

            if ($existing) {
                DB::table('departments')->where('id', $existing->id)->update([
                    'code' => $existing->code ?: $code,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('departments')->insert([
                'code' => $code,
                'name' => $name,
                'name_km' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'department_approved_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn(['department_approved_at', 'department_approved_by']);
            });
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('department_id');
            });
        }
    }
};
