<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $query = StockAdjustment::with(['adjuster', 'authorizer', 'items.medicine', 'items.batch']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('adjustment_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('adjustment_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('adjustment_date', '<=', $request->to_date);
        }

        $adjustments = $query->latest('adjustment_date')->latest('id')->paginate(12)->withQueryString();

        return view('adjustments.index', compact('adjustments'));
    }

    public function create()
    {
        $medicines = Medicine::active()->with(['batches' => fn ($q) => $q->where('status', '!=', 'depleted')])->orderBy('name', 'asc')->get();
        $defaultNumber = StockAdjustment::generateNumber();
        $requireApproval = Setting::getBool('require_adjustment_approval', false);

        $reasons = [
            'physical_count' => 'ការរាប់ស្តុកជាក់ស្តែង (Physical Count Discrepancy)',
            'damaged'        => 'ខូចគុណភាព ឬបែកបាក់ (Damaged / Broken)',
            'expired'        => 'ហួសកាលបរិច្ឆេទប្រើប្រាស់ (Expired)',
            'loss'           => 'បាត់បង់ស្តុក (Loss / Discrepancy)',
            'return'         => 'ទំនិញប្រគល់ត្រឡប់ចូលឃ្លាំង (Return to Warehouse)',
            'other'          => 'មូលហេតុផ្សេងៗ (Other)',
        ];

        return view('adjustments.create', compact('medicines', 'defaultNumber', 'reasons', 'requireApproval'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'adjustment_date'    => ['required', 'date'],
            'reason'             => ['required', 'string'],
            'notes'              => ['nullable', 'string'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.medicine_id'=> ['required', 'exists:medicines,id'],
            'items.*.batch_id'   => ['required', 'exists:medicine_batches,id'],
            'items.*.physical_qty'=> ['required', 'integer', 'min:0'],
        ], [
            'adjustment_date.required' => 'សូមបញ្ជាក់កាលបរិច្ឆេទកែតម្រូវ',
            'reason.required'          => 'សូមជ្រើសរើសមូលហេតុនៃការកែតម្រូវស្តុក',
            'items.required'           => 'សូមបញ្ចូលថ្នាំដែលត្រូវកែតម្រូវ',
            'items.*.physical_qty.min' => 'ចំនួនស្តុកជាក់ស្តែងមិនអាចតិចជាង ០ ឡើយ',
        ]);

        $requireApproval = Setting::getBool('require_adjustment_approval', false);

        try {
            $adjustment = StockAdjustment::executeWithDocumentLock('adjustment', function (int $attempt) use ($request, $requireApproval) {
                $pendingItems = [];

                foreach ($request->items as $itemData) {
                    $medicine = Medicine::findOrFail($itemData['medicine_id']);
                    $batch = MedicineBatch::where('id', $itemData['batch_id'])
                        ->where('medicine_id', $medicine->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $systemQty = (int) $batch->remaining_quantity;
                    $physicalQty = (int) $itemData['physical_qty'];
                    $diff = $physicalQty - $systemQty;

                    if ($diff === 0) {
                        continue;
                    }

                    $pendingItems[] = [
                        'medicine'     => $medicine,
                        'batch'        => $batch,
                        'system_qty'   => $systemQty,
                        'physical_qty' => $physicalQty,
                        'diff'         => $diff,
                        'notes'        => $itemData['notes'] ?? null,
                    ];
                }

                if (empty($pendingItems)) {
                    throw new \Exception('មិនមានគម្លាតស្តុកត្រូវកែតម្រូវឡើយ (ស្តុកជាក់ស្តែងស្មើនឹងស្តុកក្នុងប្រព័ន្ធទាំងអស់)!');
                }

                $adjustmentNumber = StockAdjustment::generateNumber($attempt);

                $stockAdjustment = StockAdjustment::create([
                    'adjustment_number' => $adjustmentNumber,
                    'adjustment_date'   => $request->adjustment_date,
                    'adjusted_by'       => auth()->id(),
                    'authorized_by'     => $requireApproval ? null : auth()->id(),
                    'reason'            => $request->reason,
                    'notes'             => $request->notes,
                    'status'            => $requireApproval ? 'pending' : 'approved',
                    'approved_at'       => $requireApproval ? null : now(),
                ]);

                foreach ($pendingItems as $entry) {
                    $batch = $entry['batch'];
                    $medicine = $entry['medicine'];
                    $systemQty = $entry['system_qty'];
                    $physicalQty = $entry['physical_qty'];
                    $diff = $entry['diff'];
                    $type = $diff > 0 ? 'increase' : 'decrease';

                    $item = StockAdjustmentItem::create([
                        'stock_adjustment_id' => $stockAdjustment->id,
                        'medicine_id'         => $medicine->id,
                        'batch_id'            => $batch->id,
                        'system_quantity'     => $systemQty,
                        'physical_quantity'   => $physicalQty,
                        'difference_quantity' => $diff,
                        'type'                => $type,
                        'notes'               => $entry['notes'],
                    ]);

                    if (!$requireApproval) {
                        $this->applyAdjustmentItem($stockAdjustment, $item, $medicine, $batch, auth()->id());
                    }
                }

                AuditLog::log(
                    $requireApproval ? 'CREATE_PENDING_ADJUST' : 'STOCK_ADJUST',
                    'StockAdjustment',
                    $stockAdjustment->id,
                    null,
                    [
                        'adjustment_number' => $stockAdjustment->adjustment_number,
                        'reason'            => $stockAdjustment->reason,
                        'status'            => $stockAdjustment->status,
                        'items_count'       => count($pendingItems),
                    ]
                );

                return $stockAdjustment;
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        if ($adjustment->status === 'approved') {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendStockAdjustmentSafely($adjustment));
        }

        $msg = $adjustment->status === 'pending'
            ? "ប័ណ្ណកែតម្រូវស្តុក «{$adjustment->adjustment_number}» ត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័ត!"
            : "ប័ណ្ណកែតម្រូវស្តុក «{$adjustment->adjustment_number}» ត្រូវបានរក្សាទុក និងកែសម្រួលស្តុកដោយជោគជ័យ!";

        return redirect()->route('adjustments.show', $adjustment)->with('success', $msg);
    }

    public function approve(StockAdjustment $adjustment)
    {
        try {
            DB::transaction(function () use ($adjustment) {
                $locked = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \Exception('ប័ណ្ណកែតម្រូវនេះត្រូវបានដោះស្រាយរួចហើយ!');
                }

                foreach ($locked->items()->get() as $item) {
                    $medicine = Medicine::findOrFail($item->medicine_id);
                    $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();

                    // Recompute actual system qty at approval time before committing
                    $actualSystem = (int) $batch->remaining_quantity;
                    $physicalQty = (int) $item->physical_quantity;
                    $diff = $physicalQty - $actualSystem;

                    $item->update([
                        'system_quantity'     => $actualSystem,
                        'difference_quantity' => $diff,
                        'type'                => $diff >= 0 ? 'increase' : 'decrease',
                    ]);

                    if ($diff !== 0) {
                        $this->applyAdjustmentItem($locked, $item, $medicine, $batch, auth()->id());
                    }
                }

                $locked->update([
                    'status'        => 'approved',
                    'authorized_by' => auth()->id(),
                    'approved_at'   => now(),
                ]);

                AuditLog::log('APPROVE_ADJUST', 'StockAdjustment', $locked->id, ['status' => 'pending'], [
                    'adjustment_number' => $locked->adjustment_number,
                    'authorized_by'     => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendStockAdjustmentSafely($adjustment));

        return back()->with('success', "ប័ណ្ណកែតម្រូវស្តុក «{$adjustment->adjustment_number}» ត្រូវបានអនុម័ត និងកែប្រែស្តុករួចរាល់!");
    }

    public function reject(StockAdjustment $adjustment)
    {
        try {
            DB::transaction(function () use ($adjustment) {
                $locked = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \Exception('មិនអាចបដិសេធប័ណ្ណកែតម្រូវដែលបានដោះស្រាយរួចហើយទេ!');
                }

                $locked->update([
                    'status'        => 'rejected',
                    'authorized_by' => auth()->id(),
                    'approved_at'   => now(),
                ]);

                AuditLog::log('REJECT_ADJUST', 'StockAdjustment', $locked->id, ['status' => 'pending'], [
                    'adjustment_number' => $locked->adjustment_number,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('info', "ប័ណ្ណកែតម្រូវស្តុក «{$adjustment->adjustment_number}» ត្រូវបានបដិសេធ!");
    }

    public function edit(StockAdjustment $adjustment)
    {
        $adjustment->load('items.medicine', 'items.batch');

        $reasons = [
            'physical_count' => 'ការរាប់ស្តុកជាក់ស្តែង (Physical Count Discrepancy)',
            'damaged'        => 'ខូចគុណភាព ឬបែកបាក់ (Damaged / Broken)',
            'expired'        => 'ហួសកាលបរិច្ឆេទប្រើប្រាស់ (Expired)',
            'loss'           => 'បាត់បង់ស្តុក (Loss / Discrepancy)',
            'return'         => 'ទំនិញប្រគល់ត្រឡប់ចូលឃ្លាំង (Return to Warehouse)',
            'other'          => 'មូលហេតុផ្សេងៗ (Other)',
        ];

        return view('adjustments.edit', compact('adjustment', 'reasons'));
    }

    public function update(Request $request, StockAdjustment $adjustment)
    {
        $request->validate([
            'adjustment_date' => ['required', 'date'],
            'reason'          => ['required', 'in:physical_count,damaged,expired,loss,return,other'],
            'notes'           => ['nullable', 'string'],
        ], [
            'adjustment_date.required' => 'សូមបញ្ជាក់កាលបរិច្ឆេទកែតម្រូវ',
            'reason.required'          => 'សូមជ្រើសរើសមូលហេតុនៃការកែតម្រូវស្តុក',
        ]);

        try {
            DB::transaction(function () use ($request, $adjustment) {
                $locked = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();

                $old = [
                    'adjustment_date' => $locked->adjustment_date?->toDateString(),
                    'reason'          => $locked->reason,
                    'notes'           => $locked->notes,
                ];

                $locked->update([
                    'adjustment_date' => $request->adjustment_date,
                    'reason'          => $request->reason,
                    'notes'           => $request->notes,
                ]);

                StockMovement::where('reference_type', 'StockAdjustment')
                    ->where('reference_id', $locked->id)
                    ->update(['movement_date' => $request->adjustment_date]);

                AuditLog::log('UPDATE_ADJUST', 'StockAdjustment', $locked->id, $old, [
                    'adjustment_number' => $locked->adjustment_number,
                    'reason'            => $request->reason,
                    'adjustment_date'   => $request->adjustment_date,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()->route('adjustments.show', $adjustment)
            ->with('success', "ប័ណ្ណកែតម្រូវស្តុក «{$adjustment->adjustment_number}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(StockAdjustment $adjustment)
    {
        $number = $adjustment->adjustment_number;

        try {
            DB::transaction(function () use ($adjustment) {
                $locked = StockAdjustment::where('id', $adjustment->id)->lockForUpdate()->firstOrFail();
                $items = $locked->items()->get();

                if ($locked->status === 'approved') {
                    foreach ($items as $item) {
                        $diff = (int) $item->difference_quantity;

                        if ($diff === 0) {
                            continue;
                        }

                        $medicine = Medicine::find($item->medicine_id);
                        $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->first();

                        if (!$medicine || !$batch) {
                            continue;
                        }

                        $previousStock = $medicine->total_stock;

                        $batch->remaining_quantity = max(0, (int) $batch->remaining_quantity - $diff);

                        if ($batch->remaining_quantity === 0) {
                            $batch->status = 'depleted';
                        } elseif ($batch->expiration_date <= Carbon::today()) {
                            $batch->status = 'expired';
                        } else {
                            $batch->status = 'active';
                        }

                        $batch->save();

                        StockMovement::create([
                            'medicine_id'      => $medicine->id,
                            'batch_id'         => $batch->id,
                            'warehouse_id'     => $batch->warehouse_id,
                            'type'             => $diff > 0 ? 'ADJUSTMENT_OUT' : 'ADJUSTMENT_IN',
                            'reference_type'   => 'StockAdjustmentDelete',
                            'reference_id'     => $locked->id,
                            'reference_number' => $locked->adjustment_number,
                            'quantity'         => -$diff,
                            'previous_stock'   => $previousStock,
                            'current_stock'    => $medicine->fresh()->total_stock,
                            'user_id'          => auth()->id(),
                            'movement_date'    => Carbon::today()->toDateString(),
                            'notes'            => "លុបប័ណ្ណកែតម្រូវស្តុក និងបង្វិលស្តុកត្រឡប់វិញ [{$locked->adjustment_number}]",
                        ]);
                    }
                }

                StockMovement::where('reference_type', 'StockAdjustment')
                    ->where('reference_id', $locked->id)
                    ->delete();

                $locked->items()->delete();

                AuditLog::log('DELETE_ADJUST', 'StockAdjustment', null, [
                    'adjustment_number' => $locked->adjustment_number,
                    'adjustment_date'   => $locked->adjustment_date?->toDateString(),
                    'reason'            => $locked->reason,
                    'status'            => $locked->status,
                    'items_count'       => $items->count(),
                ]);

                $locked->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('adjustments.index')
            ->with('success', "ប័ណ្ណកែតម្រូវស្តុក «{$number}» ត្រូវបានលុប និងបង្វិលស្តុកត្រឡប់វិញដោយជោគជ័យ!");
    }

    public function show(StockAdjustment $adjustment)
    {
        $adjustment->load(['adjuster', 'authorizer', 'items.medicine', 'items.batch']);
        return view('adjustments.show', compact('adjustment'));
    }

    private function applyAdjustmentItem(
        StockAdjustment $stockAdjustment,
        StockAdjustmentItem $item,
        Medicine $medicine,
        MedicineBatch $batch,
        int $actorUserId
    ): void {
        $previousTotalStock = $medicine->total_stock;
        $physicalQty = (int) $item->physical_quantity;
        $diff = (int) $item->difference_quantity;
        $movementType = $diff > 0 ? 'ADJUSTMENT_IN' : 'ADJUSTMENT_OUT';

        $batch->remaining_quantity = $physicalQty;
        if ($batch->remaining_quantity === 0) {
            $batch->status = 'depleted';
        } elseif ($batch->expiration_date <= Carbon::today()) {
            // Never restore an expired (or expiring-today) batch to active usable stock
            $batch->status = 'expired';
        } elseif ($batch->status === 'depleted' && $physicalQty > 0) {
            $batch->status = 'active';
        }
        $batch->save();

        StockMovement::create([
            'medicine_id'      => $medicine->id,
            'batch_id'         => $batch->id,
            'warehouse_id'     => $batch->warehouse_id,
            'type'             => $movementType,
            'reference_type'   => 'StockAdjustment',
            'reference_id'     => $stockAdjustment->id,
            'reference_number' => $stockAdjustment->adjustment_number,
            'quantity'         => $diff,
            'previous_stock'   => $previousTotalStock,
            'current_stock'    => $medicine->fresh()->total_stock,
            'user_id'          => $actorUserId,
            'movement_date'    => $stockAdjustment->adjustment_date,
            'notes'            => "កែតម្រូវស្តុក [{$stockAdjustment->reason_label}] ប័ណ្ណលេខ៖ {$stockAdjustment->adjustment_number}",
        ]);
    }
}
