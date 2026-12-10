<?php

use App\Models\Supplier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $suppliers = DB::table('suppliers')->select('id', 'name')->orderBy('id')->get();
        $idsByNameKey = [];
        $blankNameIds = [];

        foreach ($suppliers as $supplier) {
            $nameKey = Supplier::normalizeName((string) $supplier->name);

            if ($nameKey === '') {
                $blankNameIds[] = $supplier->id;

                continue;
            }

            $idsByNameKey[$nameKey][] = $supplier->id;
        }

        $duplicateGroups = array_filter($idsByNameKey, static fn (array $ids): bool => count($ids) > 1);
        if ($duplicateGroups || $blankNameIds) {
            $duplicateIds = array_merge(...array_values($duplicateGroups ?: [[]]));
            $details = [];

            if ($duplicateIds) {
                $details[] = 'duplicate normalized supplier IDs: '.implode(', ', $duplicateIds);
            }
            if ($blankNameIds) {
                $details[] = 'blank normalized supplier IDs: '.implode(', ', $blankNameIds);
            }

            throw new RuntimeException(
                'Cannot add the supplier name_key unique index; '.implode('; ', $details)
                .'. Resolve these supplier records manually, then rerun the migration.'
            );
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $nameKey = $table->string('name_key', 512)->nullable()->after('name');
            if (DB::connection()->getDriverName() === 'mysql') {
                $nameKey->collation('utf8mb4_bin');
            }
        });

        foreach ($suppliers as $supplier) {
            DB::table('suppliers')
                ->where('id', $supplier->id)
                ->update(['name_key' => Supplier::normalizeName((string) $supplier->name)]);
        }

        Schema::table('suppliers', function (Blueprint $table) {
            $nameKey = $table->string('name_key', 512)->nullable(false)->change();
            if (DB::connection()->getDriverName() === 'mysql') {
                $nameKey->collation('utf8mb4_bin');
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->unique('name_key');
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->foreignId('manufacturer_id')
                ->nullable()
                ->after('brand_name')
                ->constrained('suppliers')
                ->restrictOnDelete();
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
