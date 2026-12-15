<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registration profile fields that the users table does not have yet.
     *
     * Profile photo (profile_photo) and phone (phone_number) already exist
     * on users, so they are reused. Existing rows keep null values.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('gender', 20)->nullable()->after('phone_number');
            });
        }

        if (!Schema::hasColumn('users', 'date_of_birth')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->date('date_of_birth')->nullable()->after('gender');
            });
        }
    }

    public function down(): void
    {
        foreach (['date_of_birth', 'gender'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
