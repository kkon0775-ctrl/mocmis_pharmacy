<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\AuditLog;
use App\Services\TelegramNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount('receivings', 'batches');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->orderBy('name', 'asc')->paginate(12)->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'           => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (is_string($value) && Supplier::nameExists($value)) {
                    $fail('ឈ្មោះក្រុមហ៊ុននេះមានក្នុងប្រព័ន្ធរួចហើយ');
                }
            }],
            'logo'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'code'           => ['nullable', 'string', 'max:50', 'unique:suppliers,code'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'email'          => ['nullable', 'email', 'max:255'],
            'address'        => ['nullable', 'string'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:active,inactive'],
        ], [
            'name.required'  => 'សូមបញ្ចូលឈ្មោះអ្នកផ្គត់ផ្គង់',
            'code.unique'    => 'កូដអ្នកផ្គត់ផ្គង់នេះមានក្នុងប្រព័ន្ធរួចហើយ',
            'logo.image'     => 'Logo ត្រូវតែជារូបភាព (JPG, PNG, WEBP)',
            'logo.mimes'     => 'Logo អនុញ្ញាតតែទម្រង់ JPEG, JPG, PNG ឬ WEBP ប៉ុណ្ណោះ',
            'logo.max'       => 'ទំហំ Logo មិនត្រូវលើសពី 2MB ឡើយ',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $nextNum = (Supplier::max('id') ?? 0) + 1;
            while (Supplier::where('code', 'SUP-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT))->exists()) {
                $nextNum++;
            }
            $code = 'SUP-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        }

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('supplier-logos', 'public')
            : null;

        $supplier = Supplier::create([
            'name'           => $request->name,
            'logo'           => $logoPath,
            'code'           => strtoupper(trim($code)),
            'contact_person' => $request->contact_person,
            'phone'          => $request->phone,
            'email'          => $request->email,
            'address'        => $request->address,
            'description'    => $request->description,
            'status'         => $request->status,
        ]);

        $auditLog = AuditLog::log('CREATE', 'Suppliers', $supplier->id, null, $supplier->toArray());
        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendSupplierEventSafely(
            $supplier,
            'created',
            'audit-' . $auditLog->id
        ));

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "អ្នកផ្គត់ផ្គង់ «{$supplier->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function show(Supplier $supplier)
    {
        $supplier->load([
            'receivings' => fn ($q) => $q->latest('receiving_date')->limit(15),
            'batches.medicine'
        ]);

        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'name'           => ['required', 'string', 'max:255', function ($attribute, $value, $fail) use ($supplier) {
                if (is_string($value) && Supplier::nameExists($value, $supplier->id)) {
                    $fail('ឈ្មោះក្រុមហ៊ុននេះមានក្នុងប្រព័ន្ធរួចហើយ');
                }
            }],
            'logo'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_logo'    => ['nullable', 'boolean'],
            'code'           => ['required', 'string', 'max:50', 'unique:suppliers,code,' . $supplier->id],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:50'],
            'email'          => ['nullable', 'email', 'max:255'],
            'address'        => ['nullable', 'string'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:active,inactive'],
        ], [
            'logo.image'     => 'Logo ត្រូវតែជារូបភាព (JPG, PNG, WEBP)',
            'logo.mimes'     => 'Logo អនុញ្ញាតតែទម្រង់ JPEG, JPG, PNG ឬ WEBP ប៉ុណ្ណោះ',
            'logo.max'       => 'ទំហំ Logo មិនត្រូវលើសពី 2MB ឡើយ',
        ]);

        $old = $supplier->toArray();

        $logoPath = $supplier->logo;
        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('supplier-logos', 'public');
        }

        $supplier->update([
            'name'           => $request->name,
            'logo'           => $logoPath,
            'code'           => strtoupper(trim($request->code)),
            'contact_person' => $request->contact_person,
            'phone'          => $request->phone,
            'email'          => $request->email,
            'address'        => $request->address,
            'description'    => $request->description,
            'status'         => $request->status,
        ]);

        $auditLog = AuditLog::log('UPDATE', 'Suppliers', $supplier->id, $old, $supplier->toArray());
        $event = ($old['status'] ?? null) === 'active' && $supplier->status === 'inactive'
            ? 'deactivated'
            : 'updated';
        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendSupplierEventSafely(
            $supplier,
            $event,
            'audit-' . $auditLog->id
        ));

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "ព័ត៌មានអ្នកផ្គត់ផ្គង់ «{$supplier->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(Supplier $supplier)
    {
        if (
            $supplier->receivings()->exists()
            || $supplier->medicines()->exists()
            || $supplier->batches()->exists()
        ) {
            $supplier->update(['status' => 'inactive']);
            $auditLog = AuditLog::log('DEACTIVATE', 'Suppliers', $supplier->id, null, ['status' => 'inactive']);
            DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendSupplierEventSafely(
                $supplier,
                'deactivated',
                'audit-' . $auditLog->id
            ));

            return back()->with('info', "អ្នកផ្គត់ផ្គង់ «{$supplier->name}» មានប្រវត្តិនៃការផ្គត់ផ្គង់ថ្នាំចូលឃ្លាំង ដូច្នេះត្រូវបានប្តូរស្ថានភាពទៅជា អសកម្ម (Inactive) ដើម្បីរក្សាប្រវត្តិទិន្នន័យ។");
        }

        $name = $supplier->name;
        if ($supplier->logo) {
            Storage::disk('public')->delete($supplier->logo);
        }
        $supplier->delete();

        $auditLog = AuditLog::log('DELETE', 'Suppliers', null, ['name' => $name]);
        DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendSupplierEventSafely(
            $supplier,
            'deleted',
            'audit-' . $auditLog->id
        ));

        return redirect()->route('suppliers.index')
            ->with('success', "អ្នកផ្គត់ផ្គង់ «{$name}» ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }
}
