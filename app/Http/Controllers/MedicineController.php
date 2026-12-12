<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\AuditLog;
use App\Models\Supplier;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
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
        $companies = Supplier::orderBy('name')->get(['id', 'name']);
        $nextCode = Medicine::generateNextCode();

        return view('medicines.create', compact('categories', 'companies', 'nextCode'));
    }

    public function store(Request $request)
    {
        $this->normalizeBarcode($request);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'code'            => ['nullable', 'string', 'max:50', 'unique:medicines,code'],
            'barcode'         => ['nullable', 'string', 'max:100', Rule::unique('medicines', 'barcode')],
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
            'manufacturer_id.exists' => 'ក្រុមហ៊ុនផលិតដែលបានជ្រើសរើសមិនមានក្នុងប្រព័ន្ធទេ',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $code = Medicine::generateNextCode();
        }

        $medicine = Medicine::create([
            'code'            => strtoupper(trim($code)),
            'barcode'         => $data['barcode'] ?? null,
            'name'            => $request->name,
            'generic_name'    => $request->generic_name,
            'brand_name'      => $request->brand_name,
            'manufacturer_id' => $data['manufacturer_id'] ?? null,
            'category_id'     => $request->category_id,
            'dosage_form'      => $request->dosage_form,
            'strength'         => $request->strength,
            'appearance_notes' => $request->filled('appearance_notes') ? trim($request->appearance_notes) : null,
            'unit'             => $request->unit,
            'min_stock_level' => $request->min_stock_level,
            'description'     => $request->description,
            'status'          => $request->status,
        ]);

        AuditLog::log('CREATE', 'Medicines', $medicine->id, null, $medicine->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "ថ្នាំ «{$medicine->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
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
        $companies = Supplier::orderBy('name')->get(['id', 'name']);

        return view('medicines.edit', compact('medicine', 'categories', 'companies'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $this->normalizeBarcode($request);

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'code'            => ['required', 'string', 'max:50', 'unique:medicines,code,' . $medicine->id],
            'barcode'         => ['nullable', 'string', 'max:100', Rule::unique('medicines', 'barcode')->ignore($medicine->id)],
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
            'barcode.unique' => 'លេខ Barcode នេះត្រូវបានប្រើសម្រាប់ថ្នាំផ្សេងរួចហើយ',
            'manufacturer_id.exists' => 'ក្រុមហ៊ុនផលិតដែលបានជ្រើសរើសមិនមានក្នុងប្រព័ន្ធទេ',
        ]);

        $old = $medicine->toArray();

        $medicine->update([
            'code'            => strtoupper(trim($request->code)),
            'barcode'         => array_key_exists('barcode', $data) ? $data['barcode'] : $medicine->barcode,
            'name'            => $request->name,
            'generic_name'    => $request->generic_name,
            'brand_name'      => $request->brand_name,
            'manufacturer_id' => array_key_exists('manufacturer_id', $data) ? $data['manufacturer_id'] : $medicine->manufacturer_id,
            'category_id'     => $request->category_id,
            'dosage_form'      => $request->dosage_form,
            'strength'         => $request->strength,
            'appearance_notes' => $request->filled('appearance_notes') ? trim($request->appearance_notes) : null,
            'unit'             => $request->unit,
            'min_stock_level' => $request->min_stock_level,
            'description'     => $request->description,
            'status'          => $request->status,
        ]);

        AuditLog::log('UPDATE', 'Medicines', $medicine->id, $old, $medicine->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "ព័ត៌មានថ្នាំ «{$medicine->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function generateBarcode(): JsonResponse
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $barcode = '200' . str_pad((string) random_int(0, 999_999_999), 9, '0', STR_PAD_LEFT);
            $barcode .= $this->ean13CheckDigit($barcode);

            if (!Medicine::where('barcode', $barcode)->exists()) {
                return response()->json(['barcode' => $barcode]);
            }
        }

        return response()->json([
            'message' => 'មិនអាចបង្កើត Barcode ថ្មីបានទេ សូមសាកល្បងម្ដងទៀត។',
        ], 503);
    }

    public function storeCompany(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', $this->uniqueCompanyNameRule()],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $name = trim($data['name']);

        $nextNumber = (Supplier::max('id') ?? 0) + 1;
        do {
            $code = 'SUP-' . str_pad((string) $nextNumber++, 3, '0', STR_PAD_LEFT);
        } while (Supplier::where('code', $code)->exists());

        try {
            $company = Supplier::create([
                'name' => $name,
                'code' => $code,
                'status' => 'active',
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (Supplier::nameExists($name)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'name' => ['ក្រុមហ៊ុននេះមានក្នុងបញ្ជីរួចហើយ។ សូមជ្រើសរើសក្រុមហ៊ុនដែលមានស្រាប់។'],
                    ],
                ], 422);
            }

            throw $exception;
        }

        AuditLog::log('CREATE', 'Suppliers', $company->id, null, $company->toArray());

        return response()->json([
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
            ],
        ], 201);
    }

    private function normalizeBarcode(Request $request): void
    {
        $barcode = $request->input('barcode');
        if (is_string($barcode)) {
            $barcode = trim($barcode);
            $request->merge(['barcode' => $barcode === '' ? null : $barcode]);
        }
    }

    private function uniqueCompanyNameRule(?int $exceptId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($exceptId): void {
            if (is_string($value) && Supplier::nameExists($value, $exceptId)) {
                $fail('ក្រុមហ៊ុននេះមានក្នុងបញ្ជីរួចហើយ។ សូមជ្រើសរើសក្រុមហ៊ុនដែលមានស្រាប់។');
            }
        };
    }

    private function ean13CheckDigit(string $digits): int
    {
        $sum = 0;
        foreach (str_split($digits) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10;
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
