<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineRequest;
use App\Models\MedicineRequestItem;
use App\Models\Setting;
use App\Models\StockIssuingItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicineRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicineRequest::with(['warehouse', 'requester', 'approver', 'items.medicine']);

        // Department staff see only the requests made by their department.
        $user = $request->user();
        if ($user && !$user->hasFullDepartmentAccess()) {
            $query->whereIn('requested_by', $this->departmentUserIds($user));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('period_label', 'like', "%{$search}%")
                  ->orWhere('department_name', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('request_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('request_date', '<=', $request->to_date);
        }

        $requests = $query->latest('request_date')->latest('id')->paginate(12)->withQueryString();

        return view('requests.index', compact('requests'));
    }

    private function usageByMedicine90d()
    {
        $usageSince = Carbon::today()->subDays(90);

        return StockIssuingItem::selectRaw('medicine_id, SUM(quantity) as total_issued')
            ->whereHas('issuing', fn ($q) => $q->where('status', 'completed')->whereDate('issuing_date', '>=', $usageSince))
            ->groupBy('medicine_id')
            ->pluck('total_issued', 'medicine_id');
    }

    public function create()
    {
        $scheduleMode = Setting::get('request_schedule_mode', 'quarterly');
        $defaultNumber = MedicineRequest::generateNumber();
        $warehouses = Warehouse::active()->orderedForSelection()->get();
        $usageByMedicine = $this->usageByMedicine90d();

        $medicines = Medicine::active()
            ->with(['category', 'batches' => fn ($q) => $q->where('remaining_quantity', '>', 0)])
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($m) use ($usageByMedicine) {
                $m->recent_usage_90d = (int) ($usageByMedicine[$m->id] ?? 0);
                return $m;
            });

        $currentQuarter = 'Q' . Carbon::today()->quarter . '-' . Carbon::today()->year;

        return view('requests.create', compact(
            'medicines',
            'warehouses',
            'defaultNumber',
            'scheduleMode',
            'currentQuarter'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'request_type'              => ['required', 'in:quarterly,additional_shortage'],
            'period_label'              => ['nullable', 'string', 'max:100'],
            'request_date'              => ['required', 'date'],
            'needed_by_date'            => ['nullable', 'date', 'after_or_equal:request_date'],
            'warehouse_id'              => ['nullable', 'exists:warehouses,id'],
            'department_name'           => ['nullable', 'string', 'max:255'],
            'priority'                  => ['required', 'in:normal,high,urgent'],
            'submit_mode'               => ['nullable', 'in:draft,submitted'],
            'notes'                     => ['nullable', 'string'],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.medicine_id'       => ['required', 'exists:medicines,id'],
            'items.*.requested_quantity'=> ['required', 'integer', 'min:1'],
        ], [
            'request_type.required'               => 'សូមជ្រើសរើសប្រភេទសំណើ',
            'request_date.required'               => 'សូមបញ្ជាក់កាលបរិច្ឆេទស្នើសុំ',
            'items.required'                      => 'សូមបញ្ចូលថ្នាំយ៉ាងហោចណាស់មួយមុខ',
            'items.*.requested_quantity.min'      => 'ចំនួនស្នើសុំត្រូវតែចាប់ពី ១ ឡើងទៅ',
        ]);

        $usageByMedicine = $this->usageByMedicine90d();

        $medRequest = MedicineRequest::executeWithDocumentLock('request', function (int $attempt) use ($request, $usageByMedicine) {
            $status = $request->input('submit_mode', 'submitted') === 'draft' ? 'draft' : 'submitted';

            $medRequest = MedicineRequest::create([
                'request_number'  => MedicineRequest::generateNumber($attempt),
                'request_type'    => $request->request_type,
                'period_label'    => $request->period_label,
                'request_date'    => $request->request_date,
                'needed_by_date'  => $request->needed_by_date,
                'warehouse_id'    => $request->warehouse_id ?? Warehouse::defaultMainId(),
                'department_name' => $request->department_name,
                'priority'        => $request->priority,
                'status'          => $status,
                'requested_by'    => auth()->id(),
                'notes'           => $request->notes,
            ]);

            foreach ($request->items as $itemData) {
                $medicine = Medicine::with('batches')->findOrFail($itemData['medicine_id']);
                $currentStock = $medicine->total_stock;
                $recentUsage = (int) ($usageByMedicine[$medicine->id] ?? 0);
                $isPrioritized = !empty($itemData['is_prioritized'])
                    || $medicine->stock_status !== 'in_stock'
                    || $recentUsage > 0;

                MedicineRequestItem::create([
                    'medicine_request_id'    => $medRequest->id,
                    'medicine_id'            => $medicine->id,
                    'current_stock_snapshot' => $currentStock,
                    'avg_usage_snapshot'     => $recentUsage,
                    'requested_quantity'     => (int) $itemData['requested_quantity'],
                    'is_prioritized'         => $isPrioritized,
                    'notes'                  => $itemData['notes'] ?? null,
                ]);
            }

            AuditLog::log('CREATE', 'MedicineRequests', $medRequest->id, null, [
                'request_number' => $medRequest->request_number,
                'request_type'   => $medRequest->request_type,
                'status'         => $medRequest->status,
                'items_count'    => count($request->items),
            ]);

            return $medRequest;
        });

        if ($medRequest->status === 'submitted') {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medRequest));
        }

        return redirect()->route('requests.show', $medRequest)
            ->with('success', "ប័ណ្ណសំណើថ្នាំ «{$medRequest->request_number}» ត្រូវបានរក្សាទុកដោយជោគជ័យ!");
    }

    public function edit(MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        if ($medicineRequest->status !== 'draft') {
            return redirect()->route('requests.show', $medicineRequest)
                ->with('error', 'អាចកែប្រែបានតែសំណើដែលនៅជាសេចក្តីព្រាង (Draft) ប៉ុណ្ណោះ!');
        }

        $medicineRequest->load('items.medicine');
        $warehouses = Warehouse::active()->orderedForSelection()->get();
        $usageByMedicine = $this->usageByMedicine90d();
        $medicines = Medicine::active()
            ->with(['category', 'batches' => fn ($q) => $q->where('remaining_quantity', '>', 0)])
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($m) use ($usageByMedicine) {
                $m->recent_usage_90d = (int) ($usageByMedicine[$m->id] ?? 0);
                return $m;
            });

        return view('requests.edit', compact('medicineRequest', 'medicines', 'warehouses'));
    }

    public function update(Request $request, MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $request->validate([
            'request_type'              => ['required', 'in:quarterly,additional_shortage'],
            'period_label'              => ['nullable', 'string', 'max:100'],
            'request_date'              => ['required', 'date'],
            'needed_by_date'            => ['nullable', 'date', 'after_or_equal:request_date'],
            'warehouse_id'              => ['nullable', 'exists:warehouses,id'],
            'department_name'           => ['nullable', 'string', 'max:255'],
            'priority'                  => ['required', 'in:normal,high,urgent'],
            'submit_mode'               => ['nullable', 'in:draft,submitted'],
            'notes'                     => ['nullable', 'string'],
            'items'                     => ['required', 'array', 'min:1'],
            'items.*.medicine_id'       => ['required', 'exists:medicines,id'],
            'items.*.requested_quantity'=> ['required', 'integer', 'min:1'],
        ]);

        $usageByMedicine = $this->usageByMedicine90d();

        try {
            $newStatus = DB::transaction(function () use ($request, $medicineRequest, $usageByMedicine) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'draft') {
                    throw new \Exception('មិនអាចកែប្រែសំណើដែលបានបញ្ជូន ឬដោះស្រាយរួចហើយបានទេ!');
                }

                $oldStatus = $locked->status;
                $newStatus = $request->input('submit_mode', 'draft') === 'submitted' ? 'submitted' : 'draft';

                $locked->update([
                    'request_type'    => $request->request_type,
                    'period_label'    => $request->period_label,
                    'request_date'    => $request->request_date,
                    'needed_by_date'  => $request->needed_by_date,
                    'warehouse_id'    => $request->warehouse_id ?? $locked->warehouse_id,
                    'department_name' => $request->department_name,
                    'priority'        => $request->priority,
                    'status'          => $newStatus,
                    'notes'           => $request->notes,
                ]);

                $locked->items()->delete();
                foreach ($request->items as $itemData) {
                    $medicine = Medicine::with('batches')->findOrFail($itemData['medicine_id']);
                    $currentStock = $medicine->total_stock;
                    $recentUsage = (int) ($usageByMedicine[$medicine->id] ?? 0);
                    $isPrioritized = !empty($itemData['is_prioritized'])
                        || $medicine->stock_status !== 'in_stock'
                        || $recentUsage > 0;

                    MedicineRequestItem::create([
                        'medicine_request_id'    => $locked->id,
                        'medicine_id'            => $medicine->id,
                        'current_stock_snapshot' => $currentStock,
                        'avg_usage_snapshot'     => $recentUsage,
                        'requested_quantity'     => (int) $itemData['requested_quantity'],
                        'is_prioritized'         => $isPrioritized,
                        'notes'                  => $itemData['notes'] ?? null,
                    ]);
                }

                AuditLog::log('UPDATE', 'MedicineRequests', $locked->id, ['status' => $oldStatus], [
                    'request_number' => $locked->request_number,
                    'status'         => $newStatus,
                    'items_count'    => count($request->items),
                ]);

                return $newStatus;
            });
        } catch (\Exception $e) {
            return redirect()->route('requests.show', $medicineRequest)
                ->with('error', $e->getMessage());
        }

        if ($newStatus === 'submitted') {
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medicineRequest));
        }

        return redirect()->route('requests.show', $medicineRequest)
            ->with('success', "ប័ណ្ណសំណើ «{$medicineRequest->request_number}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function updatePhdPermission(Request $request, MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $validated = $request->validate([
            'phd_permission_status'    => ['required', 'in:not_recorded,pending_phd,granted'],
            'phd_permission_date'      => ['nullable', 'date'],
            'phd_permission_reference' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($medicineRequest, $validated) {
            $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

            $old = [
                'phd_permission_status'    => $locked->phd_permission_status,
                'phd_permission_date'      => $locked->phd_permission_date?->toDateString(),
                'phd_permission_reference' => $locked->phd_permission_reference,
            ];

            $locked->update($validated);

            AuditLog::log('RECORD_PHD_PERMISSION', 'MedicineRequests', $locked->id, $old, $validated);
        });

        return back()->with('success', 'កំណត់ត្រាការអនុញ្ញាតពីប្រធានមន្ទីរសុខាភិបាលខេត្ត (PHD) ត្រូវបានរក្សាទុក!');
    }

    public function destroy(MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $number = $medicineRequest->request_number;

        try {
            DB::transaction(function () use ($medicineRequest) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();
                $itemsCount = $locked->items()->count();

                $locked->items()->delete();

                AuditLog::log('DELETE', 'MedicineRequests', null, [
                    'request_number' => $locked->request_number,
                    'request_type'   => $locked->request_type,
                    'status'         => $locked->status,
                    'items_count'    => $itemsCount,
                ]);

                $locked->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('requests.index')
            ->with('success', "ប័ណ្ណសំណើថ្នាំ «{$number}» ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }

    public function show(Request $request, MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $medicineRequest->load(['warehouse', 'requester', 'approver', 'items.medicine.category']);

        if ($request->boolean('print')) {
            return view('requests.print', compact('medicineRequest'));
        }

        return view('requests.show', compact('medicineRequest'));
    }

    public function submit(MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        try {
            DB::transaction(function () use ($medicineRequest) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'draft') {
                    throw new \Exception('សំណើនេះមិនមែនជាសេចក្តីព្រាងទេ!');
                }

                $locked->update(['status' => 'submitted']);
                AuditLog::log('SUBMIT', 'MedicineRequests', $locked->id, ['status' => 'draft'], ['status' => 'submitted']);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medicineRequest));

        return back()->with('success', "សំណើ «{$medicineRequest->request_number}» ត្រូវបានបញ្ជូនសុំការអនុម័ត!");
    }

    public function approve(Request $request, MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $validated = $request->validate([
            'approved_quantities'   => ['nullable', 'array'],
            'approved_quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($medicineRequest, $validated) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['submitted', 'draft'], true)) {
                    throw new \Exception('សំណើនេះត្រូវបានដោះស្រាយរួចហើយ!');
                }

                $oldStatus = $locked->status;

                foreach ($locked->items()->get() as $item) {
                    $qty = $validated['approved_quantities'][$item->id] ?? $item->requested_quantity;
                    $item->update(['approved_quantity' => (int) $qty]);
                }

                $locked->update([
                    'status'      => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                AuditLog::log('APPROVE', 'MedicineRequests', $locked->id, ['status' => $oldStatus], [
                    'request_number' => $locked->request_number,
                    'status'         => 'approved',
                    'approved_by'    => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medicineRequest));

        return back()->with('success', "សំណើថ្នាំ «{$medicineRequest->request_number}» ត្រូវបានអនុម័តដោយជោគជ័យ!");
    }

    public function reject(Request $request, MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($request, $medicineRequest) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['submitted', 'draft'], true)) {
                    throw new \Exception('មិនអាចបដិសេធសំណើដែលបានដោះស្រាយរួចហើយទេ!');
                }

                $oldStatus = $locked->status;

                $locked->update([
                    'status'           => 'rejected',
                    'approved_by'      => auth()->id(),
                    'approved_at'      => now(),
                    'rejection_reason' => $request->rejection_reason,
                ]);

                AuditLog::log('REJECT', 'MedicineRequests', $locked->id, ['status' => $oldStatus], [
                    'request_number'   => $locked->request_number,
                    'status'           => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medicineRequest));

        return back()->with('info', "សំណើ «{$medicineRequest->request_number}» ត្រូវបានបដិសេធ!");
    }

    public function fulfill(MedicineRequest $medicineRequest)
    {
        $this->authorizeRequestAccess($medicineRequest);

        try {
            DB::transaction(function () use ($medicineRequest) {
                $locked = MedicineRequest::where('id', $medicineRequest->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'approved') {
                    throw new \Exception('មានតែសំណើដែលបានអនុម័តប៉ុណ្ណោះទើបអាចសម្គាល់ថាបានបំពេញ!');
                }

                $locked->update(['status' => 'fulfilled']);
                AuditLog::log('FULFILL', 'MedicineRequests', $locked->id, ['status' => 'approved'], ['status' => 'fulfilled']);
            });
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($medicineRequest));

        return back()->with('success', "សំណើ «{$medicineRequest->request_number}» ត្រូវបានសម្គាល់ថាបំពេញរួចរាល់!");
    }

    /**
     * Block a staff member from a request made by another department.
     * Full-access roles (admin, pharmacist) pass.
     */
    private function authorizeRequestAccess(MedicineRequest $medicineRequest): void
    {
        $user = auth()->user();

        if (!$user || $user->hasFullDepartmentAccess()) {
            return;
        }

        if (!$this->departmentUserIds($user)->contains($medicineRequest->requested_by)) {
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
}
