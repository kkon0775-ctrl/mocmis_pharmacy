<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Medicine Categories (ប្រភេទឱសថ)
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        // 2. Medicines (ឱសថ)
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('generic_name')->nullable();
            $table->string('brand_name')->nullable();
            $table->foreignId('category_id')->constrained('medicine_categories')->onDelete('restrict');
            $table->string('dosage_form')->nullable(); // Tablet, Capsule, Syrup, Injection, Cream, Suspension
            $table->string('strength')->nullable();    // 500mg, 250mg/5ml, 1g
            $table->string('unit');                     // ប្រអប់, ដប, បន្ទះ, គ្រាប់, កំប៉ុង, អំពូល
            $table->text('description')->nullable();
            $table->integer('min_stock_level')->default(10);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        // 3. Suppliers (អ្នកផ្គត់ផ្គង់)
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        // 4. Medicine Batches (កញ្ចប់/ឡូតិ៍ឱសថ)
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            $table->string('batch_number');
            $table->date('manufacturing_date')->nullable();
            $table->date('expiration_date');
            $table->integer('received_quantity')->default(0);
            $table->integer('remaining_quantity')->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->enum('status', ['active', 'depleted', 'expired', 'quarantined'])->default('active');
            $table->timestamps();

            $table->index(['medicine_id', 'batch_number']);
            $table->index('expiration_date');
            $table->index('status');
        });

        // 5. Stock Receivings (ទទួលឱសថចូល)
        Schema::create('stock_receivings', function (Blueprint $table) {
            $table->id();
            $table->string('receiving_number')->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('restrict');
            $table->date('receiving_date');
            $table->string('invoice_bill_number')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->foreignId('received_by')->constrained('users')->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->timestamps();
        });

        // 6. Stock Receiving Items (ទំនិញទទួលចូលនីមួយៗ)
        Schema::create('stock_receiving_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receiving_id')->constrained('stock_receivings')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('restrict');
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->onDelete('set null');
            $table->string('batch_number');
            $table->date('manufacturing_date')->nullable();
            $table->date('expiration_date');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('total_price', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Stock Issuings (បញ្ចេញឱសថ)
        Schema::create('stock_issuings', function (Blueprint $table) {
            $table->id();
            $table->string('issuing_number')->unique();
            $table->date('issuing_date');
            $table->string('receiving_department'); // OPD, IPD, ICU, Maternity, Emergency, Operation Theater, Dental, Pharmacy Unit
            $table->string('purpose')->nullable();
            $table->foreignId('issued_by')->constrained('users')->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->timestamps();
        });

        // 8. Stock Issuing Items (ទំនិញបញ្ចេញនីមួយៗ)
        Schema::create('stock_issuing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_issuing_id')->constrained('stock_issuings')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('restrict');
            $table->foreignId('batch_id')->constrained('medicine_batches')->onDelete('restrict');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 9. Stock Adjustments (កែតម្រូវស្តុក)
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number')->unique();
            $table->date('adjustment_date');
            $table->foreignId('adjusted_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('authorized_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('reason'); // physical_count, damaged, expired, loss, return, other
            $table->text('notes')->nullable();
            $table->enum('status', ['approved', 'pending', 'rejected'])->default('approved');
            $table->timestamps();
        });

        // 10. Stock Adjustment Items
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('restrict');
            $table->foreignId('batch_id')->constrained('medicine_batches')->onDelete('restrict');
            $table->integer('system_quantity');
            $table->integer('physical_quantity');
            $table->integer('difference_quantity'); // actual - system
            $table->enum('type', ['increase', 'decrease']);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 11. Stock Movements (ប្រវត្តិចលនាស្តុក / Audit Trail for Inventory)
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->onDelete('set null');
            $table->enum('type', ['RECEIVING', 'ISSUING', 'ADJUSTMENT_IN', 'ADJUSTMENT_OUT']);
            $table->string('reference_type')->nullable(); // StockReceiving, StockIssuing, StockAdjustment
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->integer('quantity'); // Positive for in, negative or positive for out
            $table->integer('previous_stock');
            $table->integer('current_stock');
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['medicine_id', 'movement_date']);
            $table->index('type');
        });

        // 12. Audit Logs (កំណត់ត្រាសកម្មភាពប្រព័ន្ធ)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('action'); // CREATE, UPDATE, DELETE, LOGIN, LOGOUT, STOCK_RECEIVE, STOCK_ISSUE, STOCK_ADJUST
            $table->string('module'); // Medicines, Categories, Receivings, Issuings, Batches, Adjustments, Users, Roles, Settings
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['module', 'created_at']);
        });

        // 13. Settings (ការកំណត់ប្រព័ន្ធ)
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('group')->default('general');
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_issuing_items');
        Schema::dropIfExists('stock_issuings');
        Schema::dropIfExists('stock_receiving_items');
        Schema::dropIfExists('stock_receivings');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('medicine_categories');
    }
};
