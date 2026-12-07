<?php

namespace App\Http\Controllers;

use App\Models\MedicineBatch;
use App\Models\Medicine;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MedicineBatchController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicineBatch::with(['medicine.category', 'supplier']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('medicine', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $batches = $query->orderBy('expiration_date', 'asc')->paginate(15)->withQueryString();
        $medicines = Medicine::active()->orderBy('name', 'asc')->get();

        return view('batches.index', compact('batches', 'medicines'));
    }

    public function updateStatus(Request $request, MedicineBatch $batch)
    {
        $request->validate([
            'status' => ['required', 'in:active,depleted,expired,quarantined'],
        ]);

        if ($request->status === 'active' && $batch->expiration_date <= Carbon::today()) {
            return back()->with('error', "មិនអាចប្តូរស្ថានភាពកញ្ចប់ Batch [{$batch->batch_number}] ទៅជា សកម្ម (Active) បានឡើយ ពីព្រោះកញ្ចប់នេះផុតកំណត់ត្រឹមថ្ងៃ {$batch->expiration_date->format('d/m/Y')} ឬមុននេះ!");
        }

        $oldStatus = $batch->status;
        $batch->status = $request->status;
        $batch->save();

        AuditLog::log('UPDATE_STATUS', 'MedicineBatches', $batch->id, ['status' => $oldStatus], ['status' => $batch->status]);

        return back()->with('success', "ស្ថានភាពកញ្ចប់ Batch [{$batch->batch_number}] ត្រូវបានផ្លាស់ប្តូរទៅជា «{$batch->status}» ដោយជោគជ័យ!");
    }
}
