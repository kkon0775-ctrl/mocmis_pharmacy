<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\StockIssuingItem;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;

        $baseQuery = Medicine::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $baseQuery->where(function ($q) use ($search, $warehouseId) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhereHas('batches', function ($bq) use ($search, $warehouseId) {
                      $bq->where('batch_number', 'like', "%{$search}%");
                      if ($warehouseId) {
                          $bq->where('warehouse_id', $warehouseId);
                      }
                  });
            });
        }

        if ($request->filled('category_id')) {
            $baseQuery->where('category_id', $request->category_id);
        }

        if ($request->filled('stock_status')) {
            $baseQuery->filterByStockStatus((string) $request->stock_status, $warehouseId);
        }

        // Compute KPI summary counts and physical stock units in one SQL aggregate query
        $expr = Medicine::stockSqlExpressions($warehouseId);
        $availBindings = $warehouseId ? [$expr['today'], $warehouseId] : [$expr['today']];
        $physBindings = $warehouseId ? [$warehouseId] : [];
        $summaryBindings = [
            ...$availBindings, $expr['defaultMin'],
            ...$availBindings, ...$availBindings, $expr['defaultMin'],
            ...$availBindings,
            ...$physBindings,
        ];

        $summary = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total_items,
                COALESCE(SUM(CASE WHEN {$expr['availSub']} > {$expr['effMinExpr']} THEN 1 ELSE 0 END), 0) as in_stock_count,
                COALESCE(SUM(CASE WHEN {$expr['availSub']} > 0 AND {$expr['availSub']} <= {$expr['effMinExpr']} THEN 1 ELSE 0 END), 0) as low_stock_count,
                COALESCE(SUM(CASE WHEN {$expr['availSub']} <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count,
                COALESCE(SUM({$expr['physSub']}), 0) as total_stock_units
            ", $summaryBindings)
            ->first();

        $totalItems = (int) ($summary->total_items ?? 0);
        $inStockCount = (int) ($summary->in_stock_count ?? 0);
        $lowStockCount = (int) ($summary->low_stock_count ?? 0);
        $outOfStockCount = (int) ($summary->out_of_stock_count ?? 0);
        $totalStockUnits = (int) ($summary->total_stock_units ?? 0);

        // Database-level pagination (loads only 15 rows + their batches into memory)
        $medicines = (clone $baseQuery)
            ->with(['category', 'batches' => function ($q) use ($warehouseId) {
                if ($warehouseId) {
                    $q->where('warehouse_id', $warehouseId);
                }
                $q->orderBy('expiration_date', 'asc');
            }])
            ->orderBy('name', 'asc')
            ->paginate(15)
            ->withQueryString();

        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get();
        $warehouses = Warehouse::active()->orderedForSelection()->get();

        // Scope issued totals strictly to the paginated medicines and selected warehouse
        $pageMedIds = $medicines->pluck('id')->all();
        $issuedMap = empty($pageMedIds)
            ? collect()
            : StockIssuingItem::selectRaw('medicine_id, SUM(quantity) as total_issued')
                ->whereIn('medicine_id', $pageMedIds)
                ->whereHas('issuing', function ($q) use ($warehouseId) {
                    $q->where('status', '!=', 'cancelled');
                    if ($warehouseId) {
                        $q->where('warehouse_id', $warehouseId);
                    }
                })
                ->groupBy('medicine_id')
                ->pluck('total_issued', 'medicine_id');

        return view('inventory.index', compact(
            'medicines',
            'categories',
            'warehouses',
            'warehouseId',
            'issuedMap',
            'totalItems',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount',
            'totalStockUnits'
        ));
    }
}
