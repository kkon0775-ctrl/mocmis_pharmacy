<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telegram_notification_logs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->string('error_category', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('telegram_notification_logs', function (Blueprint $table): void {
            $table->dropColumn(['attempt_count', 'error_category']);
        });
    }
};
