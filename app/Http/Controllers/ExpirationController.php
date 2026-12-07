<?php

namespace App\Http\Controllers;

use App\Models\MedicineBatch;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExpirationController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $nearDays = Setting::getInt('near_expiry_days', 90);
        $tab = $request->input('tab', 'all_alerts'); // all_alerts, expired, 30_days, 60_days, 90_days

        // Base query for batches with positive remaining quantity
        $baseQuery = MedicineBatch::with(['medicine.category', 'supplier'])
            ->where('remaining_quantity', '>', 0);

        // Alert category counts
        $expiredCount = (clone $baseQuery)->where('expiration_date', '<=', $today)->count();
        $expiring30Count = (clone $baseQuery)->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays(30)])->count();
        $expiring60Count = (clone $baseQuery)->whereBetween('expiration_date', [$today->copy()->addDays(31), $today->copy()->addDays(60)])->count();
        $expiring90Count = (clone $baseQuery)->whereBetween('expiration_date', [$today->copy()->addDays(61), $today->copy()->addDays(90)])->count();

        $query = clone $baseQuery;

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'like', "%{$search}%")
                  ->orWhereHas('medicine', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        switch ($tab) {
            case 'expired':
                $query->where('expiration_date', '<=', $today);
                break;
            case '30_days':
                $query->whereBetween('expiration_date', [$today->copy()->addDay(), $today->copy()->addDays(30)]);
                break;
            case '60_days':
                $query->whereBetween('expiration_date', [$today->copy()->addDays(31), $today->copy()->addDays(60)]);
                break;
            case '90_days':
                $query->whereBetween('expiration_date', [$today->copy()->addDays(61), $today->copy()->addDays(90)]);
                break;
            default: // all_alerts: expired or expiring within configured near_expiry_days
                $query->where('expiration_date', '<=', $today->copy()->addDays($nearDays));
                break;
        }

        $batches = $query->orderBy('expiration_date', 'asc')->paginate(15)->withQueryString();

        return view('expiration.index', compact(
            'batches',
            'tab',
            'expiredCount',
            'expiring30Count',
            'expiring60Count',
            'expiring90Count'
        ));
    }
}
