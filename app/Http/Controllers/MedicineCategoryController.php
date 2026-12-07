<?php

namespace App\Http\Controllers;

use App\Models\MedicineCategory;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class MedicineCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicineCategory::withCount('medicines');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $categories = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['nullable', 'string', 'max:50', 'unique:medicine_categories,code'],
            'description' => ['nullable', 'string'],
            'status'      => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'សូមបញ្ចូលឈ្មោះប្រភេទថ្នាំ',
            'code.unique'   => 'កូដប្រភេទថ្នាំនេះមានរួចហើយ',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $nextNum = (MedicineCategory::max('id') ?? 0) + 1;
            while (MedicineCategory::where('code', 'CAT-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT))->exists()) {
                $nextNum++;
            }
            $code = 'CAT-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        }

        $category = MedicineCategory::create([
            'name'        => $request->name,
            'code'        => strtoupper(trim($code)),
            'description' => $request->description,
            'status'      => $request->status,
        ]);

        AuditLog::log('CREATE', 'MedicineCategories', $category->id, null, $category->toArray());

        return redirect()->route('categories.index')
            ->with('success', "ប្រភេទថ្នាំ «{$category->name}» ត្រូវបានបង្កើតដោយជោគជ័យ!");
    }

    public function edit(MedicineCategory $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, MedicineCategory $category)
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'code'        => ['required', 'string', 'max:50', 'unique:medicine_categories,code,' . $category->id],
            'description' => ['nullable', 'string'],
            'status'      => ['required', 'in:active,inactive'],
        ]);

        $old = $category->toArray();

        $category->update([
            'name'        => $request->name,
            'code'        => strtoupper(trim($request->code)),
            'description' => $request->description,
            'status'      => $request->status,
        ]);

        AuditLog::log('UPDATE', 'MedicineCategories', $category->id, $old, $category->toArray());

        return redirect()->route('categories.index')
            ->with('success', "ប្រភេទថ្នាំ «{$category->name}» ត្រូវបានកែប្រែដោយជោគជ័យ!");
    }

    public function destroy(MedicineCategory $category)
    {
        if ($category->medicines()->count() > 0) {
            return back()->with('error', "មិនអាចលុបប្រភេទថ្នាំ «{$category->name}» បានទេ ពីព្រោះមានថ្នាំចំនួន {$category->medicines()->count()} កំពុងប្រើប្រាស់ប្រភេទនេះ!");
        }

        $name = $category->name;
        $category->delete();

        AuditLog::log('DELETE', 'MedicineCategories', null, ['name' => $name]);

        return redirect()->route('categories.index')
            ->with('success', "ប្រភេទថ្នាំ «{$name}» ត្រូវបានលុបចេញដោយជោគជ័យ!");
    }
}
