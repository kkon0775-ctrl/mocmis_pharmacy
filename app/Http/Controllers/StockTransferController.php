<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferApproval;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $query = StockTransfer::with(['sourceWarehouse', 'destinationWarehouse', 'requester', 'approvals.approver', 'items.medicine']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('warehouse_id')) {
            $whId = (int) $request->warehouse_id;
            $query->where(fn ($q) => $q->where('source_warehouse_id', $whId)->orWhere('destination_warehouse_id', $whId));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('transfer_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transfer_date', '<=', $request->to_date);
        }

        $transfers = $query->latest('transfer_date')->latest('id')->paginate(12)->withQueryString();
        $warehouses = Warehouse::active()->orderedForSelection()->get();

        return view('transfers.index', compact('transfers', 'warehouses'));
    }

    public function create()
    {
        $warehouses = Warehouse::active()->orderedForSelection()->get();
        $today = Carbon::today();

        // Available unexpired stock grouped by warehouse + medicine for accurate form checks
        $medicines = Medicine::active()
            ->with(['category', 'batches' => fn ($q) => $q->where('status', 'active')->where('remaining_quantity', '>', 0)->where('expiration_date', '>', $today)])
            ->orderBy('name', 'asc')
            ->get()
            ->filter(fn ($m) => $m->batches->sum('remaining_quantity') > 0)
            ->values();

        $stockMatrix = [];
        foreach ($medicines as $med) {
            foreach ($med->batches as $b) {
                $whKey = (string) ($b->warehouse_id ?? Warehouse::defaultMainId());
                $stockMatrix[$whKey][$med->id] = ($stockMatrix[$whKey][$med->id] ?? 0) + (int) $b->remaining_quantity;
            }
        }

        $defaultNumber = StockTransfer::generateNumber();
        $requiredApprovals = Setting::getInt('transfer_required_approvals', 1);

        return view('transfers.create', compact('warehouses', 'medicines', 'stockMatrix', 'defaultNumber', 'requiredApprovals'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'source_warehouse_id'      => ['required', 'exists:warehouses,id'],
            'destination_warehouse_id' => ['required', 'exists:warehouses,id', 'different:source_warehouse_id'],
            'transfer_date'            => ['required', 'date'],
            'transfer_reason'          => ['nullable', 'in:shortage_replenishment,stagnant_transfer,other'],
            'notes'                    => ['nullable', 'string'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.medicine_id'      => ['required', 'exists:medicines,id'],
            'items.*.quantity'         => ['required', 'integer', 'min:1'],
        ], [
            'source_warehouse_id.required'       => 'សូមជ្រើសរើសឃ្លាំងប្រភព',
            'destination_warehouse_id.required'  => 'សូមជ្រើសរើសឃ្លាំងគោលដៅ',
            'destination_warehouse_id.different' => 'ឃ្លាំងគោលដៅមិនអាចដូចឃ្លាំងប្រភពបានឡើយ',
            'transfer_date.required'             => 'សូមបញ្ជាក់កាលបរិច្ឆេទផ្ទេរ',
            'items.required'                     => 'សូមបញ្ចូលថ្នាំយ៉ាងហោចណាស់មួយមុខ',
            'items.*.quantity.min'               => 'បរិមាណផ្ទេរត្រូវតែចាប់ពី ១ ឡើងទៅ',
        ]);

        $today = Carbon::today();
        $requiredApprovals = Setting::getInt('transfer_required_approvals', 1);

        try {
            $transfer = StockTransfer::executeWithDocumentLock('transfer', function (int $attempt) use ($request, $today, $requiredApprovals) {
                $sourceId = (int) $request->source_warehouse_id;
                $requestedTotals = [];

                foreach ($request->items as $itemData) {
                    $medId = (int) $itemData['medicine_id'];
                    $requestedTotals[$medId] = ($requestedTotals[$medId] ?? 0) + (int) $itemData['quantity'];
                }

                // Verify source warehouse has sufficient unexpired stock before creating transfer
                foreach ($requestedTotals as $medId => $neededQty) {
                    $medicine = Medicine::findOrFail($medId);
                    $available = (int) MedicineBatch::where('medicine_id', $medId)
                        ->where('warehouse_id', $sourceId)
                        ->where('status', 'active')
                        ->where('remaining_quantity', '>', 0)
                        ->where('expiration_date', '>', $today)
                        ->sum('remaining_quantity');

                    if ($available < $neededQty) {
                        throw new \Exception("ស្តុកក្នុងឃ្លាំងប្រភពមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» (មានតែ {$available} {$medicine->unit} ប៉ុណ្ណោះ ប៉ុន្តែស្នើផ្ទេរ {$neededQty} {$medicine->unit})!");
                    }
                }

                $transfer = StockTransfer::create([
                    'transfer_number'          => StockTransfer::generateNumber($attempt),
                    'transfer_date'            => $request->transfer_date,
                    'source_warehouse_id'      => $sourceId,
                    'destination_warehouse_id' => (int) $request->destination_warehouse_id,
                    'requested_by'             => auth()->id(),
                    'required_approvals'       => $requiredApprovals,
                    'transfer_reason'          => $request->transfer_reason ?: null,
                    'status'                   => 'pending',
                    'notes'                    => $request->notes,
                ]);

                foreach ($request->items as $itemData) {
                    StockTransferItem::create([
                        'stock_transfer_id'  => $transfer->id,
                        'medicine_id'        => (int) $itemData['medicine_id'],
                        'requested_quantity' => (int) $itemData['quantity'],
                        'notes'              => $itemData['notes'] ?? null,
                    ]);
                }

                AuditLog::log('CREATE', 'StockTransfers', $transfer->id, null, [
                    'transfer_number'    => $transfer->transfer_number,
                    'source_warehouse'   => $transfer->source_warehouse_id,
                    'dest_warehouse'     => $transfer->destination_warehouse_id,
                    'required_approvals' => $requiredApprovals,
                ]);

                // Optional immediate 1-step approval when authorized user explicitly submits & approves
                if ($request->boolean('approve_immediately') && auth()->user()->hasPermission('transfers.approve')) {
                    $this->recordApprovalAndMaybeExecute($transfer, auth()->user()->id, 'អនុម័តភ្លាមពេលបង្កើត');
                }

                return $transfer->fresh();
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['transfer_error' => $e->getMessage()]);
        }

        $notifications = app(TelegramNotificationService::class);
        DB::afterCommit(fn () => $notifications->sendStockTransferSafely($transfer, 'created', 'created'));
        if ($transfer->status === 'completed') {
            DB::afterCommit(fn () => $notifications->sendStockTransferSafely(
                $transfer,
                'approved',
                'approval:' . $transfer->approved_count
            ));
            DB::afterCommit(fn () => $notifications->sendStockTransferSafely($transfer, 'completed', 'completed'));
        }

        return redirect()->route('transfers.show', $transfer)
            ->with('success', "ប័ណ្ណផ្ទេរថ្នាំ «{$transfer->transfer_number}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function edit(StockTransfer $transfer)
    {
        if ($transfer->status === 'completed') {
            return redirect()->route('transfers.show', $transfer)
                ->with('error', 'ប័ណ្ណផ្ទេរដែលបានបញ្ចប់រួចហើយ មិនអាចកែប្រែបានទេ (ស្តុកបានផ្លាស់ទីរួចហើយ)!');
        }

        $transfer->load('items.medicine', 'sourceWarehouse', 'destinationWarehouse');

        return view('transfers.edit', compact('transfer'));
    }

    public function update(Request $request, StockTransfer $transfer)
    {
        $request->validate([
            'transfer_date'   => ['required', 'date'],
            'transfer_reason' => ['nullable', 'in:shortage_replenishment,stagnant_transfer,other'],
            'notes'           => ['nullable', 'string'],
        ], [
            'transfer_date.required' => 'សូមបញ្ជាក់កាលបរិច្ឆេទផ្ទេរ',
        ]);

        if ($transfer->status === 'completed') {
            return redirect()->route('transfers.show', $transfer)
                ->with('error', 'ប័ណ្ណផ្ទេរដែលបានបញ្ចប់រួចហើយ មិនអាចកែប្រែបានទេ!');
        }

        try {
            DB::transaction(function () use ($request, $transfer) {
                $locked = StockTransfer::where('id', $transfer->id)->lockForUpdate()->firstOrFail();

                $old = [
                    'transfer_date'   => $locked->transfer_date?->toDateString(),
                    'transfer_reason' => $locked->transfer_reason,
                    'notes'           => $locked->notes,
                ];

                $locked->update([
                    'transfer_date'   => $request->transfer_date,
                    'transfer_reason' => $request->transfer_reason ?: null,
                    'notes'           => $request->notes,
                ]);

                StockMovement::where('reference_type', 'StockTransfer')
                    ->where('reference_id', $locked->id)
                    ->update(['movement_date' => $request->transfer_date]);

                AuditLog::log('UPDATE', 'StockTransfers', $locked->id, $old, [
                    'transfer_number' => $locked->transfer_number,
                    'transfer_date'   => $request->transfer_date,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['transfer_error' => $e->getMessage()]);
        }

        return redirect()->route('transfers.show', $transfer)
            ->with('success', "ប័ណ្ណផ្ទេរ «{$transfer->transfer_number}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(StockTransfer $transfer)
    {
        $number = $transfer->transfer_number;

        try {
            DB::transaction(function () use ($transfer) {
                $locked = StockTransfer::where('id', $transfer->id)->lockForUpdate()->firstOrFail();
                $items = $locked->items()->get();

                foreach ($items as $item) {
                    $movedQty = (int) $item->transferred_quantity;

                    if ($movedQty <= 0 || !$item->source_batch_id || !$item->destination_batch_id) {
                        continue;
                    }

                    $medicine = Medicine::find($item->medicine_id);
                    if (!$medicine) {
                        continue;
                    }

                    $sourceBatch = MedicineBatch::where('id', $item->source_batch_id)->lockForUpdate()->first();
                    $destBatch = MedicineBatch::where('id', $item->destination_batch_id)->lockForUpdate()->first();

                    $previousStock = $medicine->total_stock;

                    if ($destBatch) {
                        $destBatch->remaining_quantity = max(0, (int) $destBatch->remaining_quantity - $movedQty);
                        $destBatch->received_quantity = max(0, (int) $destBatch->received_quantity - $movedQty);

                        if ($destBatch->remaining_quantity === 0) {
                            $destBatch->status = 'depleted';
                        } elseif ($destBatch->expiration_date <= Carbon::today()) {
                            $destBatch->status = 'expired';
                        } else {
                            $destBatch->status = 'active';
                        }

                        $destBatch->save();

                        StockMovement::create([
                            'medicine_id'      => $medicine->id,
                            'batch_id'         => $destBatch->id,
                            'warehouse_id'     => $locked->destination_warehouse_id,
                            'type'             => 'TRANSFER_OUT',
                            'reference_type'   => 'StockTransferDelete',
                            'reference_id'     => $locked->id,
                            'reference_number' => $locked->transfer_number,
                            'quantity'         => -$movedQty,
                            'previous_stock'   => $previousStock,
                            'current_stock'    => $medicine->fresh()->total_stock,
                            'user_id'          => auth()->id(),
                            'movement_date'    => Carbon::today()->toDateString(),
                            'notes'            => "លុបប័ណ្ណផ្ទេរ និងដកស្តុកចេញពីឃ្លាំងគោលដៅ [{$locked->transfer_number}]",
                        ]);
                    }

                    if ($sourceBatch) {
                        $afterOut = $medicine->fresh()->total_stock;

                        $sourceBatch->remaining_quantity = (int) $sourceBatch->remaining_quantity + $movedQty;
                        if ($sourceBatch->remaining_quantity > 0 && $sourceBatch->expiration_date > Carbon::today()) {
                            $sourceBatch->status = 'active';
                        }
                        $sourceBatch->save();

                        StockMovement::create([
                            'medicine_id'      => $medicine->id,
                            'batch_id'         => $sourceBatch->id,
                            'warehouse_id'     => $locked->source_warehouse_id,
                            'type'             => 'TRANSFER_IN',
                            'reference_type'   => 'StockTransferDelete',
                            'reference_id'     => $locked->id,
                            'reference_number' => $locked->transfer_number,
                            'quantity'         => $movedQty,
                            'previous_stock'   => $afterOut,
                            'current_stock'    => $medicine->fresh()->total_stock,
                            'user_id'          => auth()->id(),
                            'movement_date'    => Carbon::today()->toDateString(),
                            'notes'            => "លុបប័ណ្ណផ្ទេរ និងប្រគល់ស្តុកត្រឡប់ទៅឃ្លាំងប្រភព [{$locked->transfer_number}]",
                        ]);
                    }
                }

                StockMovement::where('reference_type', 'StockTransfer')
                    ->where('reference_id', $locked->id)
                    ->delete();

                StockTransferApproval::where('stock_transfer_id', $locked->id)->delete();
                $locked->items()->delete();

                AuditLog::log('DELETE', 'StockTransfers', null, [
                    'transfer_number' => $locked->transfer_number,
                    'transfer_date'   => $locked->transfer_date?->toDateString(),
                    'status'          => $locked->status,
                    'source_warehouse' => $locked->source_warehouse_id,
                    'dest_warehouse'  => $locked->destination_warehouse_id,
                ]);

                $locked->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('transfers.index')
            ->with('success', "ប័ណ្ណផ្ទេរ «{$number}» ត្រូវបានលុប និងបង្វិលស្តុកត្រឡប់វិញដោយជោគជ័យ!");
    }

    public function show(StockTransfer $transfer)
    {
        $transfer->load([
            'sourceWarehouse',
            'destinationWarehouse',
            'requester',
            'items.medicine.category',
            'items.sourceBatch',
            'items.destinationBatch',
            'approvals.approver',
        ]);

        return view('transfers.show', compact('transfer'));
    }

    public function approve(Request $request, StockTransfer $transfer)
    {
        $request->validate([
            'comments' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = DB::transaction(function () use ($request, $transfer) {
                $locked = StockTransfer::where('id', $transfer->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['pending', 'partially_approved'], true)) {
                    throw new \Exception('ប័ណ្ណផ្ទេរនេះមិនស្ថិតក្នុងស្ថានភាពរង់ចាំអនុម័តឡើយ!');
                }

                $alreadyDecided = StockTransferApproval::where('stock_transfer_id', $locked->id)
                    ->where('approver_id', auth()->id())
                    ->exists();

                if ($alreadyDecided) {
                    throw new \Exception('អ្នកបានផ្តល់ការអនុម័តលើប័ណ្ណផ្ទេរនេះរួចហើយ (Multi-approval តម្រូវឱ្យអ្នកផ្សេងគ្នាអនុម័ត)!');
                }

                $this->recordApprovalAndMaybeExecute($locked, auth()->id(), $request->comments);

                return $locked->fresh();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        $notifications = app(TelegramNotificationService::class);
        DB::afterCommit(fn () => $notifications->sendStockTransferSafely(
            $updated,
            'approved',
            'approval:' . $updated->approved_count
        ));
        if ($updated->status === 'completed') {
            DB::afterCommit(fn () => $notifications->sendStockTransferSafely($updated, 'completed', 'completed'));
        }

        $msg = $updated->status === 'completed'
            ? "ប័ណ្ណផ្ទេរ «{$updated->transfer_number}» ត្រូវបានអនុម័តគ្រប់ចំនួន និងផ្ទេរស្តុករួចរាល់!"
            : "បានកត់ត្រាការអនុម័ត ({$updated->approved_count}/{$updated->required_approvals}) — រង់ចាំការអនុម័តបន្ថែម!";

        return back()->with('success', $msg);
    }

    public function reject(Request $request, StockTransfer $transfer)
    {
        $request->validate([
            'comments' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = DB::transaction(function () use ($request, $transfer) {
                $locked = StockTransfer::where('id', $transfer->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['pending', 'partially_approved'], true)) {
                    throw new \Exception('មិនអាចបដិសេធប័ណ្ណផ្ទេរដែលបានបញ្ចប់រួចហើយទេ!');
                }

                $step = StockTransferApproval::where('stock_transfer_id', $locked->id)->count() + 1;

                StockTransferApproval::create([
                    'stock_transfer_id' => $locked->id,
                    'approver_id'       => auth()->id(),
                    'decision'          => 'rejected',
                    'step_number'       => $step,
                    'comments'          => $request->comments,
                    'decided_at'        => now(),
                ]);

                $locked->update(['status' => 'rejected']);

                AuditLog::log('REJECT', 'StockTransfers', $locked->id, null, [
                    'transfer_number' => $locked->transfer_number,
                    'comments'        => $request->comments,
                ]);

                return $locked->fresh();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendStockTransferSafely(
            $updated,
            'rejected',
            'rejected'
        ));

        return back()->with('info', "ប័ណ្ណផ្ទេរ «{$transfer->transfer_number}» ត្រូវបានបដិសេធ!");
    }

    private function recordApprovalAndMaybeExecute(StockTransfer $transfer, int $approverId, ?string $comments): void
    {
        $approvedSoFar = StockTransferApproval::where('stock_transfer_id', $transfer->id)
            ->where('decision', 'approved')
            ->count();

        StockTransferApproval::create([
            'stock_transfer_id' => $transfer->id,
            'approver_id'       => $approverId,
            'decision'          => 'approved',
            'step_number'       => $approvedSoFar + 1,
            'comments'          => $comments,
            'decided_at'        => now(),
        ]);

        $totalApproved = $approvedSoFar + 1;

        if ($totalApproved < $transfer->required_approvals) {
            $transfer->update(['status' => 'partially_approved']);

            AuditLog::log('PARTIAL_APPROVE', 'StockTransfers', $transfer->id, null, [
                'transfer_number' => $transfer->transfer_number,
                'approvals'       => "{$totalApproved}/{$transfer->required_approvals}",
            ]);

            return;
        }

        // All required approvals collected -> Execute FEFO transfer atomically
        $today = Carbon::today();
        $sourceId = (int) $transfer->source_warehouse_id;
        $destId = (int) $transfer->destination_warehouse_id;
        $requestedItems = $transfer->items()->get();

        foreach ($requestedItems as $reqItem) {
            $medicine = Medicine::findOrFail($reqItem->medicine_id);
            $neededQty = (int) $reqItem->requested_quantity;

            $sourceBatches = MedicineBatch::where('medicine_id', $medicine->id)
                ->where('warehouse_id', $sourceId)
                ->where('status', 'active')
                ->where('remaining_quantity', '>', 0)
                ->where('expiration_date', '>', $today)
                ->orderBy('expiration_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $available = (int) $sourceBatches->sum('remaining_quantity');
            if ($available < $neededQty) {
                throw new \Exception("ស្តុកក្នុងឃ្លាំងប្រភពមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» (នៅសល់ {$available} {$medicine->unit} ត្រូវការ {$neededQty} {$medicine->unit})!");
            }

            $remainingToMove = $neededQty;
            $firstAllocation = true;

            foreach ($sourceBatches as $srcBatch) {
                if ($remainingToMove <= 0) {
                    break;
                }

                $moveQty = min((int) $srcBatch->remaining_quantity, $remainingToMove);
                $prevTotalStock = $medicine->fresh()->total_stock;

                // 1. Deduct from source warehouse batch
                $srcBatch->remaining_quantity -= $moveQty;
                if ($srcBatch->remaining_quantity <= 0) {
                    $srcBatch->remaining_quantity = 0;
                    $srcBatch->status = 'depleted';
                }
                $srcBatch->save();

                $afterOutStock = $medicine->fresh()->total_stock;

                StockMovement::create([
                    'medicine_id'      => $medicine->id,
                    'batch_id'         => $srcBatch->id,
                    'warehouse_id'     => $sourceId,
                    'type'             => 'TRANSFER_OUT',
                    'reference_type'   => 'StockTransfer',
                    'reference_id'     => $transfer->id,
                    'reference_number' => $transfer->transfer_number,
                    'quantity'         => -$moveQty,
                    'previous_stock'   => $prevTotalStock,
                    'current_stock'    => $afterOutStock,
                    'user_id'          => $approverId,
                    'movement_date'    => $transfer->transfer_date,
                    'notes'            => "ផ្ទេរចេញទៅឃ្លាំង [{$transfer->destinationWarehouse?->name}] ប័ណ្ណ៖ {$transfer->transfer_number}",
                ]);

                // 2. Credit destination warehouse batch (matching medicine + batch_number + warehouse)
                $destBatch = MedicineBatch::where('medicine_id', $medicine->id)
                    ->where('warehouse_id', $destId)
                    ->where('batch_number', $srcBatch->batch_number)
                    ->lockForUpdate()
                    ->first();

                if ($destBatch) {
                    $destBatch->received_quantity += $moveQty;
                    $destBatch->remaining_quantity += $moveQty;
                    if ($destBatch->remaining_quantity > 0 && $destBatch->expiration_date > $today) {
                        $destBatch->status = 'active';
                    }
                    $destBatch->save();
                } else {
                    $destBatch = MedicineBatch::create([
                        'medicine_id'        => $medicine->id,
                        'warehouse_id'       => $destId,
                        'supplier_id'        => $srcBatch->supplier_id,
                        'batch_number'       => $srcBatch->batch_number,
                        'manufacturing_date' => $srcBatch->manufacturing_date,
                        'expiration_date'    => $srcBatch->expiration_date,
                        'received_quantity'  => $moveQty,
                        'remaining_quantity' => $moveQty,
                        'unit_cost'          => $srcBatch->unit_cost,
                        'status'             => 'active',
                    ]);
                }

                $afterInStock = $medicine->fresh()->total_stock;

                StockMovement::create([
                    'medicine_id'      => $medicine->id,
                    'batch_id'         => $destBatch->id,
                    'warehouse_id'     => $destId,
                    'type'             => 'TRANSFER_IN',
                    'reference_type'   => 'StockTransfer',
                    'reference_id'     => $transfer->id,
                    'reference_number' => $transfer->transfer_number,
                    'quantity'         => $moveQty,
                    'previous_stock'   => $afterOutStock,
                    'current_stock'    => $afterInStock,
                    'user_id'          => $approverId,
                    'movement_date'    => $transfer->transfer_date,
                    'notes'            => "ទទួលផ្ទេរពីឃ្លាំង [{$transfer->sourceWarehouse?->name}] ប័ណ្ណ៖ {$transfer->transfer_number}",
                ]);

                if ($firstAllocation) {
                    $reqItem->update([
                        'source_batch_id'      => $srcBatch->id,
                        'destination_batch_id' => $destBatch->id,
                        'transferred_quantity' => $moveQty,
                    ]);
                    $firstAllocation = false;
                } else {
                    StockTransferItem::create([
                        'stock_transfer_id'    => $transfer->id,
                        'medicine_id'          => $medicine->id,
                        'source_batch_id'      => $srcBatch->id,
                        'destination_batch_id' => $destBatch->id,
                        'requested_quantity'   => 0,
                        'transferred_quantity' => $moveQty,
                        'notes'                => 'បន្តផ្ទេរតាម FEFO Batch បន្ទាប់',
                    ]);
                }

                $remainingToMove -= $moveQty;
            }
        }

        $transfer->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        AuditLog::log('COMPLETE_TRANSFER', 'StockTransfers', $transfer->id, null, [
            'transfer_number' => $transfer->transfer_number,
            'approvals'       => "{$totalApproved}/{$transfer->required_approvals}",
        ]);
    }
}
