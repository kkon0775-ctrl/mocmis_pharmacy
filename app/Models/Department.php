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
        'DEP-STAFF',
        'DEP-OPD', 'DEP-IPD', 'DEP-ER', 'DEP-ICU', 'DEP-MAT',
        'DEP-OT', 'DEP-DENT', 'DEP-PHARM', 'DEP-PED', 'DEP-INF',
    ];

    /**
     * Child modules of a department. A module shows only when the user has one
     * of its permissions. Route patterns mark the active menu item.
     *
     * @var array<int, array{slug: string, km: string, en: string, description: string, route: string, permissions: array<int, string>, patterns: array<int, string>, icon: string}>
     */
    public const MODULES = [
        ['slug' => 'medicines', 'km' => 'គ្រប់គ្រងថ្នាំ', 'en' => 'Medicine Management', 'description' => 'បញ្ជីឱសថ និងប្រភេទឱសថ', 'route' => 'medicines.index', 'permissions' => ['medicines.view'], 'patterns' => ['medicines.*', 'categories.*'], 'icon' => 'box'],
        ['slug' => 'receivings', 'km' => 'ទទួលថ្នាំចូល', 'en' => 'Stock Receiving', 'description' => 'ទទួលឱសថចូលឃ្លាំង', 'route' => 'receivings.index', 'permissions' => ['stock.receive'], 'patterns' => ['receivings.*'], 'icon' => 'download'],
        ['slug' => 'issuings', 'km' => 'បញ្ចេញថ្នាំ', 'en' => 'Stock Issuing', 'description' => 'បញ្ចេញឱសថទៅផ្នែក', 'route' => 'issuings.index', 'permissions' => ['stock.issue'], 'patterns' => ['issuings.*'], 'icon' => 'upload'],
        ['slug' => 'requests', 'km' => 'សំណើសុំថ្នាំ', 'en' => 'Medicine Requests', 'description' => 'សំណើសុំថ្នាំរបស់ផ្នែក', 'route' => 'requests.index', 'permissions' => ['requests.manage', 'requests.approve'], 'patterns' => ['requests.*'], 'icon' => 'clipboard-list'],
        ['slug' => 'transfers', 'km' => 'ផ្ទេរថ្នាំរវាងឃ្លាំង', 'en' => 'Stock Transfers', 'description' => 'ផ្ទេរថ្នាំរវាងឃ្លាំង', 'route' => 'transfers.index', 'permissions' => ['transfers.manage', 'transfers.approve'], 'patterns' => ['transfers.*'], 'icon' => 'swap'],
        ['slug' => 'warehouses', 'km' => 'ឃ្លាំងឱសថ', 'en' => 'Warehouses', 'description' => 'ឃ្លាំងមេ និងឃ្លាំងរង', 'route' => 'warehouses.index', 'permissions' => ['warehouses.manage'], 'patterns' => ['warehouses.*'], 'icon' => 'building'],
        ['slug' => 'inventory', 'km' => 'គ្រប់គ្រងស្តុក', 'en' => 'Warehouse Inventory', 'description' => 'ស្តុកក្នុងឃ្លាំង', 'route' => 'inventory.index', 'permissions' => ['medicines.view'], 'patterns' => ['inventory.*'], 'icon' => 'box'],
        ['slug' => 'batches', 'km' => 'គ្រប់គ្រងលេខ Batch', 'en' => 'Batch Management', 'description' => 'លេខ Batch របស់ឱសថ', 'route' => 'batches.index', 'permissions' => ['medicines.view', 'batches.manage'], 'patterns' => ['batches.*'], 'icon' => 'cube'],
        ['slug' => 'expiration', 'km' => 'ថ្ងៃផុតកំណត់', 'en' => 'Expiration Management', 'description' => 'ឱសថជិតផុតកំណត់', 'route' => 'expiration.index', 'permissions' => ['medicines.view', 'batches.manage'], 'patterns' => ['expiration.*'], 'icon' => 'warning'],
        ['slug' => 'suppliers', 'km' => 'អ្នកផ្គត់ផ្គង់', 'en' => 'Supplier Management', 'description' => 'បញ្ជីអ្នកផ្គត់ផ្គង់', 'route' => 'suppliers.index', 'permissions' => ['suppliers.manage'], 'patterns' => ['suppliers.*'], 'icon' => 'users'],
        ['slug' => 'adjustments', 'km' => 'កែតម្រូវស្តុក', 'en' => 'Stock Adjustment', 'description' => 'កែតម្រូវចំនួនស្តុក', 'route' => 'adjustments.index', 'permissions' => ['stock.adjust'], 'patterns' => ['adjustments.*'], 'icon' => 'scale'],
        ['slug' => 'movements', 'km' => 'ប្រវត្តិចលនាស្តុក', 'en' => 'Stock Movement History', 'description' => 'ប្រវត្តិចលនាស្តុក', 'route' => 'movements.index', 'permissions' => ['medicines.view', 'reports.view'], 'patterns' => ['movements.*'], 'icon' => 'clock'],
    ];

    /**
     * Module slug to the department code that owns it. A staff member may open
     * a module only when the code matches the assigned department.
     * Medicines has no code: it is a full-access catalog module.
     *
     * @var array<string, string>
     */
    public const MODULE_DEPARTMENT_CODES = [
        'receivings' => 'DEP-RECEIVE',
        'issuings' => 'DEP-ISSUE',
        'requests' => 'DEP-REQUEST',
        'transfers' => 'DEP-TRANSFER',
        'warehouses' => 'DEP-WAREHOUSE',
        'inventory' => 'DEP-STOCK',
        'batches' => 'DEP-BATCH',
        'expiration' => 'DEP-EXPIRY',
        'suppliers' => 'DEP-SUPPLIER',
        'adjustments' => 'DEP-ADJUST',
        'movements' => 'DEP-MOVEMENT',
    ];

    public static function moduleDepartmentCode(string $slug): ?string
    {
        return self::MODULE_DEPARTMENT_CODES[$slug] ?? null;
    }

    /**
     * Modules of a department that the user may open.
     *
     * @return array<int, array{slug: string, km: string, en: string, description: string, url: string, active: bool, icon: string}>
     */
    public static function modulesFor(?User $user, ?Department $department = null): array
    {
        if (!$user || !$department) {
            return [];
        }

        $modules = [];

        foreach (self::MODULES as $module) {
            $allowed = false;

            foreach ($module['permissions'] as $permission) {
                if ($user->hasPermission($permission)) {
                    $allowed = true;
                    break;
                }
            }

            if (!$allowed) {
                continue;
            }

            $modules[] = [
                'slug' => $module['slug'],
                'km' => $module['km'],
                'en' => $module['en'],
                'description' => $module['description'],
                'icon' => $module['icon'],
                'url' => route($module['route']),
                'active' => request()->routeIs(...$module['patterns']),
            ];
        }

        return $modules;
    }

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
            $defaultCodes = array_column(self::DEFAULTS, 0);

            // One read, then write only the rows that are missing or out of date.
            // This keeps the page fast and avoids ~25 queries on every request.
            $rows = DB::table('departments')
                ->whereIn('code', array_merge($defaultCodes, self::LEGACY_CODES))
                ->get(['id', 'code', 'name', 'name_km', 'is_active'])
                ->keyBy('code');

            $inserts = [];

            foreach (self::DEFAULTS as [$code, $name]) {
                $row = $rows->get($code);

                if (!$row) {
                    $inserts[] = [
                        'code' => $code,
                        'name' => $name,
                        'name_km' => $name,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    continue;
                }

                if ($row->name !== $name || $row->name_km !== $name || !(bool) $row->is_active) {
                    DB::table('departments')->where('id', $row->id)->update([
                        'name' => $name,
                        'name_km' => $name,
                        'is_active' => true,
                        'updated_at' => $now,
                    ]);
                }
            }

            if ($inserts !== []) {
                DB::table('departments')->insert($inserts);
            }

            $legacyActiveIds = [];

            foreach (self::LEGACY_CODES as $code) {
                $row = $rows->get($code);

                if ($row && (bool) $row->is_active) {
                    $legacyActiveIds[] = $row->id;
                }
            }

            if ($legacyActiveIds !== []) {
                DB::table('departments')->whereIn('id', $legacyActiveIds)->update([
                    'is_active' => false,
                    'updated_at' => $now,
                ]);
            }

            User::ensureAccountColumns();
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
