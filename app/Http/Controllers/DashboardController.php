<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineRequest;
use App\Models\Setting;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // An employee sees dashboard data scoped to the approved department.
        // Admin and super admin keep the full view.
        $user = Auth::user();
        $department = ($user && !$user->hasFullDepartmentAccess() && $user->hasApprovedDepartment())
            ? $user->department
            : null;

        $data = Cache::remember(
            'dashboard.payload.' . ($department?->id ?? 'all'),
            now()->addSeconds(30),
            fn () => $this->buildDashboardPayload($department)
        );

        // Keep the Eloquent model out of the cache payload.
        return view('dashboard', $data + ['dashboardDepartment' => $department]);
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
}
