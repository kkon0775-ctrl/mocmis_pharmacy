<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->char('name_key', 64)->nullable();
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->foreignId('manufacturer_id')
                ->nullable()
                ->after('brand_name')
                ->constrained('suppliers')
                ->nullOnDelete();
        });

        $seen = [];
        foreach (DB::table('suppliers')->orderBy('id')->get(['id', 'name']) as $supplier) {
            $normalized = preg_replace('/\s+/u', ' ', trim((string) $supplier->name));
            $normalized = mb_strtolower(is_string($normalized) ? $normalized : trim((string) $supplier->name), 'UTF-8');
            $nameKey = hash('sha256', $normalized);

            if (isset($seen[$nameKey])) {
                $nameKey = hash('sha256', $normalized . "\0existing:" . $supplier->id);
            }

            $seen[$nameKey] = true;
            DB::table('suppliers')->where('id', $supplier->id)->update(['name_key' => $nameKey]);
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unique('name_key', 'suppliers_name_key_unique');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropForeign(['manufacturer_id']);
            $table->dropColumn('manufacturer_id');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropUnique('suppliers_name_key_unique');
            $table->dropColumn('name_key');
        });
    }
};
