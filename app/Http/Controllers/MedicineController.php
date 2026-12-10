<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\AuditLog;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $query = Medicine::with('category', 'batches');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('appearance_notes', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('brand_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('stock_status')) {
            $query->filterByStockStatus((string) $request->stock_status);
        }

        $medicines = $query->orderBy('name', 'asc')->paginate(12)->withQueryString();

        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get();

        return view('medicines.index', compact('medicines', 'categories'));
    }

    public function create()
    {
        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get();
        $companies = Supplier::active()->orderBy('name', 'asc')->get();
        $canManageSuppliers = auth()->user()->hasPermission('suppliers.manage');
        $nextCode = Medicine::generateNextCode();

        return view('medicines.create', compact('categories', 'companies', 'canManageSuppliers', 'nextCode'));
    }

    public function store(Request $request)
    {
        $this->normalizeBarcodeInput($request);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'code'            => ['nullable', 'string', 'max:50', 'unique:medicines,code'],
            'barcode'         => ['nullable', 'string', 'max:100', 'unique:medicines,barcode'],
            'generic_name'    => ['nullable', 'string', 'max:255'],
            'brand_name'      => ['nullable', 'string', 'max:255'],
            'manufacturer_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'category_id'     => ['required', 'exists:medicine_categories,id'],
            'dosage_form'      => ['nullable', 'string', 'max:100'],
            'strength'         => ['nullable', 'string', 'max:100'],
            'appearance_notes' => ['nullable', 'string', 'max:255'],
            'unit'             => ['required', 'string', 'max:100'],
            'min_stock_level' => ['required', 'integer', 'min:0'],
            'description'     => ['nullable', 'string'],
            'status'          => ['required', 'in:active,inactive'],
        ], [
            'name.required'        => 'សូមបញ្ចូលឈ្មោះថ្នាំ',
            'category_id.required' => 'សូមជ្រើសរើសប្រភេទថ្នាំ',
            'unit.required'        => 'សូមបញ្ចូលឯកតារាប់',
            'barcode.unique'       => 'លេខ Barcode នេះត្រូវបានប្រើសម្រាប់ថ្នាំផ្សេងរួចហើយ',
        ]);

        $code = $data['code'] ?? null;
        if (empty($code)) {
            $code = Medicine::generateNextCode();
        }

        $medicine = Medicine::create([
            'code'            => strtoupper(trim($code)),
            'barcode'         => $data['barcode'] ?? null,
            'name'            => $data['name'],
            'generic_name'    => $data['generic_name'] ?? null,
            'brand_name'      => $data['brand_name'] ?? null,
            'manufacturer_id' => $data['manufacturer_id'] ?? null,
            'category_id'     => $data['category_id'],
            'dosage_form'      => $data['dosage_form'] ?? null,
            'strength'         => $data['strength'] ?? null,
            'appearance_notes' => isset($data['appearance_notes']) ? trim($data['appearance_notes']) : null,
            'unit'             => $data['unit'],
            'min_stock_level' => $data['min_stock_level'],
            'description'     => $data['description'] ?? null,
            'status'          => $data['status'],
        ]);

        AuditLog::log('CREATE', 'Medicines', $medicine->id, null, $medicine->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "ថ្នាំ «{$medicine->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function generateBarcode(): JsonResponse
    {
        do {
            $payload = '20' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $barcode = $payload . self::ean13CheckDigit($payload);
        } while (Medicine::where('barcode', $barcode)->exists());

        return response()->json(['barcode' => $barcode]);
    }

    public function searchCompanies(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $companies = Supplier::active()
            ->when($data['q'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%' . trim($search) . '%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json($companies);
    }

    public function storeCompany(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Supplier::nameExists((string) $value)) {
                        $fail('ឈ្មោះក្រុមហ៊ុននេះមានក្នុងប្រព័ន្ធរួចហើយ (មិនគិតអក្សរធំ/តូច និងចន្លោះទទេ)។');
                    }
                },
            ],
        ]);

        $nextNum = (Supplier::max('id') ?? 0) + 1;
        do {
            $code = 'SUP-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (Supplier::where('code', $code)->exists());

        $supplier = Supplier::create([
            'name' => $data['name'],
            'code' => $code,
            'status' => 'active',
        ]);

        AuditLog::log('CREATE', 'Suppliers', $supplier->id, null, $supplier->toArray());

        return response()->json([
            'id' => $supplier->id,
            'name' => $supplier->name,
        ], 201);
    }

    private static function normalizeBarcode(?string $barcode): ?string
    {
        $normalized = preg_replace('/[\s-]+/u', '', trim($barcode ?? '')) ?? '';

        return $normalized === '' ? null : mb_strtoupper($normalized, 'UTF-8');
    }

    private function normalizeBarcodeInput(Request $request): void
    {
        if (!$request->exists('barcode')) {
            return;
        }

        $barcode = $request->input('barcode');
        if (!is_string($barcode) && $barcode !== null) {
            $validator = Validator::make(['barcode' => $barcode], [
                'barcode' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $errors = $validator->errors()->messages();
                $response = $request->expectsJson()
                    ? response()->json([
                        'message' => $validator->errors()->first(),
                        'errors' => $errors,
                    ], 422)
                    : null;

                throw new ValidationException($validator, $response);
            }
        }

        $request->merge(['barcode' => self::normalizeBarcode($barcode)]);
    }

    private static function ean13CheckDigit(string $payload): int
    {
        $sum = 0;
        foreach (str_split($payload) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10;
    }

    public function show(Medicine $medicine)
    {
        $medicine->load([
            'category',
            'manufacturer',
            'batches.supplier',
            'batches.warehouse',
            'stockMovements.user',
            'receivingItems.receiving.supplier',
            'issuingItems.issuing'
        ]);

        $similarMedicines = $medicine->similarMedicines();

        return view('medicines.show', compact('medicine', 'similarMedicines'));
    }

    public function edit(Medicine $medicine)
    {
        $categories = MedicineCategory::active()->orderBy('name', 'asc')->get();
        $medicine->loadMissing('manufacturer');
        $companies = Supplier::active()->orderBy('name', 'asc')->get();
        if ($medicine->manufacturer && !$companies->contains('id', $medicine->manufacturer->id)) {
            $companies->prepend($medicine->manufacturer);
        }
        $canManageSuppliers = auth()->user()->hasPermission('suppliers.manage');

        return view('medicines.edit', compact('medicine', 'categories', 'companies', 'canManageSuppliers'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $this->normalizeBarcodeInput($request);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'code'            => ['required', 'string', 'max:50', 'unique:medicines,code,' . $medicine->id],
            'barcode'         => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('medicines', 'barcode')->ignore($medicine->id)],
            'generic_name'    => ['nullable', 'string', 'max:255'],
            'brand_name'      => ['nullable', 'string', 'max:255'],
            'manufacturer_id' => ['sometimes', 'nullable', 'integer', 'exists:suppliers,id'],
            'category_id'     => ['required', 'exists:medicine_categories,id'],
            'dosage_form'      => ['nullable', 'string', 'max:100'],
            'strength'         => ['nullable', 'string', 'max:100'],
            'appearance_notes' => ['nullable', 'string', 'max:255'],
            'unit'             => ['required', 'string', 'max:100'],
            'min_stock_level' => ['required', 'integer', 'min:0'],
            'description'     => ['nullable', 'string'],
            'status'          => ['required', 'in:active,inactive'],
        ]);

        $old = $medicine->toArray();

        $medicine->update([
            'code'            => strtoupper(trim($data['code'])),
            'barcode'         => array_key_exists('barcode', $data) ? $data['barcode'] : $medicine->barcode,
            'name'            => $data['name'],
            'generic_name'    => $data['generic_name'] ?? null,
            'brand_name'      => $data['brand_name'] ?? null,
            'manufacturer_id' => array_key_exists('manufacturer_id', $data) ? $data['manufacturer_id'] : $medicine->manufacturer_id,
            'category_id'     => $data['category_id'],
            'dosage_form'      => $data['dosage_form'] ?? null,
            'strength'         => $data['strength'] ?? null,
            'appearance_notes' => isset($data['appearance_notes']) ? trim($data['appearance_notes']) : null,
            'unit'             => $data['unit'],
            'min_stock_level' => $data['min_stock_level'],
            'description'     => $data['description'] ?? null,
            'status'          => $data['status'],
        ]);

        AuditLog::log('UPDATE', 'Medicines', $medicine->id, $old, $medicine->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "ព័ត៌មានថ្នាំ «{$medicine->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(Medicine $medicine)
    {
        // Safety check: Prevent deletion if active stock exists
        if ($medicine->total_stock > 0) {
            return back()->with('error', "មិនអាចលុបថ្នាំ «{$medicine->name}» បានឡើយ ពីព្រោះនៅមានស្តុកចំនួន {$medicine->total_stock} {$medicine->unit} ក្នុងឃ្លាំង!");
        }

        if ($medicine->stockMovements()->exists()) {
            // Soft deactivate to preserve audit trail
            $medicine->update(['status' => 'inactive']);
            return back()->with('info', "ថ្នាំ «{$medicine->name}» មានប្រវត្តិចលនាស្តុក ដូច្នេះត្រូវបានប្តូរស្ថានភាពទៅជា អសកម្ម (Inactive) ដើម្បីរក្សាប្រវត្តិទិន្នន័យ។");
        }

        $name = $medicine->name;
        $medicine->delete();

        AuditLog::log('DELETE', 'Medicines', null, ['name' => $name]);

        return redirect()->route('medicines.index')
            ->with('success', "ថ្នាំ «{$name}» ត្រូវបានលុបចេញពីប្រព័ន្ធដោយជោគជ័យ!");
    }
}
