<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineRequest;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        // Admin and pharmacist keep the full system dashboard.
        if ($user->hasFullDepartmentAccess()) {
            $data = Cache::remember(
                'dashboard.payload.all',
                now()->addSeconds(30),
                fn () => $this->buildDashboardPayload(null)
            );

            return view('dashboard', $data + ['dashboardDepartment' => null]);
        }

        // An employee sees only the dashboard of the approved department.
        $department = $user->hasApprovedDepartment() ? $user->department : null;

        if (!$department) {
            return view('dashboard.department', $this->unassignedPayload() + [
                'dashboardDepartment' => null,
            ]);
        }

        $data = Cache::remember(
            'dashboard.payload.dept.' . $department->id,
            now()->addSeconds(30),
            fn () => $this->buildDepartmentPayload($department)
        );

        // Keep the Eloquent model out of the cache payload.
        return view('dashboard.department', $data + ['dashboardDepartment' => $department]);
    }

    private function buildDashboardPayload(?Department $department = null): array
    {
        $today = Carbon::today();

        // Records are linked to a department through the user who made them.
        $departmentUserIds = $department
            ? User::where('department_id', $department->id)->pluck('id')
            : null;

        // 1. Core Statistics from real DB records
        $totalMedicines = Medicine::count();
        $totalCategories = MedicineCategory::count();
        $totalSuppliers = Supplier::count();

        // Usable stock matches Medicine::available_stock: active batches strictly expiring after today
        $totalStockQuantity = (int) MedicineBatch::where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where('expiration_date', '>', $today)
            ->sum('remaining_quantity');

        // Compute low_stock & out_of_stock KPI counts in one SQL aggregate (avoids loading all medicines/batches)
        $expr = Medicine::stockSqlExpressions();
        $availBindings = [$expr['today']];
        $statusCounts = Medicine::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN {$expr['availSub']} <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count,
                COALESCE(SUM(CASE WHEN {$expr['availSub']} > 0 AND {$expr['availSub']} <= {$expr['effMinExpr']} THEN 1 ELSE 0 END), 0) as low_stock_count
            ", [
                ...$availBindings,
                ...$availBindings, ...$availBindings, $expr['defaultMin'],
            ])
            ->first();

        $outOfStockCount = (int) ($statusCounts->out_of_stock_count ?? 0);
        $lowStockCount = (int) ($statusCounts->low_stock_count ?? 0);

        // Expired & Near Expiration Batches (driven by Settings)
        $nearDays = Setting::getInt('near_expiry_days', 90);
        $expiryAlertsEnabled = Setting::getBool('enable_expiry_alerts', true);

        $expiredMedicinesCount = MedicineBatch::where('remaining_quantity', '>', 0)
            ->where('expiration_date', '<=', $today)
            ->count();

        $nearExpirationCount = $expiryAlertsEnabled
            ? MedicineBatch::where('remaining_quantity', '>', 0)
                ->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays($nearDays)])
                ->count()
            : 0;

        // Today's Operations (verified/approved completed transactions only)
        $todayReceivingQty = (int) StockReceivingItem::whereHas('receiving', function ($q) use ($today) {
            $q->whereDate('receiving_date', $today)
              ->where('status', '!=', 'cancelled')
              ->where('verification_status', 'verified');
        })->sum('quantity');

        $todayIssuingQty = (int) StockIssuingItem::whereHas('issuing', function ($q) use ($today, $departmentUserIds) {
            $q->whereDate('issuing_date', $today)
              ->where('status', '!=', 'cancelled')
              ->where('approval_status', 'approved')
              ->when($departmentUserIds, fn ($scope) => $scope->whereIn('issued_by', $departmentUserIds));
        })->sum('quantity');

        $todayReceivingsCount = StockReceiving::whereDate('receiving_date', $today)
            ->where('status', '!=', 'cancelled')
            ->count();
        $todayIssuingsCount = StockIssuing::whereDate('issuing_date', $today)
            ->where('status', '!=', 'cancelled')
            ->when($departmentUserIds, fn ($q) => $q->whereIn('issued_by', $departmentUserIds))
            ->count();

        // Pending Requests & Transfers counts (real DB telemetry)
        $pendingRequestsCount = MedicineRequest::whereIn('status', ['draft', 'submitted'])
            ->when($departmentUserIds, fn ($q) => $q->whereIn('requested_by', $departmentUserIds))
            ->count();
        $pendingTransfersCount = StockTransfer::whereIn('status', ['pending', 'partially_approved'])->count();

        // 2. Recent Activities (only load relationships rendered in dashboard.blade.php)
        $recentMovements = StockMovement::with(['medicine:id,name', 'batch:id,batch_number', 'user:id,name,profile_photo'])
            ->when($departmentUserIds, fn ($q) => $q->whereIn('user_id', $departmentUserIds))
            ->latest('id')
            ->limit(7)
            ->get();

        $recentReceivings = StockReceiving::with(['supplier:id,name'])
            ->latest('receiving_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentIssuings = StockIssuing::when($departmentUserIds, fn ($q) => $q->whereIn('issued_by', $departmentUserIds))
            ->latest('issuing_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentRequests = MedicineRequest::when($departmentUserIds, fn ($q) => $q->whereIn('requested_by', $departmentUserIds))
            ->latest('request_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentTransfers = StockTransfer::with(['sourceWarehouse:id,code', 'destinationWarehouse:id,code', 'approvals:id,stock_transfer_id,decision'])
            ->latest('transfer_date')
            ->latest('id')
            ->limit(5)
            ->get();

        // 3. Urgent Alerts (Near Expiration & Top 5 Low/Out-of-Stock items via SQL ordering)
        $urgentNearExpiry = $expiryAlertsEnabled
            ? MedicineBatch::with('medicine:id,name,unit')
                ->where('remaining_quantity', '>', 0)
                ->where('expiration_date', '<=', $today->copy()->addDays(min(60, $nearDays)))
                ->orderBy('expiration_date', 'asc')
                ->limit(5)
                ->get()
            : collect();

        $urgentLowStock = Medicine::query()
            ->with(['batches' => fn ($q) => $q->where('remaining_quantity', '>', 0)->select('id', 'medicine_id', 'status', 'remaining_quantity', 'expiration_date')])
            ->whereRaw("{$expr['availSub']} <= {$expr['effMinExpr']}", [...$availBindings, $expr['defaultMin']])
            ->orderByRaw("{$expr['physSub']} ASC")
            ->orderBy('id', 'asc')
            ->limit(5)
            ->get(['id', 'code', 'name', 'unit', 'min_stock_level']);

        // 4. Monthly Receiving & Issuing Analytics (Past 6 Months) via 2 grouped SQL queries
        $chartStart = Carbon::now()->subMonths(5)->startOfMonth()->toDateString();
        $driver = DB::connection()->getDriverName();
        $recMonthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', stock_receivings.receiving_date)"
            : "DATE_FORMAT(stock_receivings.receiving_date, '%Y-%m')";
        $issMonthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', stock_issuings.issuing_date)"
            : "DATE_FORMAT(stock_issuings.issuing_date, '%Y-%m')";

        $recByMonth = DB::table('stock_receiving_items')
            ->join('stock_receivings', 'stock_receivings.id', '=', 'stock_receiving_items.stock_receiving_id')
            ->where('stock_receivings.receiving_date', '>=', $chartStart)
            ->where('stock_receivings.status', '!=', 'cancelled')
            ->where('stock_receivings.verification_status', 'verified')
            ->selectRaw("{$recMonthExpr} as ym, SUM(stock_receiving_items.quantity) as total_qty")
            ->groupByRaw($recMonthExpr)
            ->pluck('total_qty', 'ym');

        $issByMonth = DB::table('stock_issuing_items')
            ->join('stock_issuings', 'stock_issuings.id', '=', 'stock_issuing_items.stock_issuing_id')
            ->where('stock_issuings.issuing_date', '>=', $chartStart)
            ->where('stock_issuings.status', '!=', 'cancelled')
            ->where('stock_issuings.approval_status', 'approved')
            ->when($departmentUserIds, fn ($q) => $q->whereIn('stock_issuings.issued_by', $departmentUserIds))
            ->selectRaw("{$issMonthExpr} as ym, SUM(stock_issuing_items.quantity) as total_qty")
            ->groupByRaw($issMonthExpr)
            ->pluck('total_qty', 'ym');

        $months = [];
        $receivingChartData = [];
        $issuingChartData = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $ymKey = $monthDate->format('Y-m');
            $months[] = $monthDate->format('M Y');
            $receivingChartData[] = (int) ($recByMonth[$ymKey] ?? 0);
            $issuingChartData[] = (int) ($issByMonth[$ymKey] ?? 0);
        }

        // 5. Stock by Category Chart Data (Single grouped SQL query instead of hydrating full catalog)
        $categoriesStock = DB::table('medicine_batches')
            ->join('medicines', 'medicines.id', '=', 'medicine_batches.medicine_id')
            ->leftJoin('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
            ->where('medicine_batches.remaining_quantity', '>', 0)
            ->selectRaw("COALESCE(medicine_categories.name, 'ផ្សេងៗ') as name, SUM(medicine_batches.remaining_quantity) as stock")
            ->groupBy('medicines.category_id', 'medicine_categories.name')
            ->havingRaw('SUM(medicine_batches.remaining_quantity) > 0')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'stock' => (int) $row->stock,
            ])
            ->values();

        return compact(
            'totalMedicines',
            'totalCategories',
            'totalStockQuantity',
            'lowStockCount',
            'outOfStockCount',
            'expiredMedicinesCount',
            'nearExpirationCount',
            'todayReceivingQty',
            'todayIssuingQty',
            'todayReceivingsCount',
            'todayIssuingsCount',
            'totalSuppliers',
            'pendingRequestsCount',
            'pendingTransfersCount',
            'recentMovements',
            'recentReceivings',
            'recentIssuings',
            'recentRequests',
            'recentTransfers',
            'urgentNearExpiry',
            'urgentLowStock',
            'months',
            'receivingChartData',
            'issuingChartData',
            'categoriesStock'
        );
    }

    /**
     * Dashboard of an employee with no approved department yet.
     */
    private function unassignedPayload(): array
    {
        return [
            'cards' => [],
            'chart' => null,
            'recent' => [
                'title' => 'សកម្មភាពថ្មីៗ',
                'rows' => [],
                'empty' => 'មិនទាន់មានកំណត់ត្រា',
            ],
            'moduleUrl' => null,
            'moduleLabel' => null,
            'modulePermission' => null,
            'notice' => 'គណនីរបស់អ្នកមិនទាន់មានផ្នែកដែលបានអនុម័តនៅឡើយទេ។ សូមទាក់ទងអ្នកគ្រប់គ្រងប្រព័ន្ធ។',
        ];
    }

    /**
     * Dashboard of one department. An employee sees only the records of the
     * module that belongs to the approved department.
     */
    private function buildDepartmentPayload(Department $department): array
    {
        $today = Carbon::today();

        return match ((string) $department->code) {
            'DEP-RECEIVE' => $this->receivingDashboard($today),
            'DEP-ISSUE' => $this->issuingDashboard($today),
            'DEP-REQUEST' => $this->requestDashboard($today),
            'DEP-TRANSFER' => $this->transferDashboard($today),
            'DEP-WAREHOUSE' => $this->warehouseDashboard($today),
            'DEP-STOCK' => $this->inventoryDashboard($today),
            'DEP-BATCH' => $this->batchDashboard($today),
            'DEP-EXPIRY' => $this->expiryDashboard($today),
            'DEP-SUPPLIER' => $this->supplierDashboard($today),
            'DEP-ADJUST' => $this->adjustmentDashboard($today),
            'DEP-MOVEMENT' => $this->movementDashboard($today),
            default => $this->genericDepartmentDashboard($department, $today),
        };
    }

    private function card(string $label, int|string $value, string $unit, string $tone, string $icon): array
    {
        return compact('label', 'value', 'unit', 'tone', 'icon');
    }

    /**
     * @return array<int, string>
     */
    private function monthLabels(): array
    {
        $labels = [];

        for ($i = 5; $i >= 0; $i--) {
            $labels[] = Carbon::now()->subMonths($i)->format('M Y');
        }

        return $labels;
    }

    /**
     * @return array<int, string>
     */
    private function monthKeys(): array
    {
        $keys = [];

        for ($i = 5; $i >= 0; $i--) {
            $keys[] = Carbon::now()->subMonths($i)->format('Y-m');
        }

        return $keys;
    }

    private function monthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    /**
     * Count rows per month for the last six months.
     *
     * @return array<int, int>
     */
    private function monthlyCounts(string $table, string $dateColumn, ?callable $scope = null): array
    {
        $start = Carbon::now()->subMonths(5)->startOfMonth()->toDateString();
        $expr = $this->monthExpression($dateColumn);

        $query = DB::table($table)->where($dateColumn, '>=', $start);

        if ($scope) {
            $scope($query);
        }

        $rows = $query->selectRaw("{$expr} as ym, COUNT(*) as total")
            ->groupByRaw($expr)
            ->pluck('total', 'ym');

        $data = [];

        foreach ($this->monthKeys() as $key) {
            $data[] = (int) ($rows[$key] ?? 0);
        }

        return $data;
    }

    private function receivingDashboard(Carbon $today): array
    {
        $base = StockReceiving::where('status', '!=', 'cancelled');

        $recent = StockReceiving::with('supplier:id,name')
            ->latest('receiving_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockReceiving $row) => [
                'title' => $row->receiving_number,
                'meta' => trim(($row->receiving_date?->format('d/m/Y') ?? '') . ' • ' . ($row->supplier?->name ?? '')),
                'badge' => $row->verification_status === 'verified' ? 'ផ្ទៀងផ្ទាត់រួច' : 'រង់ចាំ',
                'tone' => $row->verification_status === 'verified' ? 'emerald' : 'amber',
                'url' => route('receivings.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ប័ណ្ណទទួលថ្នាំសរុប', (clone $base)->count(), 'ប័ណ្ណ', 'emerald', 'download'),
                $this->card('រង់ចាំផ្ទៀងផ្ទាត់', (clone $base)->where('verification_status', '!=', 'verified')->count(), 'ប័ណ្ណ', 'amber', 'clock'),
                $this->card('ផ្ទៀងផ្ទាត់រួច', (clone $base)->where('verification_status', 'verified')->count(), 'ប័ណ្ណ', 'blue', 'check'),
                $this->card('ទទួលថ្ងៃនេះ', (clone $base)->whereDate('receiving_date', $today)->count(), 'ប័ណ្ណ', 'indigo', 'plus'),
            ],
            'chart' => [
                'title' => 'ប័ណ្ណទទួលចូល ៦ ខែចុងក្រោយ',
                'label' => 'ប័ណ្ណទទួលចូល',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_receivings', 'receiving_date', fn ($q) => $q->where('status', '!=', 'cancelled')),
                'color' => '16, 185, 129',
            ],
            'recent' => [
                'title' => 'ប័ណ្ណទទួលចូលថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានប័ណ្ណទទួលចូល',
            ],
            'moduleUrl' => route('receivings.index'),
            'moduleLabel' => 'ទទួលថ្នាំចូល',
            'modulePermission' => 'stock.receive',
            'notice' => null,
        ];
    }

    private function issuingDashboard(Carbon $today): array
    {
        $base = StockIssuing::where('status', '!=', 'cancelled');

        $recent = StockIssuing::latest('issuing_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockIssuing $row) => [
                'title' => $row->issuing_number,
                'meta' => trim(($row->issuing_date?->format('d/m/Y') ?? '') . ' • ' . ($row->receiving_department ?? '')),
                'badge' => $row->approval_status === 'approved' ? 'អនុម័តរួច' : 'រង់ចាំ',
                'tone' => $row->approval_status === 'approved' ? 'blue' : 'amber',
                'url' => route('issuings.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ប័ណ្ណបញ្ចេញថ្នាំសរុប', (clone $base)->count(), 'ប័ណ្ណ', 'blue', 'upload'),
                $this->card('រង់ចាំអនុម័ត', (clone $base)->where('approval_status', '!=', 'approved')->count(), 'ប័ណ្ណ', 'amber', 'clock'),
                $this->card('អនុម័តរួច', (clone $base)->where('approval_status', 'approved')->count(), 'ប័ណ្ណ', 'emerald', 'check'),
                $this->card('បញ្ចេញថ្ងៃនេះ', (clone $base)->whereDate('issuing_date', $today)->count(), 'ប័ណ្ណ', 'indigo', 'plus'),
            ],
            'chart' => [
                'title' => 'ប័ណ្ណបញ្ចេញថ្នាំ ៦ ខែចុងក្រោយ',
                'label' => 'ប័ណ្ណបញ្ចេញថ្នាំ',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_issuings', 'issuing_date', fn ($q) => $q->where('status', '!=', 'cancelled')),
                'color' => '37, 99, 235',
            ],
            'recent' => [
                'title' => 'ប័ណ្ណបញ្ចេញថ្នាំថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានប័ណ្ណបញ្ចេញថ្នាំ',
            ],
            'moduleUrl' => route('issuings.index'),
            'moduleLabel' => 'បញ្ចេញថ្នាំ',
            'modulePermission' => 'stock.issue',
            'notice' => null,
        ];
    }

    private function requestDashboard(Carbon $today): array
    {
        $recent = MedicineRequest::latest('request_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (MedicineRequest $row) => [
                'title' => $row->request_number,
                'meta' => trim(($row->request_date?->format('d/m/Y') ?? '') . ' • ' . ($row->department_name ?? '')),
                'badge' => $row->status_badge['text'] ?? (string) $row->status,
                'tone' => in_array($row->status, ['approved', 'completed'], true) ? 'emerald' : 'amber',
                'url' => route('requests.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('សំណើសុំថ្នាំសរុប', MedicineRequest::count(), 'សំណើ', 'indigo', 'clipboard-list'),
                $this->card('រង់ចាំពិនិត្យ', MedicineRequest::whereIn('status', ['draft', 'submitted'])->count(), 'សំណើ', 'amber', 'clock'),
                $this->card('អនុម័តរួច', MedicineRequest::where('status', 'approved')->count(), 'សំណើ', 'emerald', 'check'),
                $this->card('បដិសេធ', MedicineRequest::where('status', 'rejected')->count(), 'សំណើ', 'rose', 'x-circle'),
            ],
            'chart' => [
                'title' => 'សំណើសុំថ្នាំ ៦ ខែចុងក្រោយ',
                'label' => 'សំណើ',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('medicine_requests', 'request_date'),
                'color' => '99, 102, 241',
            ],
            'recent' => [
                'title' => 'សំណើសុំថ្នាំថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានសំណើសុំថ្នាំ',
            ],
            'moduleUrl' => route('requests.index'),
            'moduleLabel' => 'សំណើសុំថ្នាំ',
            'modulePermission' => 'requests.manage',
            'notice' => null,
        ];
    }

    private function transferDashboard(Carbon $today): array
    {
        $recent = StockTransfer::with(['sourceWarehouse:id,code', 'destinationWarehouse:id,code'])
            ->latest('transfer_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockTransfer $row) => [
                'title' => $row->transfer_number,
                'meta' => trim(($row->transfer_date?->format('d/m/Y') ?? '') . ' • ' . ($row->sourceWarehouse?->code ?? '') . ' → ' . ($row->destinationWarehouse?->code ?? '')),
                'badge' => $row->status_badge['text'] ?? (string) $row->status,
                'tone' => $row->status === 'completed' ? 'emerald' : ($row->status === 'cancelled' ? 'rose' : 'amber'),
                'url' => route('transfers.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ការផ្ទេរសរុប', StockTransfer::count(), 'ដង', 'purple', 'swap'),
                $this->card('រង់ចាំអនុម័ត', StockTransfer::whereIn('status', ['pending', 'partially_approved'])->count(), 'ដង', 'amber', 'clock'),
                $this->card('បានបញ្ចប់', StockTransfer::where('status', 'completed')->count(), 'ដង', 'emerald', 'check'),
                $this->card('បោះបង់', StockTransfer::where('status', 'cancelled')->count(), 'ដង', 'rose', 'x-circle'),
            ],
            'chart' => [
                'title' => 'ការផ្ទេរថ្នាំ ៦ ខែចុងក្រោយ',
                'label' => 'ការផ្ទេរ',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_transfers', 'transfer_date'),
                'color' => '168, 85, 247',
            ],
            'recent' => [
                'title' => 'ការផ្ទេរថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានការផ្ទេរ',
            ],
            'moduleUrl' => route('transfers.index'),
            'moduleLabel' => 'ផ្ទេរថ្នាំរវាងឃ្លាំង',
            'modulePermission' => 'transfers.manage',
            'notice' => null,
        ];
    }

    private function warehouseDashboard(Carbon $today): array
    {
        $stockByWarehouse = DB::table('medicine_batches')
            ->join('warehouses', 'warehouses.id', '=', 'medicine_batches.warehouse_id')
            ->where('medicine_batches.remaining_quantity', '>', 0)
            ->selectRaw('warehouses.code as name, SUM(medicine_batches.remaining_quantity) as stock')
            ->groupBy('warehouses.id', 'warehouses.code')
            ->orderBy('warehouses.code')
            ->pluck('stock', 'name');

        $recent = Warehouse::orderBy('code')
            ->limit(6)
            ->get()
            ->map(fn (Warehouse $row) => [
                'title' => $row->code . ' • ' . $row->name,
                'meta' => $row->location ?? '',
                'badge' => $row->is_active ? 'សកម្ម' : 'អសកម្ម',
                'tone' => $row->is_active ? 'emerald' : 'slate',
                'url' => route('warehouses.index'),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ឃ្លាំងសរុប', Warehouse::count(), 'ឃ្លាំង', 'teal', 'building'),
                $this->card('ឃ្លាំងសកម្ម', Warehouse::where('is_active', true)->count(), 'ឃ្លាំង', 'emerald', 'check'),
                $this->card('Batch មានស្តុក', MedicineBatch::where('remaining_quantity', '>', 0)->count(), 'Batch', 'sky', 'cube'),
                $this->card('ស្តុកសរុប', (int) MedicineBatch::where('remaining_quantity', '>', 0)->sum('remaining_quantity'), 'ឯកតា', 'indigo', 'box'),
            ],
            'chart' => [
                'title' => 'ស្តុកតាមឃ្លាំង',
                'label' => 'បរិមាណស្តុក',
                'labels' => $stockByWarehouse->keys()->all(),
                'data' => $stockByWarehouse->values()->map(fn ($value) => (int) $value)->all(),
                'color' => '20, 184, 166',
            ],
            'recent' => [
                'title' => 'បញ្ជីឃ្លាំង',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានឃ្លាំង',
            ],
            'moduleUrl' => route('warehouses.index'),
            'moduleLabel' => 'ឃ្លាំងឱសថ',
            'modulePermission' => 'warehouses.manage',
            'notice' => null,
        ];
    }

    private function inventoryDashboard(Carbon $today): array
    {
        $expr = Medicine::stockSqlExpressions();
        $availBindings = [$expr['today']];

        $statusCounts = Medicine::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN {$expr['availSub']} <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count,
                COALESCE(SUM(CASE WHEN {$expr['availSub']} > 0 AND {$expr['availSub']} <= {$expr['effMinExpr']} THEN 1 ELSE 0 END), 0) as low_stock_count
            ", [
                ...$availBindings,
                ...$availBindings, ...$availBindings, $expr['defaultMin'],
            ])
            ->first();

        $categoriesStock = DB::table('medicine_batches')
            ->join('medicines', 'medicines.id', '=', 'medicine_batches.medicine_id')
            ->leftJoin('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
            ->where('medicine_batches.remaining_quantity', '>', 0)
            ->selectRaw("COALESCE(medicine_categories.name, 'ផ្សេងៗ') as name, SUM(medicine_batches.remaining_quantity) as stock")
            ->groupBy('medicines.category_id', 'medicine_categories.name')
            ->havingRaw('SUM(medicine_batches.remaining_quantity) > 0')
            ->get();

        $recent = Medicine::query()
            ->whereRaw("{$expr['availSub']} <= {$expr['effMinExpr']}", [...$availBindings, $expr['defaultMin']])
            ->orderByRaw("{$expr['physSub']} ASC")
            ->limit(6)
            ->get(['id', 'code', 'name', 'unit'])
            ->map(fn (Medicine $row) => [
                'title' => $row->name,
                'meta' => 'កូដ៖ ' . $row->code,
                'badge' => 'ស្តុកទាប',
                'tone' => 'amber',
                'url' => route('medicines.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ថ្នាំសរុប', Medicine::count(), 'មុខ', 'blue', 'box'),
                $this->card('ស្តុកប្រើបាន', (int) MedicineBatch::where('status', 'active')->where('remaining_quantity', '>', 0)->where('expiration_date', '>', $today)->sum('remaining_quantity'), 'ឯកតា', 'sky', 'cube'),
                $this->card('ស្តុកទាប', (int) ($statusCounts->low_stock_count ?? 0), 'មុខ', 'amber', 'warning'),
                $this->card('អស់ពីស្តុក', (int) ($statusCounts->out_of_stock_count ?? 0), 'មុខ', 'rose', 'ban'),
            ],
            'chart' => [
                'title' => 'ស្តុកតាមប្រភេទថ្នាំ',
                'label' => 'បរិមាណស្តុក',
                'labels' => $categoriesStock->pluck('name')->all(),
                'data' => $categoriesStock->map(fn ($row) => (int) $row->stock)->all(),
                'color' => '14, 165, 233',
            ],
            'recent' => [
                'title' => 'ថ្នាំស្តុកទាប',
                'rows' => $recent,
                'empty' => 'ថ្នាំទាំងអស់មានស្តុកគ្រប់គ្រាន់',
            ],
            'moduleUrl' => route('inventory.index'),
            'moduleLabel' => 'គ្រប់គ្រងស្តុក',
            'modulePermission' => 'medicines.view',
            'notice' => null,
        ];
    }

    private function batchDashboard(Carbon $today): array
    {
        $nearDays = Setting::getInt('near_expiry_days', 90);

        $recent = MedicineBatch::with('medicine:id,name')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (MedicineBatch $row) => [
                'title' => $row->batch_number,
                'meta' => trim(($row->medicine?->name ?? '') . ' • ' . ($row->expiration_date?->format('d/m/Y') ?? '')),
                'badge' => (string) $row->status,
                'tone' => $row->status === 'active' ? 'emerald' : 'slate',
                'url' => route('batches.index'),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('Batch សរុប', MedicineBatch::count(), 'Batch', 'purple', 'cube'),
                $this->card('Batch សកម្ម', MedicineBatch::where('status', 'active')->count(), 'Batch', 'emerald', 'check'),
                $this->card('ផុតកំណត់', MedicineBatch::where('remaining_quantity', '>', 0)->where('expiration_date', '<=', $today)->count(), 'Batch', 'rose', 'warning'),
                $this->card('ជិតផុតកំណត់', MedicineBatch::where('remaining_quantity', '>', 0)->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays($nearDays)])->count(), 'Batch', 'amber', 'clock'),
            ],
            'chart' => [
                'title' => 'Batch ទទួលចូល ៦ ខែចុងក្រោយ',
                'label' => 'Batch',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('medicine_batches', 'created_at'),
                'color' => '168, 85, 247',
            ],
            'recent' => [
                'title' => 'Batch ថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មាន Batch',
            ],
            'moduleUrl' => route('batches.index'),
            'moduleLabel' => 'គ្រប់គ្រងលេខ Batch',
            'modulePermission' => 'medicines.view',
            'notice' => null,
        ];
    }

    private function expiryDashboard(Carbon $today): array
    {
        $nearDays = Setting::getInt('near_expiry_days', 90);

        $labels = [];
        $data = [];

        for ($i = 0; $i < 6; $i++) {
            $month = Carbon::now()->startOfMonth()->addMonths($i);
            $labels[] = $month->format('M Y');
            $data[] = MedicineBatch::where('remaining_quantity', '>', 0)
                ->whereBetween('expiration_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->count();
        }

        $recent = MedicineBatch::with('medicine:id,name,unit')
            ->where('remaining_quantity', '>', 0)
            ->where('expiration_date', '<=', $today->copy()->addDays(min(60, $nearDays)))
            ->orderBy('expiration_date')
            ->limit(6)
            ->get()
            ->map(fn (MedicineBatch $row) => [
                'title' => $row->medicine?->name ?? $row->batch_number,
                'meta' => 'Batch: ' . $row->batch_number . ' • នៅសល់៖ ' . $row->remaining_quantity . ' ' . ($row->medicine?->unit ?? ''),
                'badge' => $row->expiration_date?->format('d/m/Y') ?? '',
                'tone' => $row->expiration_date && $row->expiration_date->isPast() ? 'rose' : 'amber',
                'url' => route('expiration.index'),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ផុតកំណត់រួច', MedicineBatch::where('remaining_quantity', '>', 0)->where('expiration_date', '<=', $today)->count(), 'Batch', 'rose', 'warning'),
                $this->card('ជិតផុតកំណត់', MedicineBatch::where('remaining_quantity', '>', 0)->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays($nearDays)])->count(), 'Batch', 'amber', 'clock'),
                $this->card('ក្នុង ៦០ ថ្ងៃ', MedicineBatch::where('remaining_quantity', '>', 0)->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays(60)])->count(), 'Batch', 'indigo', 'bolt'),
                $this->card('Batch មានស្តុក', MedicineBatch::where('remaining_quantity', '>', 0)->count(), 'Batch', 'sky', 'cube'),
            ],
            'chart' => [
                'title' => 'Batch ផុតកំណត់តាមខែ',
                'label' => 'Batch',
                'labels' => $labels,
                'data' => $data,
                'color' => '244, 63, 94',
            ],
            'recent' => [
                'title' => 'ថ្នាំជិតផុតកំណត់',
                'rows' => $recent,
                'empty' => 'មិនមានថ្នាំជិតផុតកំណត់',
            ],
            'moduleUrl' => route('expiration.index'),
            'moduleLabel' => 'ថ្ងៃផុតកំណត់',
            'modulePermission' => 'medicines.view',
            'notice' => null,
        ];
    }

    private function supplierDashboard(Carbon $today): array
    {
        $topSuppliers = DB::table('medicine_batches')
            ->join('suppliers', 'suppliers.id', '=', 'medicine_batches.supplier_id')
            ->where('medicine_batches.remaining_quantity', '>', 0)
            ->selectRaw('suppliers.name as name, SUM(medicine_batches.remaining_quantity) as stock')
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderByDesc('stock')
            ->limit(6)
            ->get();

        $recent = Supplier::latest('id')
            ->limit(6)
            ->get()
            ->map(fn (Supplier $row) => [
                'title' => $row->name,
                'meta' => trim(($row->code ?? '') . ' • ' . ($row->phone ?? '')),
                'badge' => $row->status === 'active' ? 'សកម្ម' : 'អសកម្ម',
                'tone' => $row->status === 'active' ? 'emerald' : 'slate',
                'url' => route('suppliers.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('អ្នកផ្គត់ផ្គង់សរុប', Supplier::count(), 'ក្រុមហ៊ុន', 'amber', 'users'),
                $this->card('សកម្ម', Supplier::where('status', 'active')->count(), 'ក្រុមហ៊ុន', 'emerald', 'check'),
                $this->card('អសកម្ម', Supplier::where('status', '!=', 'active')->count(), 'ក្រុមហ៊ុន', 'slate', 'ban'),
                $this->card('មាន Batch', DB::table('medicine_batches')->whereNotNull('supplier_id')->distinct()->count('supplier_id'), 'ក្រុមហ៊ុន', 'sky', 'cube'),
            ],
            'chart' => [
                'title' => 'ស្តុកតាមអ្នកផ្គត់ផ្គង់ (កំពូល ៦)',
                'label' => 'បរិមាណស្តុក',
                'labels' => $topSuppliers->pluck('name')->all(),
                'data' => $topSuppliers->map(fn ($row) => (int) $row->stock)->all(),
                'color' => '245, 158, 11',
            ],
            'recent' => [
                'title' => 'អ្នកផ្គត់ផ្គង់ថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានអ្នកផ្គត់ផ្គង់',
            ],
            'moduleUrl' => route('suppliers.index'),
            'moduleLabel' => 'អ្នកផ្គត់ផ្គង់',
            'modulePermission' => 'suppliers.manage',
            'notice' => null,
        ];
    }

    private function adjustmentDashboard(Carbon $today): array
    {
        $recent = StockAdjustment::latest('adjustment_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockAdjustment $row) => [
                'title' => $row->adjustment_number,
                'meta' => trim(($row->adjustment_date?->format('d/m/Y') ?? '') . ' • ' . ($row->reason ?? '')),
                'badge' => $row->status_badge['text'] ?? (string) $row->status,
                'tone' => $row->status === 'approved' ? 'emerald' : ($row->status === 'rejected' ? 'rose' : 'amber'),
                'url' => route('adjustments.show', $row),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ការកែតម្រូវសរុប', StockAdjustment::count(), 'ដង', 'amber', 'scale'),
                $this->card('រង់ចាំអនុម័ត', StockAdjustment::where('status', 'pending')->count(), 'ដង', 'indigo', 'clock'),
                $this->card('អនុម័តរួច', StockAdjustment::where('status', 'approved')->count(), 'ដង', 'emerald', 'check'),
                $this->card('បដិសេធ', StockAdjustment::where('status', 'rejected')->count(), 'ដង', 'rose', 'x-circle'),
            ],
            'chart' => [
                'title' => 'ការកែតម្រូវស្តុក ៦ ខែចុងក្រោយ',
                'label' => 'ការកែតម្រូវ',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_adjustments', 'adjustment_date'),
                'color' => '245, 158, 11',
            ],
            'recent' => [
                'title' => 'ការកែតម្រូវថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានការកែតម្រូវស្តុក',
            ],
            'moduleUrl' => route('adjustments.index'),
            'moduleLabel' => 'កែតម្រូវស្តុក',
            'modulePermission' => 'stock.adjust',
            'notice' => null,
        ];
    }

    private function movementDashboard(Carbon $today): array
    {
        $recent = StockMovement::with(['medicine:id,name', 'user:id,name'])
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockMovement $row) => [
                'title' => $row->medicine?->name ?? $row->reference_number,
                'meta' => trim(($row->movement_date?->format('d/m/Y') ?? '') . ' • ' . ($row->reference_number ?? '') . ' • ' . ($row->user?->name ?? '')),
                'badge' => $row->type_badge['text'] ?? (string) $row->type,
                'tone' => $row->quantity > 0 ? 'emerald' : 'blue',
                'url' => route('movements.index'),
            ])
            ->all();

        return [
            'cards' => [
                $this->card('ចលនាសរុប', StockMovement::count(), 'ដង', 'indigo', 'clock'),
                $this->card('ចលនាថ្ងៃនេះ', StockMovement::whereDate('movement_date', $today)->count(), 'ដង', 'sky', 'bolt'),
                $this->card('ចូលស្តុក', (int) StockMovement::where('quantity', '>', 0)->sum('quantity'), 'ឯកតា', 'emerald', 'download'),
                $this->card('ចេញពីស្តុក', (int) abs(StockMovement::where('quantity', '<', 0)->sum('quantity')), 'ឯកតា', 'rose', 'upload'),
            ],
            'chart' => [
                'title' => 'ចលនាស្តុក ៦ ខែចុងក្រោយ',
                'label' => 'ចលនា',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_movements', 'movement_date'),
                'color' => '99, 102, 241',
            ],
            'recent' => [
                'title' => 'ចលនាស្តុកថ្មីៗ',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានចលនាស្តុក',
            ],
            'moduleUrl' => route('movements.index'),
            'moduleLabel' => 'ប្រវត្តិចលនាស្តុក',
            'modulePermission' => 'medicines.view',
            'notice' => null,
        ];
    }

    /**
     * Fallback for a department that owns no module (for example a legacy
     * hospital department). Only the records of its own users are shown.
     */
    private function genericDepartmentDashboard(Department $department, Carbon $today): array
    {
        $userIds = User::where('department_id', $department->id)->pluck('id')->all();

        $receivings = StockReceiving::with('supplier:id,name')
            ->whereIn('received_by', $userIds)
            ->latest('receiving_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockReceiving $row) => [
                'title' => $row->receiving_number,
                'meta' => trim(($row->receiving_date?->format('d/m/Y') ?? '') . ' • ' . ($row->supplier?->name ?? '')),
                'badge' => 'ទទួលចូល',
                'tone' => 'emerald',
                'url' => route('receivings.show', $row),
            ]);

        $issuings = StockIssuing::whereIn('issued_by', $userIds)
            ->latest('issuing_date')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (StockIssuing $row) => [
                'title' => $row->issuing_number,
                'meta' => trim(($row->issuing_date?->format('d/m/Y') ?? '') . ' • ' . ($row->receiving_department ?? '')),
                'badge' => 'បញ្ចេញ',
                'tone' => 'blue',
                'url' => route('issuings.show', $row),
            ]);

        $recent = $receivings->concat($issuings)->take(6)->values()->all();

        return [
            'cards' => [
                $this->card('ទទួលចូល', StockReceiving::whereIn('received_by', $userIds)->count(), 'ប័ណ្ណ', 'emerald', 'download'),
                $this->card('បញ្ចេញថ្នាំ', StockIssuing::whereIn('issued_by', $userIds)->count(), 'ប័ណ្ណ', 'blue', 'upload'),
                $this->card('សំណើសុំថ្នាំ', MedicineRequest::whereIn('requested_by', $userIds)->count(), 'សំណើ', 'indigo', 'clipboard-list'),
                $this->card('ចលនាស្តុក', StockMovement::whereIn('user_id', $userIds)->count(), 'ដង', 'slate', 'clock'),
            ],
            'chart' => [
                'title' => 'បញ្ចេញថ្នាំ ៦ ខែចុងក្រោយ',
                'label' => 'ប័ណ្ណបញ្ចេញថ្នាំ',
                'labels' => $this->monthLabels(),
                'data' => $this->monthlyCounts('stock_issuings', 'issuing_date', fn ($q) => $q->whereIn('issued_by', $userIds)),
                'color' => '37, 99, 235',
            ],
            'recent' => [
                'title' => 'សកម្មភាពថ្មីៗរបស់ផ្នែក',
                'rows' => $recent,
                'empty' => 'មិនទាន់មានសកម្មភាព',
            ],
            'moduleUrl' => null,
            'moduleLabel' => null,
            'modulePermission' => null,
            'notice' => null,
        ];
    }
}
