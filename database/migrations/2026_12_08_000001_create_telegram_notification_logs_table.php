<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('notification_type', 50);
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->string('related_transaction_type', 100)->nullable();
            $table->unsignedBigInteger('related_transaction_id')->nullable();
            $table->unsignedTinyInteger('expiry_interval')->nullable();
            $table->string('idempotency_key', 191)->unique();
            $table->string('status', 20)->default('pending');
            $table->string('telegram_response_status', 50)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['notification_type', 'related_transaction_type', 'related_transaction_id'], 'telegram_notification_transaction_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_notification_logs');
    }
};
