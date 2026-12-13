<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StockReceivingController extends Controller
{
    public function index(Request $request)
    {
        $query = StockReceiving::select([
                'id', 'receiving_number', 'supplier_id', 'warehouse_id', 'received_by', 'verified_by',
                'receiving_date', 'invoice_bill_number', 'total_amount', 'status', 'verification_status',
                'verification_notes', 'created_at',
            ])
            ->with([
                'supplier:id,name',
                'warehouse:id,name,code',
                'receiver:id,name',
                'verifier:id,name',
                'items:id,stock_receiving_id,medicine_id,batch_number,expiration_date,quantity',
                'items.medicine:id,name,category_id',
                'items.medicine.category:id,code,name',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('receiving_number', 'like', "%{$search}%")
                    ->orWhere('invoice_bill_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('items.medicine', fn($mq) => $mq->where('category_id', $request->category_id));
        }

        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('receiving_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('receiving_date', '<=', $request->to_date);
        }

        $receivings = $query->latest('receiving_date')->latest('id')->paginate(12)->withQueryString();
        $suppliers = Cache::remember('receivings.filter.suppliers', now()->addMinutes(5), fn () =>
            Supplier::active()->orderBy('name', 'asc')->get(['id', 'name'])
        );
        $categories = Cache::remember('receivings.filter.categories', now()->addMinutes(5), fn () =>
            MedicineCategory::active()->orderBy('name', 'asc')->get(['id', 'name', 'code', 'description'])
        );

        return view('receivings.index', compact('receivings', 'suppliers', 'categories'));
    }

    public function create()
    {
        $suppliers = Supplier::active()
            ->with(['batches' => fn($q) => $q->with('medicine')->latest('id')])
            ->orderBy('name', 'asc')
            ->get();
        $categories = MedicineCategory::active()
            ->with(['medicines' => fn($q) => $q->active()->orderBy('name', 'asc')])
            ->orderBy('name', 'asc')
            ->get();
        $medicines = Medicine::active()
            ->with(['category', 'batches' => fn($q) => $q->latest('id')])
            ->orderBy('name', 'asc')
            ->get();
        $warehouses = Warehouse::active()->orderedForSelection()->get();
        $defaultNumber = StockReceiving::generateNumber();
        $requireVerification = Setting::getBool('require_receiving_verification', false);

        return view('receivings.create', compact(
            'suppliers',
            'categories',
            'medicines',
            'warehouses',
            'defaultNumber',
            'requireVerification'
        ));
    }

    public function edit(StockReceiving $receiving)
    {
        abort_unless(
            $receiving->canBeEditedBy(Auth::user()),
            403,
            'ប័ណ្ណដែលបានផ្ទៀងផ្ទាត់ ឬបោះបង់រួច មិនអាចកែបានទេ។'
        );

        $receiving->loadMissing('items');

        $suppliers = Supplier::active()->with(['batches' => fn($q) => $q->with('medicine')->latest('id')])->orderBy('name', 'asc')->get();
        $categories = MedicineCategory::active()->with(['medicines' => fn($q) => $q->active()->orderBy('name', 'asc')])->orderBy('name', 'asc')->get();
        $medicines = Medicine::active()->with(['category', 'batches' => fn($q) => $q->latest('id')])->orderBy('name', 'asc')->get();
        $warehouses = Warehouse::active()->orderedForSelection()->get();

        return view('receivings.create', compact('receiving', 'suppliers', 'categories', 'medicines', 'warehouses'));
    }

    public function update(Request $request, StockReceiving $receiving)
    {
        abort_unless(
            $receiving->canBeEditedBy(Auth::user()),
            403,
            'ប័ណ្ណដែលបានផ្ទៀងផ្ទាត់ ឬបោះបង់រួច មិនអាចកែបានទេ។'
        );

        $expDateRules = $receiving->verification_status === 'verified'
            ? ['required', 'date']
            : ['required', 'date', 'after:today'];

        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'receiving_date' => ['required', 'date'],
            'invoice_bill_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.mfg_date' => ['nullable', 'date'],
            'items.*.exp_date' => $expDateRules,
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'supplier_id.required'         => 'សូមជ្រើសរើសអ្នកផ្គត់ផ្គង់',
            'receiving_date.required'      => 'សូមបញ្ជាក់កាលបរិច្ឆេទទទួលចូល',
            'items.required'               => 'សូមបញ្ចូលថ្នាំយ៉ាងហោចណាស់មួយមុខ',
            'items.*.batch_number.required' => 'សូមបញ្ជាក់លេខ Batch សម្រាប់ថ្នាំនីមួយៗ',
            'items.*.exp_date.required'    => 'សូមបញ្ជាក់កាលបរិច្ឆេទផុតកំណត់',
            'items.*.exp_date.after'       => 'កាលបរិច្ឆេទផុតកំណត់ត្រូវតែនៅថ្ងៃអនាគត (មិនទាន់ផុតកំណត់)',
            'items.*.quantity.min'         => 'ចំនួនទទួលត្រូវតែចាប់ពី ១ ឡើងទៅ',
        ]);

        $warehouseId = $validated['warehouse_id'] ? (int) $validated['warehouse_id'] : Warehouse::defaultMainId();
        $totalAmount = collect($validated['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_price']);

        try {
            DB::transaction(function () use ($receiving, $validated, $warehouseId, $totalAmount) {
                $locked = StockReceiving::whereKey($receiving->id)->lockForUpdate()->firstOrFail();

                if (! $locked->canBeEditedBy(Auth::user())) {
                    throw new \Exception('ប័ណ្ណនេះមិនអាចកែបានទៀតទេ។');
                }

                $oldValues = [
                    'supplier_id' => $locked->supplier_id,
                    'warehouse_id' => $locked->warehouse_id,
                    'receiving_date' => $locked->receiving_date?->toDateString(),
                    'invoice_bill_number' => $locked->invoice_bill_number,
                    'total_amount' => (float) $locked->total_amount,
                    'notes' => $locked->notes,
                ];

                if ($locked->verification_status !== 'verified') {
                    $this->validateBatchCompatibility($validated['items'], $warehouseId);

                    $locked->update([
                        'supplier_id' => $validated['supplier_id'],
                        'warehouse_id' => $warehouseId,
                        'receiving_date' => $validated['receiving_date'],
                        'invoice_bill_number' => $validated['invoice_bill_number'] ?? null,
                        'total_amount' => $totalAmount,
                        'notes' => $validated['notes'] ?? null,
                        'pending_items' => array_values($validated['items']),
                    ]);

                    AuditLog::log('UPDATE_PENDING_RECEIVE', 'StockReceiving', $locked->id, $oldValues, [
                        'receiving_number' => $locked->receiving_number,
                        'items_count' => count($validated['items']),
                        'total_amount' => $totalAmount,
                    ]);

                    return;
                }

                $oldItems = $locked->items()->get();
                $batchIds = $oldItems->pluck('batch_id')->filter()->unique()->values();
                $batchesById = $batchIds->isNotEmpty()
                    ? MedicineBatch::whereIn('id', $batchIds)->lockForUpdate()->get()->keyBy('id')
                    : collect();

                // Verify that reducing or removing old items will not push any batch below already-issued stock
                $newQtyByKey = [];
                foreach ($validated['items'] as $itemData) {
                    $key = ((int) $itemData['medicine_id']) . '|' . trim($itemData['batch_number']);
                    $newQtyByKey[$key] = ($newQtyByKey[$key] ?? 0) + (int) $itemData['quantity'];
                }

                foreach ($oldItems->groupBy('batch_id') as $batchId => $groupedOldItems) {
                    if (! $batchId) {
                        continue;
                    }
                    $batch = $batchesById->get($batchId);
                    if (! $batch) {
                        continue;
                    }

                    $oldTotalForBatch = (int) $groupedOldItems->sum('quantity');
                    $newTotalForBatch = ((int) $batch->warehouse_id === (int) $warehouseId)
                        ? ($newQtyByKey[$batch->medicine_id . '|' . $batch->batch_number] ?? 0)
                        : 0;

                    if (($batch->remaining_quantity - $oldTotalForBatch + $newTotalForBatch) < 0) {
                        $medName = Medicine::find($batch->medicine_id)?->name ?? 'N/A';
                        throw new \Exception("មិនអាចកែប្រែប័ណ្ណទទួលបានទេ ពីព្រោះថ្នាំ «{$medName}» Batch [{$batch->batch_number}] ត្រូវបានបញ្ចេញ ឬកែតម្រូវប្រើប្រាស់ខ្លះរួចហើយ!");
                    }
                }

                // Reverse old items from batches before re-committing the edited items
                foreach ($oldItems as $oldItem) {
                    $batch = $oldItem->batch_id ? $batchesById->get($oldItem->batch_id) : null;
                    if (! $batch) {
                        continue;
                    }

                    $medicine = Medicine::findOrFail($oldItem->medicine_id);
                    $prevStock = $medicine->total_stock;

                    $batch->received_quantity = max(0, $batch->received_quantity - $oldItem->quantity);
                    $batch->remaining_quantity -= $oldItem->quantity;
                    if ($batch->remaining_quantity <= 0) {
                        $batch->status = 'depleted';
                    }
                    $batch->save();

                    StockMovement::create([
                        'medicine_id'      => $medicine->id,
                        'batch_id'         => $batch->id,
                        'warehouse_id'     => $batch->warehouse_id,
                        'type'             => 'ADJUSTMENT_OUT',
                        'reference_type'   => 'StockReceivingUpdate',
                        'reference_id'     => $locked->id,
                        'reference_number' => $locked->receiving_number,
                        'quantity'         => -$oldItem->quantity,
                        'previous_stock'   => $prevStock,
                        'current_stock'    => $medicine->fresh()->total_stock,
                        'user_id'          => Auth::id(),
                        'movement_date'    => Carbon::today()->toDateString(),
                        'notes'            => "កែប្រែប័ណ្ណទទួលថ្នាំ [{$locked->receiving_number}] (ដកទិន្នន័យចាស់)",
                    ]);
                }

                $locked->items()->delete();

                foreach ($batchesById as $batch) {
                    $this->deleteBatchIfUnusedAndEmpty($batch, $locked->id);
                }

                $this->validateBatchCompatibility($validated['items'], $warehouseId);

                $locked->update([
                    'supplier_id' => $validated['supplier_id'],
                    'warehouse_id' => $warehouseId,
                    'receiving_date' => $validated['receiving_date'],
                    'invoice_bill_number' => $validated['invoice_bill_number'] ?? null,
                    'total_amount' => $totalAmount,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $this->commitItemsIntoStock($locked, $validated['items'], Auth::id());

                AuditLog::log('UPDATE_VERIFIED_RECEIVE', 'StockReceiving', $locked->id, $oldValues, [
                    'receiving_number' => $locked->receiving_number,
                    'items_count' => count($validated['items']),
                    'total_amount' => $totalAmount,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['receiving_error' => $e->getMessage()]);
        }

        return redirect()->route('receivings.show', $receiving)->with('success', "ប័ណ្ណទទួលថ្នាំ «{$receiving->receiving_number}» ត្រូវបានកែប្រែរួចរាល់!");
    }

    public function destroy(StockReceiving $receiving)
    {
        abort_unless(
            $receiving->canBeDeletedBy(Auth::user()),
            403,
            'អាចលុបបានតែប័ណ្ណដែលកំពុងរង់ចាំ ឬត្រូវបានបដិសេធប៉ុណ្ណោះ។'
        );

        $receivingNumber = $receiving->receiving_number;

        try {
            DB::transaction(function () use ($receiving) {
                $locked = StockReceiving::whereKey($receiving->id)->lockForUpdate()->firstOrFail();

                if (! $locked->canBeDeletedBy(Auth::user())) {
                    throw new \Exception('ប័ណ្ណនេះមិនអាចលុបបានទៀតទេ។');
                }

                $touchedBatches = collect();
                if ($locked->verification_status === 'verified' && $locked->status !== 'cancelled') {
                    $touchedBatches = $this->reverseVerifiedItems(
                        $locked,
                        'StockReceivingDelete',
                        "លុបប័ណ្ណទទួលថ្នាំ [{$locked->receiving_number}]"
                    );
                }

                AuditLog::log('DELETE_RECEIVE', 'StockReceiving', $locked->id, [
                    'receiving_number' => $locked->receiving_number,
                    'verification_status' => $locked->verification_status,
                    'status' => $locked->status,
                    'total_amount' => (float) $locked->total_amount,
                ], null);

                $lockedId = $locked->id;
                $locked->delete();

                foreach ($touchedBatches as $batch) {
                    $this->deleteBatchIfUnusedAndEmpty($batch, $lockedId);
                }
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('receivings.index')->with('success', "ប័ណ្ណទទួល «{$receivingNumber}» ត្រូវបានលុបរួចរាល់!");
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id'         => ['required', 'exists:suppliers,id'],
            'warehouse_id'        => ['nullable', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'receiving_date'      => ['required', 'date'],
            'invoice_bill_number' => ['nullable', 'string', 'max:100'],
            'notes'               => ['nullable', 'string'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.mfg_date'    => ['nullable', 'date'],
            'items.*.exp_date'    => ['required', 'date', 'after:today'],
            'items.*.quantity'    => ['required', 'integer', 'min:1'],
            'items.*.unit_price'  => ['required', 'numeric', 'min:0'],
        ], [
            'supplier_id.required'         => 'សូមជ្រើសរើសអ្នកផ្គត់ផ្គង់',
            'receiving_date.required'      => 'សូមបញ្ជាក់កាលបរិច្ឆេទទទួលចូល',
            'items.required'               => 'សូមបញ្ចូលថ្នាំយ៉ាងហោចណាស់មួយមុខ',
            'items.*.batch_number.required' => 'សូមបញ្ជាក់លេខ Batch សម្រាប់ថ្នាំនីមួយៗ',
            'items.*.exp_date.required'    => 'សូមបញ្ជាក់កាលបរិច្ឆេទផុតកំណត់',
            'items.*.exp_date.after'       => 'កាលបរិច្ឆេទផុតកំណត់ត្រូវតែនៅថ្ងៃអនាគត (មិនទាន់ផុតកំណត់)',
            'items.*.quantity.min'         => 'ចំនួនទទួលត្រូវតែចាប់ពី ១ ឡើងទៅ',
        ]);

        $requireVerification = Setting::getBool('require_receiving_verification', false);

        try {
            $receiving = StockReceiving::executeWithDocumentLock('receiving', function (int $attempt) use ($request, $requireVerification) {
                $receivingNumber = StockReceiving::generateNumber($attempt);
                $warehouseId = $request->warehouse_id ? (int) $request->warehouse_id : Warehouse::defaultMainId();
                $totalAmount = 0;

                foreach ($request->items as $item) {
                    $totalAmount += ($item['quantity'] * $item['unit_price']);
                }

                // Prevent silent overwriting of an existing batch with a different expiration date
                $this->validateBatchCompatibility($request->items, $warehouseId);

                if ($requireVerification) {
                    $stockReceiving = StockReceiving::create([
                        'receiving_number'    => $receivingNumber,
                        'supplier_id'         => $request->supplier_id,
                        'warehouse_id'        => $warehouseId,
                        'receiving_date'      => $request->receiving_date,
                        'invoice_bill_number' => $request->invoice_bill_number,
                        'total_amount'        => $totalAmount,
                        'received_by'         => Auth::id(),
                        'notes'               => $request->notes,
                        'pending_items'       => array_values($request->items),
                        'status'              => 'completed',
                        'verification_status' => 'pending',
                    ]);

                    AuditLog::log('CREATE_PENDING_RECEIVE', 'StockReceiving', $stockReceiving->id, null, [
                        'receiving_number' => $stockReceiving->receiving_number,
                        'supplier_id'      => $stockReceiving->supplier_id,
                        'items_count'      => count($request->items),
                    ]);

                    return $stockReceiving;
                }

                $stockReceiving = StockReceiving::create([
                    'receiving_number'    => $receivingNumber,
                    'supplier_id'         => $request->supplier_id,
                    'warehouse_id'        => $warehouseId,
                    'receiving_date'      => $request->receiving_date,
                    'invoice_bill_number' => $request->invoice_bill_number,
                    'total_amount'        => $totalAmount,
                    'received_by'         => Auth::id(),
                    'verified_by'         => Auth::id(),
                    'verified_at'         => now(),
                    'notes'               => $request->notes,
                    'status'              => 'completed',
                    'verification_status' => 'verified',
                ]);

                $this->commitItemsIntoStock($stockReceiving, $request->items, Auth::id());

                AuditLog::log('STOCK_RECEIVE', 'StockReceiving', $stockReceiving->id, null, [
                    'receiving_number' => $stockReceiving->receiving_number,
                    'supplier_id'      => $stockReceiving->supplier_id,
                    'total_amount'     => $stockReceiving->total_amount,
                    'items_count'      => count($request->items),
                ]);

                return $stockReceiving;
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['receiving_error' => $e->getMessage()]);
        }

        if ($receiving->status === 'completed' && $receiving->verification_status === 'verified') {
            DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockInSafely($receiving));
        }

        $message = $receiving->verification_status === 'pending'
            ? "ប័ណ្ណទទួលថ្នាំ «{$receiving->receiving_number}» ត្រូវបានកត់ត្រា និងកំពុងរង់ចាំការផ្ទៀងផ្ទាត់មុនបញ្ចូលស្តុក!"
            : "ប័ណ្ណទទួលថ្នាំចូល «{$receiving->receiving_number}» ត្រូវបានកត់ត្រា និងបញ្ចូលស្តុកដោយជោគជ័យ!";

        return redirect()->route('receivings.show', $receiving)->with('success', $message);
    }

    public function verify(Request $request, StockReceiving $receiving)
    {
        $request->validate([
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $receiving) {
                $locked = StockReceiving::where('id', $receiving->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'cancelled' || $locked->verification_status !== 'pending') {
                    throw new \Exception('ប័ណ្ណទទួលនេះមិនស្ថិតក្នុងស្ថានភាពរង់ចាំផ្ទៀងផ្ទាត់ឡើយ!');
                }

                $items = $locked->pending_items ?? [];
                if (empty($items)) {
                    throw new \Exception('មិនមានទិន្នន័យមុខថ្នាំសម្រាប់ផ្ទៀងផ្ទាត់ឡើយ!');
                }

                $warehouseId = $locked->warehouse_id ?? Warehouse::defaultMainId();
                $this->validateBatchCompatibility($items, $warehouseId);
                $this->commitItemsIntoStock($locked, $items, Auth::id());

                $locked->update([
                    'verification_status' => 'verified',
                    'verified_by'         => Auth::id(),
                    'verified_at'         => now(),
                    'verification_notes'  => $request->verification_notes,
                    'pending_items'       => null,
                ]);

                AuditLog::log('VERIFY_RECEIVE', 'StockReceiving', $locked->id, ['verification_status' => 'pending'], [
                    'receiving_number' => $locked->receiving_number,
                    'verified_by'      => Auth::id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockInSafely($receiving));

        return back()->with('success', "ប័ណ្ណទទួល «{$receiving->receiving_number}» ត្រូវបានផ្ទៀងផ្ទាត់ និងបញ្ចូលក្នុងស្តុករួចរាល់!");
    }

    public function reject(Request $request, StockReceiving $receiving)
    {
        $request->validate([
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $receiving) {
                $locked = StockReceiving::where('id', $receiving->id)->lockForUpdate()->firstOrFail();

                if ($locked->verification_status !== 'pending' || $locked->status === 'cancelled') {
                    throw new \Exception('មិនអាចបដិសេធប័ណ្ណទទួលដែលបានដោះស្រាយរួចហើយទេ!');
                }

                $locked->update([
                    'verification_status' => 'rejected',
                    'verified_by'         => Auth::id(),
                    'verified_at'         => now(),
                    'verification_notes'  => $request->verification_notes,
                ]);

                AuditLog::log('REJECT_RECEIVE', 'StockReceiving', $locked->id, ['verification_status' => 'pending'], [
                    'receiving_number'   => $locked->receiving_number,
                    'verification_notes' => $request->verification_notes,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('info', "ប័ណ្ណទទួល «{$receiving->receiving_number}» ត្រូវបានបដិសេធ!");
    }

    public function cancel(Request $request, StockReceiving $receiving)
    {
        try {
            DB::transaction(function () use ($receiving) {
                $locked = StockReceiving::where('id', $receiving->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'cancelled') {
                    throw new \Exception('ប័ណ្ណទទួលនេះត្រូវបានបោះបង់រួចហើយ!');
                }

                if ($locked->verification_status === 'verified') {
                    $this->reverseVerifiedItems(
                        $locked,
                        'StockReceivingCancel',
                        "បោះបង់ប័ណ្ណទទួលថ្នាំ [{$locked->receiving_number}]"
                    );
                }

                $locked->update([
                    'status'       => 'cancelled',
                    'cancelled_by' => Auth::id(),
                    'cancelled_at' => now(),
                ]);

                AuditLog::log('CANCEL_RECEIVE', 'StockReceiving', $locked->id, null, [
                    'receiving_number' => $locked->receiving_number,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockCancellationSafely($receiving));

        return back()->with('success', "ប័ណ្ណទទួល «{$receiving->receiving_number}» ត្រូវបានបោះបង់ដោយសុវត្ថិភាព!");
    }

    public function show(StockReceiving $receiving)
    {
        $receiving->load(['supplier', 'warehouse', 'receiver', 'verifier', 'canceller', 'items.medicine.category', 'items.batch']);
        return view('receivings.show', compact('receiving'));
    }

    private function validateBatchCompatibility(array $items, ?int $warehouseId): void
    {
        foreach ($items as $itemData) {
            $batchNumber = trim($itemData['batch_number']);
            $expDate = Carbon::parse($itemData['exp_date'])->toDateString();

            $existing = MedicineBatch::where('medicine_id', $itemData['medicine_id'])
                ->where('batch_number', $batchNumber)
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                ->first();

            if ($existing && $existing->expiration_date->toDateString() !== $expDate) {
                $med = Medicine::find($itemData['medicine_id']);
                throw new \Exception("លេខ Batch [{$batchNumber}] របស់ថ្នាំ «{$med?->name}» មានក្នុងឃ្លាំងរួចហើយជាមួយថ្ងៃផុតកំណត់ ({$existing->expiration_date->format('d/m/Y')})! សូមប្រើលេខ Batch ថ្មីបើថ្ងៃផុតកំណត់ខុសគ្នា។");
            }
        }
    }

    private function commitItemsIntoStock(StockReceiving $stockReceiving, array $items, int $actorUserId): void
    {
        $warehouseId = $stockReceiving->warehouse_id ?? Warehouse::defaultMainId();

        foreach ($items as $itemData) {
            $medicine = Medicine::findOrFail($itemData['medicine_id']);
            $previousStock = $medicine->total_stock;
            $batchNumber = trim($itemData['batch_number']);
            $qty = (int) $itemData['quantity'];
            $unitPrice = (float) $itemData['unit_price'];
            $totalPrice = $qty * $unitPrice;
            $expDate = Carbon::parse($itemData['exp_date']);
            $mfgDate = !empty($itemData['mfg_date']) ? Carbon::parse($itemData['mfg_date']) : null;

            $batch = MedicineBatch::where('medicine_id', $medicine->id)
                ->where('batch_number', $batchNumber)
                ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                ->lockForUpdate()
                ->first();

            if ($batch) {
                $batch->received_quantity += $qty;
                $batch->remaining_quantity += $qty;
                $batch->unit_cost = $unitPrice;
                $batch->supplier_id = $stockReceiving->supplier_id;
                if ($mfgDate) {
                    $batch->manufacturing_date = $mfgDate;
                }
                if ($batch->remaining_quantity > 0 && $batch->expiration_date > Carbon::today()) {
                    $batch->status = 'active';
                }
                $batch->save();
            } else {
                $batch = MedicineBatch::create([
                    'medicine_id'        => $medicine->id,
                    'warehouse_id'       => $warehouseId,
                    'supplier_id'        => $stockReceiving->supplier_id,
                    'batch_number'       => $batchNumber,
                    'manufacturing_date' => $mfgDate,
                    'expiration_date'    => $expDate,
                    'received_quantity'  => $qty,
                    'remaining_quantity' => $qty,
                    'unit_cost'          => $unitPrice,
                    'status'             => 'active',
                ]);
            }

            StockReceivingItem::create([
                'stock_receiving_id' => $stockReceiving->id,
                'medicine_id'        => $medicine->id,
                'batch_id'           => $batch->id,
                'batch_number'       => $batchNumber,
                'manufacturing_date' => $mfgDate,
                'expiration_date'    => $expDate,
                'quantity'           => $qty,
                'unit_price'         => $unitPrice,
                'total_price'        => $totalPrice,
                'notes'              => $itemData['notes'] ?? null,
            ]);

            StockMovement::create([
                'medicine_id'      => $medicine->id,
                'batch_id'         => $batch->id,
                'warehouse_id'     => $warehouseId,
                'type'             => 'RECEIVING',
                'reference_type'   => 'StockReceiving',
                'reference_id'     => $stockReceiving->id,
                'reference_number' => $stockReceiving->receiving_number,
                'quantity'         => $qty,
                'previous_stock'   => $previousStock,
                'current_stock'    => $medicine->fresh()->total_stock,
                'user_id'          => $actorUserId,
                'movement_date'    => $stockReceiving->receiving_date,
                'notes'            => "ទទួលចូលពីអ្នកផ្គត់ផ្គង់ [ប័ណ្ណលេខ៖ {$stockReceiving->receiving_number}]",
            ]);
        }
    }

    private function reverseVerifiedItems(StockReceiving $locked, string $referenceType, string $note)
    {
        $touchedBatches = collect();

        foreach ($locked->items()->get() as $item) {
            $medicine = Medicine::findOrFail($item->medicine_id);
            $prevStock = $medicine->total_stock;

            $batch = $item->batch_id
                ? MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->first()
                : null;

            if (! $batch) {
                continue;
            }

            if ($batch->remaining_quantity < $item->quantity) {
                throw new \Exception("មិនអាចកែប្រែ ឬលុបប័ណ្ណទទួលបានទេ ពីព្រោះថ្នាំ «{$medicine->name}» Batch [{$batch->batch_number}] ត្រូវបានបញ្ចេញប្រើប្រាស់ខ្លះរួចហើយ!");
            }

            $batch->received_quantity = max(0, $batch->received_quantity - $item->quantity);
            $batch->remaining_quantity -= $item->quantity;
            if ($batch->remaining_quantity <= 0) {
                $batch->remaining_quantity = 0;
                $batch->status = 'depleted';
            }
            $batch->save();

            StockMovement::create([
                'medicine_id'      => $medicine->id,
                'batch_id'         => $batch->id,
                'warehouse_id'     => $batch->warehouse_id,
                'type'             => 'ADJUSTMENT_OUT',
                'reference_type'   => $referenceType,
                'reference_id'     => $locked->id,
                'reference_number' => $locked->receiving_number,
                'quantity'         => -$item->quantity,
                'previous_stock'   => $prevStock,
                'current_stock'    => $medicine->fresh()->total_stock,
                'user_id'          => Auth::id(),
                'movement_date'    => Carbon::today()->toDateString(),
                'notes'            => $note,
            ]);

            $touchedBatches->push($batch);
        }

        return $touchedBatches;
    }

    private function deleteBatchIfUnusedAndEmpty(MedicineBatch $batch, int $excludedReceivingId): void
    {
        $freshBatch = MedicineBatch::whereKey($batch->id)->first();
        if (! $freshBatch || $freshBatch->received_quantity > 0 || $freshBatch->remaining_quantity !== 0) {
            return;
        }

        $hasOtherReferences = StockReceivingItem::where('batch_id', $freshBatch->id)
            ->where('stock_receiving_id', '!=', $excludedReceivingId)
            ->exists()
            || $freshBatch->issuingItems()->exists()
            || $freshBatch->adjustmentItems()->exists()
            || StockTransferItem::where('source_batch_id', $freshBatch->id)
                ->orWhere('destination_batch_id', $freshBatch->id)
                ->exists();

        if (! $hasOtherReferences) {
            $freshBatch->delete();
        }
    }
}
