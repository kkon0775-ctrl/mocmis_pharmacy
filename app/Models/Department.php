<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Department extends Model
{
    protected $guarded = [];

    /**
     * Default hospital departments (code, name, Khmer name).
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    public const DEFAULTS = [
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

    /**
     * Create the department table and the users columns when they are missing,
     * and fill the default departments when the list is empty.
     */
    public static function ensureReady(): void
    {
        try {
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

            if (!DB::table('departments')->exists()) {
                $now = now();

                foreach (self::DEFAULTS as [$code, $name, $nameKm]) {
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

            if (Schema::hasTable('users') && !Schema::hasColumn('users', 'department_id')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->unsignedBigInteger('department_id')->nullable()->index();
                });
            }

            if (Schema::hasTable('users') && !Schema::hasColumn('users', 'department_approved_at')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->timestamp('department_approved_at')->nullable();
                    $table->unsignedBigInteger('department_approved_by')->nullable();
                });
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
