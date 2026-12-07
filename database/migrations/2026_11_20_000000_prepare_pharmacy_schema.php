<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (!Schema::hasColumn('users', 'username')) {
                    $table->string('username')->nullable()->unique();
                }

                if (!Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
            });
        }

        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table): void {
                if (!Schema::hasColumn('settings', 'group')) {
                    $table->string('group')->default('general');
                }

                if (!Schema::hasColumn('settings', 'description')) {
                    $table->string('description')->nullable();
                }
            });
        }

        if (Schema::hasTable('medicines') && !Schema::hasColumn('medicines', 'code')) {
            if (Schema::hasTable('legacy_medicines')) {
                throw new RuntimeException('Cannot preserve legacy medicines because legacy_medicines already exists.');
            }

            Schema::rename('medicines', 'legacy_medicines');
        }
    }

    public function down(): void
    {
        // Keep legacy medicine records separate rather than overwriting Pharmacy data.
    }
};
