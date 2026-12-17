<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Staff employment fields: Employee ID (OMH-000001) and Job Position.
     *
     * Both columns are nullable so existing rows keep their data. The
     * application requires them on new registrations. The unique index on
     * employee_id allows many NULL values (old rows) and rejects duplicates.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'employee_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('employee_id', 20)->nullable()->unique()->after('id');
            });
        }

        if (!Schema::hasColumn('users', 'job_title')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('job_title', 100)->nullable()->after('department_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'employee_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique(['employee_id']);
                $table->dropColumn('employee_id');
            });
        }

        if (Schema::hasColumn('users', 'job_title')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('job_title');
            });
        }
    }
};
