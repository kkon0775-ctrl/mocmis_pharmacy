<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class DepartmentController extends Controller
{
    /**
     * Department overview: unlocked modules for the user's assigned department.
     */
    public function show(Request $request, Department $department)
    {
        Gate::authorize('view', $department);

        $user = $request->user();
        $today = Carbon::today();

        $issuingQuery = StockIssuing::query()
            ->where('receiving_department', $department->name)
            ->where('status', '!=', 'cancelled');

        $stats = [
            'issuing_count' => (clone $issuingQuery)->count(),
            'issued_this_month' => (clone $issuingQuery)->whereDate('issuing_date', '>=', $today->copy()->startOfMonth())->count(),
            'issued_quantity' => (int) StockIssuingItem::query()
                ->whereHas('issuing', fn ($q) => $q->where('receiving_department', $department->name)
                    ->where('status', '!=', 'cancelled')
                    ->where('approval_status', 'approved'))
                ->sum('quantity'),
            'last_issuing_date' => (clone $issuingQuery)->max('issuing_date'),
        ];

        $recentIssuings = (clone $issuingQuery)
            ->with('issuer')
            ->withCount('items')
            ->latest('issuing_date')
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        $modules = $this->departmentModules($user, $department);

        return view('departments.show', compact('department', 'stats', 'recentIssuings', 'modules'));
    }

    /**
     * Department reports: every query is scoped to the department of the route.
     */
    public function reports(Request $request, Department $department)
    {
        Gate::authorize('viewReports', $department);

        $fromDate = $request->input('from_date', Carbon::today()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', Carbon::today()->toDateString());

        $issuings = $this->departmentIssuingQuery($department, $fromDate, $toDate)
            ->with('issuer')
            ->withCount('items')
            ->withSum('items', 'quantity')
            ->latest('issuing_date')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $totals = [
            'issuings' => $issuings->total(),
            'items' => (int) StockIssuingItem::query()
                ->whereHas('issuing', fn ($q) => $this->applyIssuingScope($q, $department, $fromDate, $toDate))
                ->count(),
            'quantity' => (int) StockIssuingItem::query()
                ->whereHas('issuing', fn ($q) => $this->applyIssuingScope($q, $department, $fromDate, $toDate))
                ->sum('quantity'),
        ];

        return view('departments.reports', compact('department', 'issuings', 'totals', 'fromDate', 'toDate'));
    }

    /**
     * Department CSV export. Cannot be widened with URL parameters.
     */
    public function export(Request $request, Department $department): Response
    {
        Gate::authorize('viewReports', $department);

        $fromDate = $request->input('from_date', Carbon::today()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', Carbon::today()->toDateString());

        $issuings = $this->departmentIssuingQuery($department, $fromDate, $toDate)
            ->with('issuer')
            ->withCount('items')
            ->withSum('items', 'quantity')
            ->latest('issuing_date')
            ->latest('id')
            ->get();

        $fileName = 'OMCMIS_Department_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $department->code) . '_' . date('Ymd_His') . '.csv';

        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF");

        fputcsv($file, ['ល.រ', 'លេខប័ណ្ណ', 'កាលបរិច្ឆេទ', 'ផ្នែកទទួល', 'គោលបំណង', 'ចំនួនមុខថ្នាំ', 'ចំនួនសរុប', 'អ្នកបញ្ចេញ', 'ស្ថានភាព']);

        foreach ($issuings as $index => $issuing) {
            fputcsv($file, array_map([ReportController::class, 'sanitizeCsvCell'], [
                $index + 1,
                $issuing->issuing_number,
                $issuing->issuing_date?->format('d/m/Y') ?? '',
                $issuing->receiving_department,
                $issuing->purpose ?? '',
                $issuing->items_count ?? 0,
                $issuing->items_sum_quantity ?? 0,
                $issuing->issuer?->name ?? '',
                $issuing->status_badge['text'] ?? $issuing->status,
            ]));
        }

        rewind($file);
        $csvContent = stream_get_contents($file);
        fclose($file);

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function departmentIssuingQuery(Department $department, string $fromDate, string $toDate)
    {
        return StockIssuing::query()->where(
            fn ($q) => $this->applyIssuingScope($q, $department, $fromDate, $toDate)
        );
    }

    private function applyIssuingScope($query, Department $department, string $fromDate, string $toDate)
    {
        return $query->where('receiving_department', $department->name)
            ->where('status', '!=', 'cancelled')
            ->whereDate('issuing_date', '>=', $fromDate)
            ->whereDate('issuing_date', '<=', $toDate);
    }

    /**
     * @return array<int, array{title: string, description: string, url: string, icon: string}>
     */
    private function departmentModules($user, Department $department): array
    {
        $candidates = [
            ['icon' => 'medicines', 'title' => 'គ្រប់គ្រងថ្នាំ / Medicine Management', 'description' => 'បញ្ជីឱសថ និងប្រភេទឱសថ', 'route' => 'medicines.index', 'permission' => 'medicines.view', 'params' => []],
            ['icon' => 'receiving', 'title' => 'ទទួលថ្នាំចូល / Stock Receiving', 'description' => 'ទទួលឱសថចូលឃ្លាំង', 'route' => 'receivings.index', 'permission' => 'stock.receive', 'params' => []],
            ['icon' => 'issuing', 'title' => 'បញ្ចេញថ្នាំ / Stock Issuing', 'description' => 'បញ្ចេញឱសថទៅផ្នែក', 'route' => 'issuings.index', 'permission' => 'stock.issue', 'params' => []],
            ['icon' => 'requests', 'title' => 'សំណើសុំថ្នាំ / Medicine Requests', 'description' => 'សំណើសុំថ្នាំរបស់ផ្នែក', 'route' => 'requests.index', 'permission' => 'requests.manage', 'params' => []],
            ['icon' => 'reports', 'title' => 'របាយការណ៍ផ្នែក / Department Reports', 'description' => 'របាយការណ៍បញ្ចេញថ្នាំតាមផ្នែក', 'route' => 'departments.reports', 'permission' => 'reports.view', 'params' => ['department' => $department]],
        ];

        $modules = [];

        foreach ($candidates as $candidate) {
            if (!$user->hasPermission($candidate['permission'])) {
                continue;
            }

            $modules[] = [
                'icon' => $candidate['icon'],
                'title' => $candidate['title'],
                'description' => $candidate['description'],
                'url' => route($candidate['route'], $candidate['params']),
            ];
        }

        return $modules;
    }
}
