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
     * Default departments (code, name). The list order is the display order.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    public const DEFAULTS = [
        ['DEP-STAFF', 'ផ្នែកតាមបុគ្គលិក'],
        ['DEP-RECEIVE', 'ទទួលថ្នាំចូល'],
        ['DEP-ISSUE', 'បញ្ចេញថ្នាំ'],
        ['DEP-REQUEST', 'សំណើសុំថ្នាំ'],
        ['DEP-TRANSFER', 'ផ្ទេរថ្នាំរវាងឃ្លាំង'],
        ['DEP-WAREHOUSE', 'ឃ្លាំងឱសថ'],
        ['DEP-STOCK', 'គ្រប់គ្រងស្តុក'],
        ['DEP-BATCH', 'គ្រប់គ្រងលេខ Batch'],
        ['DEP-EXPIRY', 'ថ្ងៃថ្នាំផុតកំណត់'],
        ['DEP-SUPPLIER', 'អ្នកផ្គត់ផ្គង់'],
        ['DEP-ADJUST', 'កែតម្រូវស្តុក'],
        ['DEP-MOVEMENT', 'ប្រវត្តិចលនាស្តុក'],
    ];

    /**
     * Codes of the old default list. They stay in the table but are hidden.
     *
     * @var array<int, string>
     */
    public const LEGACY_CODES = [
        'DEP-OPD', 'DEP-IPD', 'DEP-ER', 'DEP-ICU', 'DEP-MAT',
        'DEP-OT', 'DEP-DENT', 'DEP-PHARM', 'DEP-PED', 'DEP-INF',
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

            $now = now();

            foreach (self::DEFAULTS as [$code, $name]) {
                $existing = DB::table('departments')->where('code', $code)->first();

                if ($existing) {
                    DB::table('departments')->where('id', $existing->id)->update([
                        'name' => $name,
                        'name_km' => $name,
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);

                    continue;
                }

                DB::table('departments')->insert([
                    'code' => $code,
                    'name' => $name,
                    'name_km' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('departments')->whereIn('code', self::LEGACY_CODES)->update([
                'is_active' => false,
                'updated_at' => $now,
            ]);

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
