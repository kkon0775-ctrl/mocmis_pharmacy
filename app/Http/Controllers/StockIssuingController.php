<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\Setting;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockIssuingController extends Controller
{
    public function index(Request $request)
    {
        $query = StockIssuing::with(['warehouse', 'issuer', 'approver', 'items.medicine.category', 'items.batch']);

        // Department staff see only the issuing records made by their department.
        $user = $request->user();
        if ($user && !$user->hasFullDepartmentAccess()) {
            $query->whereIn('issued_by', $this->departmentUserIds($user));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('issuing_number', 'like', "%{$search}%")
                    ->orWhere('receiving_department', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department')) {
            $query->where('receiving_department', $request->department);
        }

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('items.medicine', fn($mq) => $mq->where('category_id', $request->category_id));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('issuing_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('issuing_date', '<=', $request->to_date);
        }

        $issuings = $query->latest('issuing_date')->latest('id')->paginate(12)->withQueryString();
        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get();
        $departments = $this->hospitalDepartments();

        return view('issuings.index', compact('issuings', 'departments', 'categories'));
    }

    public function create()
    {
        $medicines = Medicine::active()
            ->with(['category', 'activeBatches'])
            ->get()
            ->filter(fn($m) => $m->available_stock > 0)
            ->values();

        $categories = MedicineCategory::active()
            ->with(['medicines' => fn($q) => $q->active()->with('activeBatches')->orderBy('name', 'asc')])
            ->orderBy('name', 'asc')
            ->get();

        $warehouses = Warehouse::active()->orderedForSelection()->get();
        $departments = $this->hospitalDepartments();
        $defaultNumber = StockIssuing::generateNumber();
        $requireApproval = Setting::getBool('require_issuing_approval', false);

        return view('issuings.create', compact(
            'medicines',
            'categories',
            'warehouses',
            'departments',
            'defaultNumber',
            'requireApproval'
        ));
    }

    private function hospitalDepartments(): array
    {
        return [
            'ផ្នែកជំងឺក្រៅ (OPD Consultation)',
            'ផ្នែកជំងឺសម្រាកពេទ្យ (IPD Ward)',
            'ផ្នែកសង្គ្រោះបន្ទាន់ (Emergency / ER)',
            'ផ្នែកសង្គ្រោះបន្ទាន់កម្រិតធ្ងន់ (ICU)',
            'ផ្នែកសម្ភព និងរោគស្ត្រី (Maternity & Gynecology)',
            'ផ្នែកវះកាត់ (Operation Theater / OT)',
            'ផ្នែកសុខភាពមាត់ធ្មេញ (Dental Clinic)',
            'ឱសថស្ថានមន្ទីរពេទ្យ (Hospital Pharmacy Unit)',
            'ផ្នែកជំងឺកុមារ (Pediatrics)',
            'ផ្នែកជំងឺឆ្លង (Infectious Diseases)',
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'receiving_department' => ['required', 'string', 'max:255'],
            'warehouse_id'         => ['nullable', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'issuing_date'         => ['required', 'date'],
            'purpose'              => ['nullable', 'string', 'max:255'],
            'notes'                => ['nullable', 'string'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.medicine_id'  => ['required', 'exists:medicines,id'],
            'items.*.batch_id'     => ['nullable', 'exists:medicine_batches,id'],
            'items.*.quantity'     => ['required', 'integer', 'min:1'],
        ], [
            'receiving_department.required' => 'សូមបញ្ជាក់ផ្នែក ឬអគារទទួលថ្នាំ',
            'issuing_date.required'         => 'សូមបញ្ជាក់កាលបរិច្ឆេទបញ្ចេញថ្នាំ',
            'items.required'                => 'សូមជ្រើសរើសថ្នាំ និងកញ្ចប់ (Batch) យ៉ាងហោចណាស់មួយ',
            'items.*.quantity.min'          => 'ចំនួនបញ្ចេញត្រូវតែចាប់ពី ១ ឡើងទៅ',
        ]);

        $requireApproval = Setting::getBool('require_issuing_approval', false);
        $warehouseId = $request->warehouse_id ? (int) $request->warehouse_id : Warehouse::defaultMainId();

        try {
            $issuing = StockIssuing::executeWithDocumentLock('issuing', function (int $attempt) use ($request, $requireApproval, $warehouseId) {
                $issuingNumber = StockIssuing::generateNumber($attempt);

                if ($requireApproval) {
                    $this->validateRequestedStock($request->items, $warehouseId);

                    $stockIssuing = StockIssuing::create([
                        'issuing_number'       => $issuingNumber,
                        'warehouse_id'         => $warehouseId,
                        'issuing_date'         => $request->issuing_date,
                        'receiving_department' => $request->receiving_department,
                        'purpose'              => $request->purpose,
                        'issued_by'            => auth()->id(),
                        'notes'                => $request->notes,
                        'pending_items'        => array_values($request->items),
                        'status'               => 'completed',
                        'approval_status'      => 'pending',
                    ]);

                    AuditLog::log('REQUEST_ISSUE', 'StockIssuing', $stockIssuing->id, null, [
                        'issuing_number'       => $stockIssuing->issuing_number,
                        'receiving_department' => $stockIssuing->receiving_department,
                        'items_count'          => count($request->items),
                    ]);

                    return $stockIssuing;
                }

                $stockIssuing = StockIssuing::create([
                    'issuing_number'       => $issuingNumber,
                    'warehouse_id'         => $warehouseId,
                    'issuing_date'         => $request->issuing_date,
                    'receiving_department' => $request->receiving_department,
                    'purpose'              => $request->purpose,
                    'issued_by'            => auth()->id(),
                    'approved_by'          => auth()->id(),
                    'approved_at'          => now(),
                    'notes'                => $request->notes,
                    'status'               => 'completed',
                    'approval_status'      => 'approved',
                ]);

                $this->executeItemDeductions($stockIssuing, $request->items, $warehouseId, auth()->id());

                AuditLog::log('STOCK_ISSUE', 'StockIssuing', $stockIssuing->id, null, [
                    'issuing_number'       => $stockIssuing->issuing_number,
                    'receiving_department' => $stockIssuing->receiving_department,
                    'items_count'          => $stockIssuing->items()->count(),
                ]);

                return $stockIssuing;
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['stock_error' => $e->getMessage()]);
        }

        if ($issuing->status === 'completed' && $issuing->approval_status === 'approved') {
            DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockOutSafely($issuing));
        }

        $msg = $issuing->approval_status === 'pending'
            ? "សំណើបញ្ចេញថ្នាំ «{$issuing->issuing_number}» ត្រូវបានបង្កើត និងកំពុងរង់ចាំការអនុម័ត!"
            : "ប័ណ្ណបញ្ចេញថ្នាំ «{$issuing->issuing_number}» ត្រូវបានដំណើរការ និងកាត់ស្តុកតាមគោលការណ៍ FEFO ដោយជោគជ័យ!";

        return redirect()->route('issuings.show', $issuing)->with('success', $msg);
    }

    public function approve(Request $request, StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $issuing) {
                $locked = StockIssuing::where('id', $issuing->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'cancelled' || $locked->approval_status !== 'pending') {
                    throw new \Exception('ប័ណ្ណបញ្ចេញនេះមិនស្ថិតក្នុងស្ថានភាពរង់ចាំការអនុម័តឡើយ!');
                }

                $items = $locked->pending_items ?? [];
                if (empty($items)) {
                    throw new \Exception('មិនមានទិន្នន័យថ្នាំសម្រាប់បញ្ចេញឡើយ!');
                }

                $warehouseId = $locked->warehouse_id ?? Warehouse::defaultMainId();
                $this->executeItemDeductions($locked, $items, $warehouseId, auth()->id());

                $locked->update([
                    'approval_status' => 'approved',
                    'approved_by'     => auth()->id(),
                    'approved_at'     => now(),
                    'approval_notes'  => $request->approval_notes,
                    'pending_items'   => null,
                ]);

                AuditLog::log('APPROVE_ISSUE', 'StockIssuing', $locked->id, ['approval_status' => 'pending'], [
                    'issuing_number' => $locked->issuing_number,
                    'approved_by'    => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockOutSafely($issuing));

        return back()->with('success', "ប័ណ្ណបញ្ចេញ «{$issuing->issuing_number}» ត្រូវបានអនុម័ត និងកាត់ស្តុកតាម FEFO រួចរាល់!");
    }

    public function reject(Request $request, StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $issuing) {
                $locked = StockIssuing::where('id', $issuing->id)->lockForUpdate()->firstOrFail();

                if ($locked->approval_status !== 'pending' || $locked->status === 'cancelled') {
                    throw new \Exception('មិនអាចបដិសេធប័ណ្ណបញ្ចេញដែលបានដោះស្រាយរួចហើយទេ!');
                }

                $locked->update([
                    'approval_status' => 'rejected',
                    'approved_by'     => auth()->id(),
                    'approved_at'     => now(),
                    'approval_notes'  => $request->approval_notes,
                ]);

                AuditLog::log('REJECT_ISSUE', 'StockIssuing', $locked->id, ['approval_status' => 'pending'], [
                    'issuing_number' => $locked->issuing_number,
                    'approval_notes' => $request->approval_notes,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('info', "ប័ណ្ណបញ្ចេញ «{$issuing->issuing_number}» ត្រូវបានបដិសេធ!");
    }

    public function cancel(Request $request, StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        try {
            DB::transaction(function () use ($issuing) {
                $locked = StockIssuing::where('id', $issuing->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'cancelled') {
                    throw new \Exception('ប័ណ្ណបញ្ចេញនេះត្រូវបានបោះបង់រួចហើយ!');
                }

                if ($locked->approval_status === 'approved') {
                    foreach ($locked->items()->get() as $item) {
                        $medicine = Medicine::findOrFail($item->medicine_id);
                        $prevStock = $medicine->total_stock;

                        $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->firstOrFail();
                        $batch->remaining_quantity += $item->quantity;
                        if ($batch->remaining_quantity > 0) {
                            $batch->status = $batch->expiration_date > Carbon::today() ? 'active' : 'expired';
                        }
                        $batch->save();

                        StockMovement::create([
                            'medicine_id'      => $medicine->id,
                            'batch_id'         => $batch->id,
                            'warehouse_id'     => $batch->warehouse_id,
                            'type'             => 'ADJUSTMENT_IN',
                            'reference_type'   => 'StockIssuingCancel',
                            'reference_id'     => $locked->id,
                            'reference_number' => $locked->issuing_number,
                            'quantity'         => $item->quantity,
                            'previous_stock'   => $prevStock,
                            'current_stock'    => $medicine->fresh()->total_stock,
                            'user_id'          => auth()->id(),
                            'movement_date'    => Carbon::today()->toDateString(),
                            'notes'            => "បោះបង់ប័ណ្ណបញ្ចេញថ្នាំ និងប្រគល់ស្តុកត្រឡប់វិញ [{$locked->issuing_number}]",
                        ]);
                    }
                }

                $locked->update([
                    'status'       => 'cancelled',
                    'cancelled_by' => auth()->id(),
                    'cancelled_at' => now(),
                ]);

                AuditLog::log('CANCEL_ISSUE', 'StockIssuing', $locked->id, null, [
                    'issuing_number' => $locked->issuing_number,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn() => app(TelegramNotificationService::class)->sendStockCancellationSafely($issuing));

        return back()->with('success', "ប័ណ្ណបញ្ចេញ «{$issuing->issuing_number}» ត្រូវបានបោះបង់ និងសងស្តុកត្រឡប់វិញដោយជោគជ័យ!");
    }

    public function edit(StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        if ($issuing->status === 'cancelled') {
            return redirect()->route('issuings.show', $issuing)
                ->with('error', 'មិនអាចកែប្រែប័ណ្ណបញ្ចេញដែលបានបោះបង់រួចហើយទេ!');
        }

        $issuing->load('items.medicine', 'items.batch');
        $departments = $this->hospitalDepartments();

        return view('issuings.edit', compact('issuing', 'departments'));
    }

    public function update(Request $request, StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        if ($issuing->status === 'cancelled') {
            return back()->with('error', 'មិនអាចកែប្រែប័ណ្ណបញ្ចេញដែលបានបោះបង់រួចហើយទេ!');
        }

        $request->validate([
            'receiving_department' => ['required', 'string', 'max:255'],
            'issuing_date'         => ['required', 'date'],
            'purpose'              => ['nullable', 'string', 'max:255'],
            'notes'                => ['nullable', 'string'],
        ], [
            'receiving_department.required' => 'សូមបញ្ជាក់ផ្នែក ឬអគារទទួលថ្នាំ',
            'issuing_date.required'         => 'សូមបញ្ជាក់កាលបរិច្ឆេទបញ្ចេញថ្នាំ',
        ]);

        try {
            DB::transaction(function () use ($request, $issuing) {
                $locked = StockIssuing::where('id', $issuing->id)->lockForUpdate()->firstOrFail();

                $old = [
                    'receiving_department' => $locked->receiving_department,
                    'issuing_date'         => $locked->issuing_date?->toDateString(),
                    'purpose'              => $locked->purpose,
                    'notes'                => $locked->notes,
                ];

                $locked->update([
                    'receiving_department' => $request->receiving_department,
                    'issuing_date'         => $request->issuing_date,
                    'purpose'              => $request->purpose,
                    'notes'                => $request->notes,
                ]);

                StockMovement::where('reference_type', 'StockIssuing')
                    ->where('reference_id', $locked->id)
                    ->update(['movement_date' => $request->issuing_date]);

                AuditLog::log('UPDATE_ISSUE', 'StockIssuing', $locked->id, $old, [
                    'issuing_number'       => $locked->issuing_number,
                    'receiving_department' => $locked->receiving_department,
                    'issuing_date'         => $request->issuing_date,
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['stock_error' => $e->getMessage()]);
        }

        return redirect()->route('issuings.show', $issuing)
            ->with('success', "ប័ណ្ណបញ្ចេញ «{$issuing->issuing_number}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        $number = $issuing->issuing_number;

        try {
            DB::transaction(function () use ($issuing) {
                $locked = StockIssuing::where('id', $issuing->id)->lockForUpdate()->firstOrFail();
                $items = $locked->items()->get();
                $totalQuantity = (int) $items->sum('quantity');

                if ($locked->status !== 'cancelled' && $locked->approval_status === 'approved') {
                    foreach ($items as $item) {
                        $medicine = Medicine::find($item->medicine_id);
                        $batch = MedicineBatch::where('id', $item->batch_id)->lockForUpdate()->first();

                        if (!$medicine || !$batch) {
                            continue;
                        }

                        $previousStock = $medicine->total_stock;

                        $batch->remaining_quantity += $item->quantity;
                        if ($batch->remaining_quantity > 0 && $batch->expiration_date > Carbon::today()) {
                            $batch->status = 'active';
                        }
                        $batch->save();

                        StockMovement::create([
                            'medicine_id'      => $medicine->id,
                            'batch_id'         => $batch->id,
                            'warehouse_id'     => $batch->warehouse_id,
                            'type'             => 'ADJUSTMENT_IN',
                            'reference_type'   => 'StockIssuingDelete',
                            'reference_id'     => $locked->id,
                            'reference_number' => $locked->issuing_number,
                            'quantity'         => $item->quantity,
                            'previous_stock'   => $previousStock,
                            'current_stock'    => $medicine->fresh()->total_stock,
                            'user_id'          => auth()->id(),
                            'movement_date'    => Carbon::today()->toDateString(),
                            'notes'            => "លុបប័ណ្ណបញ្ចេញថ្នាំ និងប្រគល់ស្តុកត្រឡប់វិញ [{$locked->issuing_number}]",
                        ]);
                    }
                }

                StockMovement::where('reference_type', 'StockIssuing')
                    ->where('reference_id', $locked->id)
                    ->delete();

                $locked->items()->delete();

                AuditLog::log('DELETE_ISSUE', 'StockIssuing', null, [
                    'issuing_number'       => $locked->issuing_number,
                    'receiving_department' => $locked->receiving_department,
                    'issuing_date'         => $locked->issuing_date?->toDateString(),
                    'items_count'          => $items->count(),
                    'total_quantity'       => $totalQuantity,
                ]);

                $locked->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('issuings.index')
            ->with('success', "ប័ណ្ណបញ្ចេញ «{$number}» ត្រូវបានលុប និងសងស្តុកត្រឡប់វិញដោយជោគជ័យ!");
    }

    public function show(StockIssuing $issuing)
    {
        $this->authorizeIssuingAccess($issuing);

        $issuing->load(['warehouse', 'issuer', 'approver', 'canceller', 'items.medicine.category', 'items.batch']);
        return view('issuings.show', compact('issuing'));
    }

    /**
     * Block a staff member from a record made by another department.
     * Full-access roles (admin, pharmacist) pass.
     */
    private function authorizeIssuingAccess(StockIssuing $issuing): void
    {
        $user = auth()->user();

        if (!$user || $user->hasFullDepartmentAccess()) {
            return;
        }

        if (!$this->departmentUserIds($user)->contains($issuing->issued_by)) {
            abort(403, 'You do not have permission to access this record.');
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function departmentUserIds(User $user)
    {
        if (!$user->hasApprovedDepartment()) {
            return collect();
        }

        return User::where('department_id', $user->department_id)->pluck('id');
    }

    private function validateRequestedStock(array $items, ?int $warehouseId): void
    {
        $today = Carbon::today();
        foreach ($items as $itemData) {
            $qtyToIssue = (int) $itemData['quantity'];
            $medicine = Medicine::findOrFail($itemData['medicine_id']);

            if (!empty($itemData['batch_id'])) {
                $batch = MedicineBatch::where('id', $itemData['batch_id'])
                    ->where('medicine_id', $medicine->id)
                    ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                    ->firstOrFail();

                if ($batch->expiration_date <= $today) {
                    throw new \Exception("មិនអាចបញ្ចេញថ្នាំ «{$medicine->name}» ពីកញ្ចប់ Batch [{$batch->batch_number}] បានឡើយ ពីព្រោះថ្នាំនេះបានផុតកំណត់!");
                }

                if ($batch->remaining_quantity < $qtyToIssue) {
                    throw new \Exception("ស្តុកមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» ក្នុង Batch [{$batch->batch_number}]!");
                }
            } else {
                $totalAvailable = (int) MedicineBatch::where('medicine_id', $medicine->id)
                    ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                    ->where('status', 'active')
                    ->where('remaining_quantity', '>', 0)
                    ->where('expiration_date', '>', $today)
                    ->sum('remaining_quantity');

                if ($totalAvailable < $qtyToIssue) {
                    throw new \Exception("ស្តុកមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» (ស្តុកអាចបញ្ចេញនៅសល់ {$totalAvailable} {$medicine->unit})!");
                }
            }
        }
    }

    private function executeItemDeductions(StockIssuing $stockIssuing, array $items, ?int $warehouseId, int $actorUserId): void
    {
        $today = Carbon::today();

        foreach ($items as $itemData) {
            $qtyToIssue = (int) $itemData['quantity'];
            $medicine = Medicine::findOrFail($itemData['medicine_id']);

            if (!empty($itemData['batch_id'])) {
                $batch = MedicineBatch::where('id', $itemData['batch_id'])
                    ->where('medicine_id', $medicine->id)
                    ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($batch->expiration_date <= $today) {
                    throw new \Exception("មិនអាចបញ្ចេញថ្នាំ «{$medicine->name}» ពីកញ្ចប់ Batch [{$batch->batch_number}] បានឡើយ ពីព្រោះថ្នាំនេះបានផុតកំណត់តាំងពីថ្ងៃ {$batch->expiration_date->format('d/m/Y')}!");
                }

                if (Setting::getBool('enable_fefo_enforcement', true)) {
                    $earlierBatch = MedicineBatch::where('medicine_id', $medicine->id)
                        ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                        ->where('status', 'active')
                        ->where('remaining_quantity', '>', 0)
                        ->where('expiration_date', '>', $today)
                        ->where('expiration_date', '<', $batch->expiration_date)
                        ->orderBy('expiration_date', 'asc')
                        ->first();

                    if ($earlierBatch) {
                        throw new \Exception("គោលការណ៍ FEFO តម្រូវឱ្យបញ្ចេញ Batch [{$earlierBatch->batch_number}] (ផុតកំណត់ {$earlierBatch->expiration_date->format('d/m/Y')}) មុន Batch [{$batch->batch_number}] សម្រាប់ថ្នាំ «{$medicine->name}»!");
                    }
                }

                if ($batch->remaining_quantity < $qtyToIssue) {
                    throw new \Exception("ស្តុកមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» ក្នុងកញ្ចប់ Batch [{$batch->batch_number}] (នៅសល់តែ {$batch->remaining_quantity} {$medicine->unit} ប៉ុណ្ណោះ ប៉ុន្តែទាមទារបញ្ចេញ {$qtyToIssue} {$medicine->unit})!");
                }

                $this->deductFromBatch($stockIssuing, $medicine, $batch, $qtyToIssue, $stockIssuing->issuing_date->toDateString(), $itemData['notes'] ?? null, $actorUserId);
            } else {
                $batches = MedicineBatch::where('medicine_id', $medicine->id)
                    ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId))
                    ->where('status', 'active')
                    ->where('remaining_quantity', '>', 0)
                    ->where('expiration_date', '>', $today)
                    ->orderBy('expiration_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalAvailable = (int) $batches->sum('remaining_quantity');

                if ($totalAvailable < $qtyToIssue) {
                    throw new \Exception("ស្តុកមិនគ្រប់គ្រាន់សម្រាប់ថ្នាំ «{$medicine->name}» (ស្តុកអាចបញ្ចេញសរុបនៅសល់ {$totalAvailable} {$medicine->unit} ប៉ុន្តែទាមទារបញ្ចេញ {$qtyToIssue} {$medicine->unit})!");
                }

                $remainingToIssue = $qtyToIssue;
                foreach ($batches as $batch) {
                    if ($remainingToIssue <= 0) {
                        break;
                    }

                    $deductQty = min((int) $batch->remaining_quantity, $remainingToIssue);
                    $this->deductFromBatch($stockIssuing, $medicine, $batch, $deductQty, $stockIssuing->issuing_date->toDateString(), $itemData['notes'] ?? null, $actorUserId);
                    $remainingToIssue -= $deductQty;
                }
            }
        }
    }

    private function deductFromBatch(
        StockIssuing $stockIssuing,
        Medicine $medicine,
        MedicineBatch $batch,
        int $qtyToIssue,
        string $issuingDate,
        ?string $notes = null,
        ?int $actorUserId = null
    ): void {
        $previousStock = $medicine->total_stock;
        $batch->remaining_quantity -= $qtyToIssue;

        if ($batch->remaining_quantity <= 0) {
            $batch->remaining_quantity = 0;
            $batch->status = 'depleted';
        }
        $batch->save();

        $currentStock = $medicine->fresh()->total_stock;

        StockIssuingItem::create([
            'stock_issuing_id' => $stockIssuing->id,
            'medicine_id'      => $medicine->id,
            'batch_id'         => $batch->id,
            'quantity'         => $qtyToIssue,
            'unit_price'       => $batch->unit_cost,
            'notes'            => $notes,
        ]);

        StockMovement::create([
            'medicine_id'      => $medicine->id,
            'batch_id'         => $batch->id,
            'warehouse_id'     => $batch->warehouse_id,
            'type'             => 'ISSUING',
            'reference_type'   => 'StockIssuing',
            'reference_id'     => $stockIssuing->id,
            'reference_number' => $stockIssuing->issuing_number,
            'quantity'         => -$qtyToIssue,
            'previous_stock'   => $previousStock,
            'current_stock'    => $currentStock,
            'user_id'          => $actorUserId ?? auth()->id(),
            'movement_date'    => $issuingDate,
            'notes'            => "បញ្ចេញទៅកាន់ [{$stockIssuing->receiving_department}] ប័ណ្ណលេខ៖ {$stockIssuing->issuing_number}",
        ]);
    }
}
