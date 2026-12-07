<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Medicine;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with(['medicine.category', 'batch', 'user']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('medicine', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                  ->orWhereHas('batch', fn ($bq) => $bq->where('batch_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('movement_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('movement_date', '<=', $request->to_date);
        }

        $movements = $query->latest('movement_date')->latest('id')->paginate(15)->withQueryString();
        $medicines = Medicine::active()->orderBy('name', 'asc')->get();

        return view('movements.index', compact('movements', 'medicines'));
    }
}
