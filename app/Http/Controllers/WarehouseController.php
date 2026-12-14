<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $query = Warehouse::withCount(['batches', 'outgoingTransfers', 'incomingTransfers'])
            ->withSum(['batches as total_stock' => fn ($q) => $q->where('remaining_quantity', '>', 0)], 'remaining_quantity');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $warehouses = $query->orderByRaw("CASE WHEN type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('name', 'asc')
            ->paginate(12)
            ->withQueryString();

        return view('warehouses.index', compact('warehouses'));
    }

    public function create()
    {
        $nextCode = Warehouse::generateNextCode();
        return view('warehouses.create', compact('nextCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'        => ['nullable', 'string', 'max:50', 'unique:warehouses,code'],
            'name'        => ['required', 'string', 'max:255'],
            'type'        => ['required', 'in:main,general_pharmacy,oi_pharmacy,sub'],
            'location'    => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ], [
            'name.required' => 'សូមបញ្ចូលឈ្មោះឃ្លាំងឱសថ',
            'type.required' => 'សូមជ្រើសរើសប្រភេទឃ្លាំង',
        ]);

        $code = !empty($validated['code'])
            ? strtoupper(trim($validated['code']))
            : Warehouse::generateNextCode();

        $warehouse = Warehouse::create([
            'code'        => $code,
            'name'        => $validated['name'],
            'type'        => $validated['type'],
            'location'    => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        AuditLog::log('CREATE', 'Warehouses', $warehouse->id, null, $warehouse->toArray());

        return redirect()->route('warehouses.index')
            ->with('success', "ឃ្លាំង «{$warehouse->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'code'        => ['required', 'string', 'max:50', 'unique:warehouses,code,' . $warehouse->id],
            'name'        => ['required', 'string', 'max:255'],
            'type'        => ['required', 'in:main,general_pharmacy,oi_pharmacy,sub'],
            'location'    => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $old = $warehouse->toArray();

        $warehouse->update([
            'code'        => strtoupper(trim($validated['code'])),
            'name'        => $validated['name'],
            'type'        => $validated['type'],
            'location'    => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        AuditLog::log('UPDATE', 'Warehouses', $warehouse->id, $old, $warehouse->toArray());

        return redirect()->route('warehouses.index')
            ->with('success', "ព័ត៌មានឃ្លាំង «{$warehouse->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(Warehouse $warehouse)
    {
        if ($warehouse->type === 'main') {
            return back()->with('error', 'មិនអាចលុបឃ្លាំងមេបានឡើយ!');
        }

        if ($warehouse->batches()->exists()) {
            return back()->with('error', "មិនអាចលុបឃ្លាំង «{$warehouse->name}» បានទេ ពីព្រោះនៅមានទិន្នន័យ Batch ភ្ជាប់នឹងឃ្លាំងនេះ!");
        }

        if ($warehouse->outgoingTransfers()->exists() || $warehouse->incomingTransfers()->exists()) {
            return back()->with('error', "មិនអាចលុបឃ្លាំង «{$warehouse->name}» បានទេ ពីព្រោះមានប័ណ្ណផ្ទេរភ្ជាប់នឹងឃ្លាំងនេះ!");
        }

        $name = $warehouse->name;
        $old = $warehouse->toArray();

        $warehouse->delete();

        AuditLog::log('DELETE', 'Warehouses', null, $old);

        return redirect()->route('warehouses.index')
            ->with('success', "ឃ្លាំង «{$name}» ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }

    public function toggleActive(Warehouse $warehouse)
    {
        if ($warehouse->is_active && $warehouse->batches()->where('remaining_quantity', '>', 0)->exists()) {
            return back()->with('error', "មិនអាចផ្អាកឃ្លាំង «{$warehouse->name}» បានទេ ពីព្រោះនៅមានស្តុកថ្នាំក្នុងឃ្លាំងនេះ!");
        }

        $warehouse->is_active = !$warehouse->is_active;
        $warehouse->save();

        AuditLog::log('TOGGLE_ACTIVE', 'Warehouses', $warehouse->id, null, ['is_active' => $warehouse->is_active]);

        return back()->with('success', "ស្ថានភាពឃ្លាំង «{$warehouse->name}» ត្រូវបានធ្វើបច្ចុប្បន្នភាព!");
    }
}
