<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineRequest;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceivingItem;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $reportType = $request->input('type', 'current_stock');
        $defaultFrom = $reportType === 'daily_summary'
            ? Carbon::today()->toDateString()
            : Carbon::today()->startOfMonth()->toDateString();

        $fromDate = $request->input('from_date', $defaultFrom);
        $toDate = $request->input('to_date', Carbon::today()->toDateString());
        $categoryId = $request->input('category_id');
        $supplierId = $request->input('supplier_id');
        $medicineId = $request->input('medicine_id');
        $warehouseId = $request->input('warehouse_id');
        $department = $request->input('department');
        $search = trim((string) $request->input('search', ''));

        // Department lock: never trust a department from the browser request.
        $user = $request->user();
        if ($user && !$user->hasFullDepartmentAccess()) {
            $ownDepartment = $user->hasApprovedDepartment() ? $user->department : null;

            // Staff may read only issuing reports, and only for their own
            // department. All other report types expose system-wide data.
            if ($reportType !== 'issuing' || $ownDepartment === null) {
                abort(403, 'You do not have permission to access these reports.');
            }

            if (is_string($department) && $department !== '' && $department !== $ownDepartment->name) {
                abort(403, 'You do not have permission to access this department.');
            }

            $department = $ownDepartment->name;
        }
        $perPage = 50;

        $isCsv = $request->input('export') === 'csv';
        $isPrint = $request->input('print') === 'true';

        if ($isCsv) {
            return $this->exportCsv($reportType, $fromDate, $toDate, $categoryId, $supplierId, $medicineId, $warehouseId, $department, $search);
        }

        $query = $this->buildReportQuery($reportType, $fromDate, $toDate, $categoryId, $supplierId, $medicineId, $warehouseId, $department, $search);
        $summaryTotals = null;

        if ($query !== null) {
            $data = $isPrint
                ? $query->get()
                : $query->paginate($perPage)->withQueryString();
        } else {
            $collection = $this->computeCollectionReport($reportType, $fromDate, $toDate, $categoryId, $supplierId, $medicineId, $warehouseId, $department, $search);

            if ($reportType === 'monthly_balance') {
                $summaryTotals = [
                    'opening_stock' => (int) $collection->sum('opening_stock'),
                    'total_in'      => (int) $collection->sum('total_in'),
                    'total_out'     => (int) $collection->sum('total_out'),
                    'closing_stock' => (int) $collection->sum('closing_stock'),
                ];
            }

            if ($isPrint) {
                $data = $collection;
            } else {
                $page = max(1, (int) $request->input('page', 1));
                $data = new LengthAwarePaginator(
                    $collection->forPage($page, $perPage)->values(),
                    $collection->count(),
                    $perPage,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );
            }
        }

        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get(['id', 'name']);
        $suppliers = Supplier::active()->orderBy('name', 'asc')->get(['id', 'name']);

        if ($isPrint) {
            return view('reports.print', compact(
                'reportType', 'data', 'fromDate', 'toDate', 'categories', 'suppliers', 'summaryTotals'
            ));
        }

        $allMedicines = Medicine::active()->orderBy('name', 'asc')->get(['id', 'code', 'name']);

        return view('reports.index', compact(
            'reportType', 'data', 'fromDate', 'toDate', 'categoryId', 'supplierId', 'medicineId', 'search',
            'categories', 'suppliers', 'allMedicines', 'summaryTotals'
        ));
    }

    private function buildReportQuery($type, $from, $to, $catId, $supId, $medId, $whId, $dept, $search): ?Builder
    {
        $today = Carbon::today();

        switch ($type) {
            case 'current_stock':
            case 'inventory':
                $query = Medicine::with(['category', 'batches' => fn ($q) => $q->where('status', 'active')->where('remaining_quantity', '>', 0)]);
                if ($catId) {
                    $query->where('category_id', $catId);
                }
                if ($search) {
                    $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                }
                return $query->orderBy('name', 'asc')->orderBy('id', 'asc');

            case 'low_stock':
                $query = Medicine::with(['category', 'batches'])->filterByStockStatus('low_stock');
                if ($catId) {
                    $query->where('category_id', $catId);
                }
                if ($search) {
                    $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                }
                return $query->orderBy('name', 'asc')->orderBy('id', 'asc');

            case 'out_of_stock':
                $query = Medicine::with(['category', 'batches'])->filterByStockStatus('out_of_stock');
                if ($catId) {
                    $query->where('category_id', $catId);
                }
                if ($search) {
                    $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                }
                return $query->orderBy('name', 'asc')->orderBy('id', 'asc');

            case 'expired':
                $query = MedicineBatch::with(['medicine.category', 'supplier'])
                    ->where('remaining_quantity', '>', 0)
                    ->where('expiration_date', '<=', $today);
                if ($whId) {
                    $query->where('warehouse_id', $whId);
                }
                if ($search) {
                    $query->where('batch_number', 'like', "%{$search}%");
                }
                return $query->orderBy('expiration_date', 'asc')->orderBy('id', 'asc');

            case 'near_expiration':
                $nearDays = Setting::getInt('near_expiry_days', 90);
                $query = MedicineBatch::with(['medicine.category', 'supplier'])
                    ->where('remaining_quantity', '>', 0)
                    ->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays($nearDays)]);
                if ($whId) {
                    $query->where('warehouse_id', $whId);
                }
                if ($search) {
                    $query->where('batch_number', 'like', "%{$search}%");
                }
                return $query->orderBy('expiration_date', 'asc')->orderBy('id', 'asc');

            case 'receiving':
                $query = StockReceivingItem::with(['receiving.supplier', 'receiving.receiver', 'medicine'])
                    ->whereHas('receiving', function ($q) use ($from, $to, $supId, $whId) {
                        $q->whereDate('receiving_date', '>=', $from)
                          ->whereDate('receiving_date', '<=', $to)
                          ->where('status', '!=', 'cancelled')
                          ->where('verification_status', 'verified');
                        if ($supId) {
                            $q->where('supplier_id', $supId);
                        }
                        if ($whId) {
                            $q->where('warehouse_id', $whId);
                        }
                    });
                if ($medId) {
                    $query->where('medicine_id', $medId);
                }
                return $query->latest('id');

            case 'issuing':
                $query = StockIssuingItem::with(['issuing.issuer', 'medicine', 'batch'])
                    ->whereHas('issuing', function ($q) use ($from, $to, $whId, $dept) {
                        $q->whereDate('issuing_date', '>=', $from)
                          ->whereDate('issuing_date', '<=', $to)
                          ->where('status', '!=', 'cancelled')
                          ->where('approval_status', 'approved');
                        if ($whId) {
                            $q->where('warehouse_id', $whId);
                        }
                        if ($dept) {
                            $q->where('receiving_department', $dept);
                        }
                    });
                if ($medId) {
                    $query->where('medicine_id', $medId);
                }
                return $query->latest('id');

            case 'movements':
                $query = StockMovement::with(['medicine', 'batch', 'user', 'warehouse'])
                    ->whereDate('movement_date', '>=', $from)
                    ->whereDate('movement_date', '<=', $to);
                if ($medId) {
                    $query->where('medicine_id', $medId);
                }
                if ($whId) {
                    $query->where('warehouse_id', $whId);
                }
                return $query->latest('id');

            case 'requests':
                $query = MedicineRequest::with(['warehouse', 'requester', 'approver', 'items.medicine'])
                    ->whereDate('request_date', '>=', $from)
                    ->whereDate('request_date', '<=', $to);
                if ($whId) {
                    $query->where('warehouse_id', $whId);
                }
                if ($search) {
                    $query->where(fn ($q) => $q->where('request_number', 'like', "%{$search}%")->orWhere('period_label', 'like', "%{$search}%"));
                }
                return $query->latest('request_date')->latest('id');

            case 'transfers':
                $query = StockTransfer::with(['sourceWarehouse', 'destinationWarehouse', 'requester', 'approvals', 'items.medicine'])
                    ->whereDate('transfer_date', '>=', $from)
                    ->whereDate('transfer_date', '<=', $to);
                if ($whId) {
                    $query->where(fn ($q) => $q->where('source_warehouse_id', $whId)->orWhere('destination_warehouse_id', $whId));
                }
                if ($search) {
                    $query->where('transfer_number', 'like', "%{$search}%");
                }
                return $query->latest('transfer_date')->latest('id');

            case 'suppliers':
                return Supplier::withCount('receivings', 'batches')->orderBy('name', 'asc')->orderBy('id', 'asc');

            case 'adjustments':
                return StockAdjustment::with(['adjuster', 'authorizer', 'items.medicine', 'items.batch'])
                    ->whereDate('adjustment_date', '>=', $from)
                    ->whereDate('adjustment_date', '<=', $to)
                    ->latest('id');

            default:
                return null;
        }
    }

    private function computeCollectionReport($type, $from, $to, $catId, $supId, $medId, $whId, $dept, $search): Collection
    {
        switch ($type) {
            case 'daily_summary':
                $movQuery = StockMovement::with(['medicine'])
                    ->whereDate('movement_date', '>=', $from)
                    ->whereDate('movement_date', '<=', $to);
                if ($medId) {
                    $movQuery->where('medicine_id', $medId);
                }
                if ($whId) {
                    $movQuery->where('warehouse_id', $whId);
                }
                if ($search) {
                    $movQuery->whereHas('medicine', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                }

                return $movQuery->get()
                    ->groupBy(fn ($m) => ($m->movement_date?->toDateString() ?? '') . '_' . $m->medicine_id)
                    ->map(function ($group) {
                        $first = $group->first();
                        $med = $first->medicine;
                        return (object) [
                            'date'          => $first->movement_date?->format('d/m/Y') ?? '-',
                            'code'          => $med?->code ?? '-',
                            'name'          => $med?->name ?? '-',
                            'unit'          => $med?->unit ?? '-',
                            'received_qty'  => (int) $group->where('type', 'RECEIVING')->sum(fn ($x) => abs($x->quantity)),
                            'issued_qty'    => (int) $group->where('type', 'ISSUING')->sum(fn ($x) => abs($x->quantity)),
                            'transfer_qty'  => (int) $group->whereIn('type', ['TRANSFER_IN', 'TRANSFER_OUT'])->sum(fn ($x) => abs($x->quantity)) / 2,
                            'adjusted_net'  => (int) $group->whereIn('type', ['ADJUSTMENT_IN', 'ADJUSTMENT_OUT'])->sum('quantity'),
                            'closing_stock' => (int) ($group->sortByDesc('id')->first()?->current_stock ?? ($med?->total_stock ?? 0)),
                        ];
                    })
                    ->values();

            case 'slow_moving':
                $slowDays = Setting::getInt('slow_moving_days', 90);
                $sinceDate = Carbon::today()->subDays($slowDays);

                $issuedMap = StockIssuingItem::selectRaw('medicine_id, SUM(quantity) as total_issued')
                    ->whereHas('issuing', fn ($q) => $q->where('status', '!=', 'cancelled')->where('approval_status', 'approved')->whereDate('issuing_date', '>=', $sinceDate))
                    ->groupBy('medicine_id')
                    ->pluck('total_issued', 'medicine_id');

                $lastMovements = StockMovement::selectRaw('medicine_id, MAX(movement_date) as last_date')
                    ->groupBy('medicine_id')
                    ->pluck('last_date', 'medicine_id');

                $medQuery = Medicine::active()->with(['category', 'batches' => fn ($q) => $q->where('remaining_quantity', '>', 0)]);
                if ($catId) {
                    $medQuery->where('category_id', $catId);
                }
                if ($search) {
                    $medQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                }

                return $medQuery->get()
                    ->filter(fn ($m) => $m->total_stock > 0 && (int) ($issuedMap[$m->id] ?? 0) === 0)
                    ->map(function ($m) use ($issuedMap, $lastMovements, $slowDays) {
                        return (object) [
                            'code'               => $m->code,
                            'name'               => $m->name,
                            'category_name'      => $m->category?->name ?? '-',
                            'unit'               => $m->unit,
                            'total_stock'        => $m->total_stock,
                            'issued_recent'      => (int) ($issuedMap[$m->id] ?? 0),
                            'last_movement_date' => $lastMovements[$m->id] ?? '-',
                            'window_days'        => $slowDays,
                        ];
                    })
                    ->sortByDesc('total_stock')
                    ->values();

            case 'damaged_quality':
                $adjItems = StockAdjustmentItem::with(['adjustment.adjuster', 'medicine', 'batch'])
                    ->whereHas('adjustment', function ($q) use ($from, $to) {
                        $q->whereIn('reason', ['damaged', 'expired', 'loss'])
                          ->where('status', 'approved')
                          ->whereDate('adjustment_date', '>=', $from)
                          ->whereDate('adjustment_date', '<=', $to);
                    });
                if ($medId) {
                    $adjItems->where('medicine_id', $medId);
                }

                $rows = $adjItems->latest('id')->get()->map(function ($item) {
                    return (object) [
                        'date'          => $item->adjustment?->adjustment_date?->format('d/m/Y') ?? '-',
                        'reference'     => $item->adjustment?->adjustment_number ?? '-',
                        'source'        => 'adjustment',
                        'medicine_code' => $item->medicine?->code ?? '-',
                        'medicine_name' => $item->medicine?->name ?? '-',
                        'batch_number'  => $item->batch?->batch_number ?? '-',
                        'quantity'      => abs($item->difference_quantity),
                        'unit'          => $item->medicine?->unit ?? '',
                        'issue_label'   => $item->adjustment?->reason_label ?? 'ខូចគុណភាព',
                        'actor'         => $item->adjustment?->adjuster?->name ?? '-',
                    ];
                });

                $quarantined = MedicineBatch::with(['medicine', 'supplier'])
                    ->where('status', 'quarantined')
                    ->where('remaining_quantity', '>', 0);
                if ($medId) {
                    $quarantined->where('medicine_id', $medId);
                }
                if ($whId) {
                    $quarantined->where('warehouse_id', $whId);
                }

                $qRows = $quarantined->get()->map(function ($b) {
                    return (object) [
                        'date'          => $b->updated_at?->format('d/m/Y') ?? '-',
                        'reference'     => 'QUARANTINE-' . $b->batch_number,
                        'source'        => 'quarantine',
                        'medicine_code' => $b->medicine?->code ?? '-',
                        'medicine_name' => $b->medicine?->name ?? '-',
                        'batch_number'  => $b->batch_number,
                        'quantity'      => $b->remaining_quantity,
                        'unit'          => $b->medicine?->unit ?? '',
                        'issue_label'   => 'ផ្អាកប្រើប្រាស់ / បញ្ហាគុណភាព (Quarantined)',
                        'actor'         => $b->supplier?->name ?? '-',
                    ];
                });

                return $rows->concat($qRows)->values();

            case 'monthly_balance':
                $medQuery = Medicine::with(['category', 'batches' => fn ($q) => $q->where('status', 'active')->where('remaining_quantity', '>', 0)]);
                if ($catId) {
                    $medQuery->where('category_id', $catId);
                }
                if ($search) {
                    $medQuery->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                          ->orWhere('code', 'like', "%{$search}%");
                    });
                }
                $medicines = $medQuery->orderBy('name', 'asc')->get();

                $periodMovements = StockMovement::selectRaw("
                        medicine_id,
                        SUM(CASE WHEN type IN ('RECEIVING', 'ADJUSTMENT_IN') THEN ABS(quantity) ELSE 0 END) as total_in,
                        SUM(CASE WHEN type IN ('ISSUING', 'ADJUSTMENT_OUT') THEN ABS(quantity) ELSE 0 END) as total_out
                    ")
                    ->whereDate('movement_date', '>=', $from)
                    ->whereDate('movement_date', '<=', $to)
                    ->groupBy('medicine_id')
                    ->get()
                    ->keyBy('medicine_id');

                $afterMovements = StockMovement::selectRaw("
                        medicine_id,
                        SUM(CASE WHEN type IN ('RECEIVING', 'ADJUSTMENT_IN') THEN ABS(quantity) WHEN type IN ('ISSUING', 'ADJUSTMENT_OUT') THEN -ABS(quantity) ELSE 0 END) as net_after
                    ")
                    ->whereDate('movement_date', '>', $to)
                    ->groupBy('medicine_id')
                    ->get()
                    ->keyBy('medicine_id');

                return $medicines->map(function ($med) use ($periodMovements, $afterMovements) {
                    $p = $periodMovements->get($med->id);
                    $a = $afterMovements->get($med->id);
                    $totalIn = (int) ($p->total_in ?? 0);
                    $totalOut = (int) ($p->total_out ?? 0);
                    $netAfter = (int) ($a->net_after ?? 0);

                    $closing = max(0, (int) $med->total_stock - $netAfter);
                    $opening = max(0, $closing - $totalIn + $totalOut);

                    return (object) [
                        'code' => $med->code,
                        'name' => $med->name,
                        'category_name' => $med->category?->name ?? '-',
                        'unit' => $med->unit,
                        'opening_stock' => $opening,
                        'total_in' => $totalIn,
                        'total_out' => $totalOut,
                        'closing_stock' => $closing,
                    ];
                });

            default:
                return collect([]);
        }
    }

    /**
     * Neutralize spreadsheet formula triggers (=, +, -, @, TAB, CR) while keeping
     * legitimate numeric quantities, formatted prices, and Khmer/normal text intact.
     */
    public static function sanitizeCsvCell(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str === '') {
            return $str;
        }

        // Preserve legitimate numeric strings (e.g. "-10", "1,250.00") without altering numbers
        if (preg_match('/^-?\d+(?:,\d{3})*(?:\.\d+)?$/', $str) === 1) {
            return $str;
        }

        if (preg_match('/^(?:[\t\r]| *[=+\-@])/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    private function writeCsvRow($handle, array $row): void
    {
        fputcsv($handle, array_map([self::class, 'sanitizeCsvCell'], $row));
    }

    private function exportCsv($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search)
    {
        $fileName = 'OMCMIS_Report_' . $reportType . '_' . date('Ymd_His') . '.csv';

        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF");

        $query = $this->buildReportQuery($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search);
        $idx = 0;

        if (in_array($reportType, ['current_stock', 'inventory', 'low_stock', 'out_of_stock'])) {
            $this->writeCsvRow($file, ['ល.រ', 'កូដថ្នាំ', 'ឈ្មោះថ្នាំ', 'ប្រភេទថ្នាំ', 'ទម្រង់', 'កម្រិត', 'ឯកតា', 'កម្រិតអប្បបរមា', 'ស្តុកបច្ចុប្បន្ន', 'ស្ថានភាព']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $m) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $m->code, $m->name, $m->category?->name ?? 'N/A', $m->dosage_form,
                        $m->strength, $m->unit, $m->min_stock_level, $m->total_stock, $m->stock_status_label,
                    ]);
                }
            });
        } elseif ($reportType === 'daily_summary') {
            $data = $this->computeCollectionReport($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search);
            $this->writeCsvRow($file, ['ល.រ', 'កាលបរិច្ឆេទ', 'កូដថ្នាំ', 'ឈ្មោះថ្នាំ', 'ឯកតា', 'ទទួលចូល (+)', 'បញ្ចេញ (-)', 'ផ្ទេរឃ្លាំង', 'កែតម្រូវសុទ្ធ', 'ស្តុកចុងគ្រា']);
            foreach ($data as $i => $r) {
                $this->writeCsvRow($file, [
                    $i + 1, $r->date, $r->code, $r->name, $r->unit,
                    $r->received_qty, $r->issued_qty, $r->transfer_qty, $r->adjusted_net, $r->closing_stock,
                ]);
            }
        } elseif ($reportType === 'requests') {
            $this->writeCsvRow($file, ['ល.រ', 'លេខសំណើ', 'កាលបរិច្ឆេទ', 'ប្រភេទសំណើ', 'គ្រា/ត្រីមាស', 'ឃ្លាំង/ផ្នែក', 'ចំនួនមុខថ្នាំ', 'ស្ថានភាព', 'អ្នកស្នើ', 'អ្នកអនុម័ត']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $req) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $req->request_number, $req->request_date?->format('d/m/Y') ?? '', $req->type_label,
                        $req->period_label ?? '', $req->warehouse?->name ?? ($req->department_name ?? ''),
                        $req->items->count(), $req->status_badge['text'] ?? $req->status,
                        $req->requester?->name ?? '', $req->approver?->name ?? '',
                    ]);
                }
            });
        } elseif ($reportType === 'transfers') {
            $this->writeCsvRow($file, ['ល.រ', 'លេខផ្ទេរ', 'កាលបរិច្ឆេទ', 'ឃ្លាំងប្រភព', 'ឃ្លាំងគោលដៅ', 'ចំនួនមុខថ្នាំ', 'ការអនុម័ត', 'ស្ថានភាព', 'អ្នកស្នើ']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $tr) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $tr->transfer_number, $tr->transfer_date?->format('d/m/Y') ?? '',
                        $tr->sourceWarehouse?->name ?? '', $tr->destinationWarehouse?->name ?? '',
                        $tr->items->count(), "{$tr->approved_count}/{$tr->required_approvals}",
                        $tr->status_badge['text'] ?? $tr->status, $tr->requester?->name ?? '',
                    ]);
                }
            });
        } elseif ($reportType === 'slow_moving') {
            $data = $this->computeCollectionReport($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search);
            $this->writeCsvRow($file, ['ល.រ', 'កូដថ្នាំ', 'ឈ្មោះថ្នាំ', 'ប្រភេទ', 'ឯកតា', 'ស្តុកនៅសល់', 'ចំនួនបញ្ចេញក្នុងគ្រា', 'កាលបរិច្ឆេទចលនាចុងក្រោយ']);
            foreach ($data as $i => $sm) {
                $this->writeCsvRow($file, [
                    $i + 1, $sm->code, $sm->name, $sm->category_name, $sm->unit,
                    $sm->total_stock, $sm->issued_recent, $sm->last_movement_date,
                ]);
            }
        } elseif ($reportType === 'damaged_quality') {
            $data = $this->computeCollectionReport($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search);
            $this->writeCsvRow($file, ['ល.រ', 'កាលបរិច្ឆេទ', 'លេខយោង', 'កូដថ្នាំ', 'ឈ្មោះថ្នាំ', 'លេខ Batch', 'បរិមាណ', 'ឯកតា', 'មូលហេតុ/ស្ថានភាព', 'អ្នកកត់ត្រា/ប្រភព']);
            foreach ($data as $i => $dq) {
                $this->writeCsvRow($file, [
                    $i + 1, $dq->date, $dq->reference, $dq->medicine_code, $dq->medicine_name,
                    $dq->batch_number, $dq->quantity, $dq->unit, $dq->issue_label, $dq->actor,
                ]);
            }
        } elseif ($reportType === 'receiving') {
            $this->writeCsvRow($file, ['ល.រ', 'លេខប័ណ្ណ', 'កាលបរិច្ឆេទ', 'អ្នកផ្គត់ផ្គង់', 'ឈ្មោះថ្នាំ', 'លេខ Batch', 'ថ្ងៃផុតកំណត់', 'ចំនួន', 'តម្លៃឯកតា ($)', 'សរុប ($)', 'អ្នកទទួល']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $item) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $item->receiving?->receiving_number ?? '', $item->receiving?->receiving_date?->format('d/m/Y') ?? '',
                        $item->receiving?->supplier?->name ?? '', $item->medicine?->name ?? '', $item->batch_number,
                        $item->expiration_date?->format('d/m/Y') ?? '', $item->quantity,
                        number_format((float) $item->unit_price, 2), number_format((float) $item->total_price, 2),
                        $item->receiving?->receiver?->name ?? '',
                    ]);
                }
            });
        } elseif ($reportType === 'issuing') {
            $this->writeCsvRow($file, ['ល.រ', 'លេខប័ណ្ណ', 'កាលបរិច្ឆេទ', 'ផ្នែកទទួល', 'ឈ្មោះថ្នាំ', 'លេខ Batch', 'ចំនួន', 'តម្លៃឯកតា ($)', 'អ្នកបញ្ចេញ']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $item) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $item->issuing?->issuing_number ?? '', $item->issuing?->issuing_date?->format('d/m/Y') ?? '',
                        $item->issuing?->receiving_department ?? '', $item->medicine?->name ?? '', $item->batch?->batch_number ?? '',
                        $item->quantity, number_format((float) ($item->unit_price ?? 0), 2), $item->issuing?->issuer?->name ?? '',
                    ]);
                }
            });
        } elseif (in_array($reportType, ['expired', 'near_expiration'])) {
            $this->writeCsvRow($file, ['ល.រ', 'លេខ Batch', 'ឈ្មោះថ្នាំ', 'អ្នកផ្គត់ផ្គង់', 'ថ្ងៃផុតកំណត់', 'ស្តុកនៅសល់', 'ឯកតា', 'ស្ថានភាព']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $b) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $b->batch_number, $b->medicine?->name ?? '', $b->supplier?->name ?? '',
                        $b->expiration_date?->format('d/m/Y') ?? '', $b->remaining_quantity,
                        $b->medicine?->unit ?? '', $b->expiration_badge['text'] ?? '',
                    ]);
                }
            });
        } elseif ($reportType === 'movements') {
            $this->writeCsvRow($file, ['ល.រ', 'កាលបរិច្ឆេទ', 'លេខយោង', 'ប្រភេទ', 'ឈ្មោះថ្នាំ', 'លេខ Batch', 'បរិមាណចលនា', 'ស្តុកមុន', 'ស្តុកបច្ចុប្បន្ន', 'អ្នកអនុវត្ត']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $m) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $m->movement_date?->format('d/m/Y') ?? '', $m->reference_number,
                        $m->type_label ?? $m->type, $m->medicine?->name ?? '', $m->batch?->batch_number ?? '',
                        $m->quantity, $m->previous_stock, $m->current_stock, $m->user?->name ?? 'System',
                    ]);
                }
            });
        } elseif ($reportType === 'suppliers') {
            $this->writeCsvRow($file, ['ល.រ', 'កូដ', 'ឈ្មោះអ្នកផ្គត់ផ្គង់', 'អ្នកទំនាក់ទំនង', 'ទូរស័ព្ទ', 'អ៊ីមែល', 'ប័ណ្ណនាំចូល', 'ចំនួន Batch', 'ស្ថានភាព']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $sup) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $sup->code, $sup->name, $sup->contact_person ?? '', $sup->phone ?? '',
                        $sup->email ?? '', $sup->receivings_count ?? 0, $sup->batches_count ?? 0,
                        $sup->status === 'active' ? 'សកម្ម' : 'អសកម្ម',
                    ]);
                }
            });
        } elseif ($reportType === 'adjustments') {
            $this->writeCsvRow($file, ['ល.រ', 'កាលបរិច្ឆេទ', 'លេខប័ណ្ណកែតម្រូវ', 'មូលហេតុ', 'ចំនួនមុខថ្នាំ', 'អ្នករៀបចំ', 'អ្នកអនុម័ត']);
            $query->chunk(200, function ($chunk) use ($file, &$idx) {
                foreach ($chunk as $adj) {
                    $idx++;
                    $this->writeCsvRow($file, [
                        $idx, $adj->adjustment_date?->format('d/m/Y') ?? '', $adj->adjustment_number,
                        $adj->reason_label ?? $adj->reason, $adj->items?->count() ?? 0,
                        $adj->adjuster?->name ?? '', $adj->authorizer?->name ?? ($adj->adjuster?->name ?? ''),
                    ]);
                }
            });
        } elseif ($reportType === 'monthly_balance') {
            $data = $this->computeCollectionReport($reportType, $from, $to, $catId, $supId, $medId, $whId, $dept, $search);
            $this->writeCsvRow($file, ['ល.រ', 'កូដថ្នាំ', 'ឈ្មោះថ្នាំ', 'ប្រភេទថ្នាំ', 'ឯកតា', 'សល់ដើមគ្រា', 'ចូលក្នុងគ្រា', 'ចេញក្នុងគ្រា', 'សល់ចុងគ្រា']);
            foreach ($data as $i => $row) {
                $this->writeCsvRow($file, [
                    $i + 1, $row->code, $row->name, $row->category_name, $row->unit,
                    $row->opening_stock, $row->total_in, $row->total_out, $row->closing_stock,
                ]);
            }
        }

        rewind($file);
        $csvContent = stream_get_contents($file);
        fclose($file);

        app(TelegramNotificationService::class)->sendReportExportSafely(
            (string) $reportType,
            (string) $from,
            (string) $to,
            auth()->user(),
            $fileName
        );

        return response($csvContent, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
