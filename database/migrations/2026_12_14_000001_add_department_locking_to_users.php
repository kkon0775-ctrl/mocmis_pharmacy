<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Department Lock: one approved department per employee.
     */
    public function up(): void
    {
        if (!Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->nullable()->unique();
                $table->string('name')->unique();
                $table->string('name_km')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedBigInteger('department_id')->nullable()->index();
            });
        }

        if (!Schema::hasColumn('users', 'department_approved_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('department_approved_at')->nullable();
                $table->unsignedBigInteger('department_approved_by')->nullable();
            });
        }

        $now = now();

        foreach ($this->defaultDepartments() as [$code, $name, $nameKm]) {
            $existing = DB::table('departments')->where('name', $name)->first();

            if ($existing) {
                DB::table('departments')->where('id', $existing->id)->update([
                    'code' => $existing->code ?: $code,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('departments')->insert([
                'code' => $code,
                'name' => $name,
                'name_km' => $nameKm,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'department_approved_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn(['department_approved_at', 'department_approved_by']);
            });
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('department_id');
            });
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function defaultDepartments(): array
    {
        return [
            ['DEP-OPD', 'ផ្នែកជំងឺក្រៅ (OPD Consultation)', 'ផ្នែកជំងឺក្រៅ'],
            ['DEP-IPD', 'ផ្នែកជំងឺសម្រាកពេទ្យ (IPD Ward)', 'ផ្នែកជំងឺសម្រាកពេទ្យ'],
            ['DEP-ER', 'ផ្នែកសង្គ្រោះបន្ទាន់ (Emergency / ER)', 'ផ្នែកសង្គ្រោះបន្ទាន់'],
            ['DEP-ICU', 'ផ្នែកសង្គ្រោះបន្ទាន់កម្រិតធ្ងន់ (ICU)', 'ផ្នែក ICU'],
            ['DEP-MAT', 'ផ្នែកសម្ភព និងរោគស្ត្រី (Maternity & Gynecology)', 'ផ្នែកសម្ភព និងរោគស្ត្រី'],
            ['DEP-OT', 'ផ្នែកវះកាត់ (Operation Theater / OT)', 'ផ្នែកវះកាត់'],
            ['DEP-DENT', 'ផ្នែកសុខភាពមាត់ធ្មេញ (Dental Clinic)', 'ផ្នែកសុខភាពមាត់ធ្មេញ'],
            ['DEP-PHARM', 'ឱសថស្ថានមន្ទីរពេទ្យ (Hospital Pharmacy Unit)', 'ឱសថស្ថានមន្ទីរពេទ្យ'],
            ['DEP-PED', 'ផ្នែកជំងឺកុមារ (Pediatrics)', 'ផ្នែកជំងឺកុមារ'],
            ['DEP-INF', 'ផ្នែកជំងឺឆ្លង (Infectious Diseases)', 'ផ្នែកជំងឺឆ្លង'],
        ];
    }
};
