<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_receivings', function (Blueprint $table) {
            $table->index(
                ['receiving_date', 'status', 'verification_status'],
                'stock_receivings_date_status_verification_index'
            );
        });

        Schema::table('stock_receiving_items', function (Blueprint $table) {
            $table->index(
                ['stock_receiving_id', 'medicine_id'],
                'stock_receiving_items_receiving_medicine_index'
            );
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->index(
                ['status', 'expiration_date', 'remaining_quantity'],
                'medicine_batches_status_expiry_remaining_index'
            );
        });

        Schema::table('stock_issuing_items', function (Blueprint $table) {
            $table->index(
                ['stock_issuing_id', 'medicine_id'],
                'stock_issuing_items_issuing_medicine_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('stock_receivings', function (Blueprint $table) {
            $table->dropIndex('stock_receivings_date_status_verification_index');
        });

        Schema::table('stock_receiving_items', function (Blueprint $table) {
            $table->dropIndex('stock_receiving_items_receiving_medicine_index');
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropIndex('medicine_batches_status_expiry_remaining_index');
        });

        Schema::table('stock_issuing_items', function (Blueprint $table) {
            $table->dropIndex('stock_issuing_items_issuing_medicine_index');
        });
    }
};
