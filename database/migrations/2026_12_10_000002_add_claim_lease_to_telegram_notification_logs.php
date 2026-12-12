<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telegram_notification_logs', function (Blueprint $table) {
            $table->string('claim_token', 36)->nullable();
            $table->timestamp('claimed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('telegram_notification_logs', function (Blueprint $table) {
            $table->dropColumn(['claim_token', 'claimed_at']);
        });
    }
};
