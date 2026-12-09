<?php

namespace App\Console\Commands;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Services\TelegramBotService;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use LengthException;

class PharmacyMonthlyReportCommand extends Command
{
    private const KHMER_MONTHS = [
        1 => 'មករា',
        2 => 'កុម្ភៈ',
        3 => 'មីនា',
        4 => 'មេសា',
        5 => 'ឧសភា',
        6 => 'មិថុនា',
        7 => 'កក្កដា',
        8 => 'សីហា',
        9 => 'កញ្ញា',
        10 => 'តុលា',
        11 => 'វិច្ឆិកា',
        12 => 'ធ្នូ',
    ];

    protected $signature = 'pharmacy:monthly-report {--date= : Period end date used for testing}';
    protected $description = 'Send the previous completed month pharmacy report to Telegram';

    public function handle(TelegramNotificationService $notifications): int
    {
        $anchor = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Phnom_Penh')
            : Carbon::now('Asia/Phnom_Penh');

        $from = $anchor->copy()->subMonthNoOverflow()->startOfMonth();
        $to = $anchor->copy()->subMonthNoOverflow()->endOfMonth();
        $today = Carbon::today('Asia/Phnom_Penh');

        $receivings = $this->completedReceivings($from, $to);
        $issuings = $this->approvedIssuings($from, $to);
        $receivingCount = (clone $receivings)->count();
        $issuingCount = (clone $issuings)->count();
        $receivedItems = StockReceivingItem::with(['medicine', 'receiving.supplier'])
            ->whereIn('stock_receiving_id', (clone $receivings)->select('id'))
            ->get();
        $issuedItems = StockIssuingItem::with(['medicine', 'issuing'])
            ->whereIn('stock_issuing_id', (clone $issuings)->select('id'))
            ->get();
        $movementCount = StockMovement::whereDate('movement_date', '>=', $from->toDateString())
            ->whereDate('movement_date', '<=', $to->toDateString())
            ->count();

        $medicines = Medicine::with('batches')->orderBy('name')->get();
        $activeMedicines = $medicines->where('status', 'active')->values();
        $lowStock = $activeMedicines
            ->filter(fn (Medicine $medicine): bool => $medicine->stock_status === 'low_stock')
            ->values();
        $outOfStock = $activeMedicines
            ->filter(fn (Medicine $medicine): bool => $medicine->stock_status === 'out_of_stock')
            ->values();
        $closingStock = $this->closingStockByMedicine($medicines, $to);
        $expiry = $this->expiryBuckets($today);

        $periodKey = $from->format('Y-m');
        $periodLabel = 'ខែ' . self::KHMER_MONTHS[(int) $from->format('n')] . ' ឆ្នាំ ' . $from->format('Y')
            . ' (' . $from->format('F Y') . ')';
        $header = '<b>📊 របាយការណ៍ឱសថប្រចាំខែ</b>' . "\n"
            . '📅 រយៈពេល៖ ' . TelegramBotService::escape($periodLabel) . "\n"
            . '🕒 គិតត្រឹម៖ ' . TelegramBotService::escape($today->format('d/m/Y'));

        $lines = [
            '',
            '<b>📌 សេចក្តីសង្ខេប</b>',
            '• ឱសថបានចុះបញ្ជី៖ ' . TelegramBotService::escape($medicines->count()) . ' មុខ',
            '• ប័ណ្ណទទួលចូលដែលបានផ្ទៀងផ្ទាត់៖ ' . TelegramBotService::escape($receivingCount),
            '• ប័ណ្ណបញ្ចេញដែលបានអនុម័ត៖ ' . TelegramBotService::escape($issuingCount),
            '• បរិមាណទទួលចូល៖ ' . TelegramBotService::escape($this->quantityByUnit($receivedItems)),
            '• បរិមាណបញ្ចេញ៖ ' . TelegramBotService::escape($this->quantityByUnit($issuedItems)),
            '• ចលនាស្តុកសរុប៖ ' . TelegramBotService::escape($movementCount) . ' កំណត់ត្រា',
            '',
            '<b>📥 ទទួលចូលតាមឱសថ</b>',
            ...$this->receivingSummaryLines($receivedItems),
            '',
            '<b>📤 បញ្ចេញតាមឱសថ និងផ្នែក</b>',
            ...$this->issuingSummaryLines($issuedItems),
            '',
            '<b>📦 ស្តុកសល់ចុងខែ តាមឱសថ</b>',
            ...$this->closingStockLines($closingStock['items']),
        ];

        if ($closingStock['fallback_count'] > 0) {
            $lines[] = 'ℹ️ ឱសថគ្មានប្រវត្តិចលនាសម្រាប់គណនាស្តុកចុងខែ៖ '
                . TelegramBotService::escape($closingStock['fallback_count'])
                . ' មុខ (ប្រើសមតុល្យស្តុកបច្ចុប្បន្នជំនួស)';
        }

        $lines = [
            ...$lines,
            '• ស្តុកសរុបតាមឯកតា៖ ' . TelegramBotService::escape($this->formatUnitTotals($closingStock['totals'])),
            '',
            '<b>🚨 ស្ថានភាពស្តុកបច្ចុប្បន្ន</b>',
            '• ស្តុកទាប៖ ' . TelegramBotService::escape($lowStock->count()) . ' មុខ',
            ...$this->stockAlertLines($lowStock),
            '• អស់ស្តុក៖ ' . TelegramBotService::escape($outOfStock->count()) . ' មុខ',
            ...$this->stockAlertLines($outOfStock),
            '',
            '<b>⏳ តាមដានថ្ងៃផុតកំណត់ (តាមចំនួន Batch)</b>',
            '• ផុតកំណត់ហើយ៖ ' . TelegramBotService::escape($expiry['expired']->count()) . ' Batch',
            ...$this->expiryLines($expiry['expired']),
            '• ផុតកំណត់ក្នុង 1–30 ថ្ងៃ៖ ' . TelegramBotService::escape($expiry['within_30']->count()) . ' Batch',
            ...$this->expiryLines($expiry['within_30']),
            '• ផុតកំណត់ក្នុង 31–60 ថ្ងៃ៖ ' . TelegramBotService::escape($expiry['within_60']->count()) . ' Batch',
            ...$this->expiryLines($expiry['within_60']),
            '• ផុតកំណត់ក្នុង 61–90 ថ្ងៃ៖ ' . TelegramBotService::escape($expiry['within_90']->count()) . ' Batch',
            ...$this->expiryLines($expiry['within_90']),
            '• សរុបក្នុង 60 ថ្ងៃ៖ ' . TelegramBotService::escape($expiry['within_30']->count() + $expiry['within_60']->count()) . ' Batch',
            '• សរុបក្នុង 90 ថ្ងៃ៖ ' . TelegramBotService::escape(
                $expiry['within_30']->count() + $expiry['within_60']->count() + $expiry['within_90']->count()
            ) . ' Batch',
            '',
            '<b>✅ ការណែនាំ</b>',
            ...$this->recommendations($lowStock, $outOfStock, $expiry),
        ];

        try {
            $messages = $this->chunkMessages($header, $lines);
        } catch (LengthException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $sent = $notifications->sendReportOnce($periodKey, $messages);
        $this->info("Monthly report for {$periodKey}: " . ($sent ? 'delivery succeeded.' : 'delivery failed or is already in progress; safe rerun is available.'));

        return $sent ? self::SUCCESS : self::FAILURE;
    }

    private function completedReceivings(Carbon $from, Carbon $to): Builder
    {
        return StockReceiving::query()
            ->whereDate('receiving_date', '>=', $from->toDateString())
            ->whereDate('receiving_date', '<=', $to->toDateString())
            ->where('status', '!=', 'cancelled')
            ->where('verification_status', 'verified');
    }

    private function approvedIssuings(Carbon $from, Carbon $to): Builder
    {
        return StockIssuing::query()
            ->whereDate('issuing_date', '>=', $from->toDateString())
            ->whereDate('issuing_date', '<=', $to->toDateString())
            ->where('status', '!=', 'cancelled')
            ->where('approval_status', 'approved');
    }

    private function quantityByUnit(Collection $items): string
    {
        $totals = [];
        foreach ($items as $item) {
            $unit = $item->medicine?->unit ?: 'ឯកតា';
            $totals[$unit] = ($totals[$unit] ?? 0) + (int) $item->quantity;
        }

        return $this->formatUnitTotals($totals);
    }

    private function receivingSummaryLines(Collection $items): array
    {
        if ($items->isEmpty()) {
            return ['• គ្មានប្រតិបត្តិការទទួលចូលក្នុងខែនេះ។'];
        }

        return $items->groupBy('medicine_id')
            ->sortByDesc(fn (Collection $medicineItems): int => (int) $medicineItems->sum('quantity'))
            ->map(function (Collection $medicineItems): string {
                $medicine = $medicineItems->first()->medicine;
                $name = $medicine?->name ?: 'ឱសថលេខ #' . $medicineItems->first()->medicine_id;
                $unit = $medicine?->unit ?: 'ឯកតា';
                $suppliers = $medicineItems->map(fn ($item): ?string => $item->receiving?->supplier?->name)
                    ->filter()
                    ->unique()
                    ->values();
                $supplierText = $suppliers->isNotEmpty()
                    ? ' | អ្នកផ្គត់ផ្គង់៖ ' . TelegramBotService::escape($suppliers->implode(', '))
                    : '';

                return '• <b>' . TelegramBotService::escape($name) . '</b>៖ '
                    . TelegramBotService::escape(number_format((int) $medicineItems->sum('quantity')))
                    . ' ' . TelegramBotService::escape($unit) . $supplierText;
            })
            ->values()
            ->all();
    }

    private function issuingSummaryLines(Collection $items): array
    {
        if ($items->isEmpty()) {
            return ['• គ្មានប្រតិបត្តិការបញ្ចេញក្នុងខែនេះ។'];
        }

        return $items->groupBy('medicine_id')
            ->sortByDesc(fn (Collection $medicineItems): int => (int) $medicineItems->sum('quantity'))
            ->map(function (Collection $medicineItems): string {
                $medicine = $medicineItems->first()->medicine;
                $name = $medicine?->name ?: 'ឱសថលេខ #' . $medicineItems->first()->medicine_id;
                $unit = $medicine?->unit ?: 'ឯកតា';
                $departmentTotals = $medicineItems
                    ->groupBy(fn ($item): string => trim((string) $item->issuing?->receiving_department) ?: 'មិនបានបញ្ជាក់')
                    ->map(fn (Collection $departmentItems): int => (int) $departmentItems->sum('quantity'));
                $departments = $departmentTotals
                    ->map(fn (int $quantity, string $department): string =>
                        TelegramBotService::escape($department) . ' ' . number_format($quantity)
                    )
                    ->implode(', ');

                return '• <b>' . TelegramBotService::escape($name) . '</b>៖ '
                    . TelegramBotService::escape(number_format((int) $medicineItems->sum('quantity')))
                    . ' ' . TelegramBotService::escape($unit)
                    . ' | ផ្នែក៖ ' . $departments;
            })
            ->values()
            ->all();
    }

    /**
     * @return array{items: Collection<int, array{name: string, quantity: int, unit: string}>, totals: array<string, int>, fallback_count: int}
     */
    private function closingStockByMedicine(Collection $medicines, Carbon $periodEnd): array
    {
        if ($medicines->isEmpty()) {
            return ['items' => collect(), 'totals' => [], 'fallback_count' => 0];
        }

        $medicineIds = $medicines->modelKeys();
        $lastMovementBeforeEnd = StockMovement::whereIn('medicine_id', $medicineIds)
            ->whereDate('movement_date', '<=', $periodEnd->toDateString())
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->get(['id', 'medicine_id', 'current_stock'])
            ->unique('medicine_id')
            ->keyBy('medicine_id');
        $firstMovementAfterEnd = StockMovement::whereIn('medicine_id', $medicineIds)
            ->whereDate('movement_date', '>', $periodEnd->toDateString())
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get(['id', 'medicine_id', 'previous_stock'])
            ->unique('medicine_id')
            ->keyBy('medicine_id');

        $items = collect();
        $totals = [];
        $fallbackCount = 0;
        foreach ($medicines as $medicine) {
            $before = $lastMovementBeforeEnd->get($medicine->id);
            $after = $firstMovementAfterEnd->get($medicine->id);
            $stock = $before?->current_stock ?? $after?->previous_stock;
            if ($stock === null) {
                $stock = $medicine->total_stock;
                $fallbackCount++;
            }

            $quantity = (int) $stock;
            $unit = $medicine->unit ?: 'ឯកតា';
            $items->push([
                'name' => (string) $medicine->name,
                'quantity' => $quantity,
                'unit' => $unit,
            ]);
            $totals[$unit] = ($totals[$unit] ?? 0) + $quantity;
        }

        return ['items' => $items, 'totals' => $totals, 'fallback_count' => $fallbackCount];
    }

    private function closingStockLines(Collection $items): array
    {
        if ($items->isEmpty()) {
            return ['• មិនទាន់មានឱសថបានចុះបញ្ជី។'];
        }

        return $items->map(fn (array $item): string =>
            '• ' . TelegramBotService::escape($item['name']) . '៖ '
            . TelegramBotService::escape(number_format($item['quantity'])) . ' '
            . TelegramBotService::escape($item['unit'])
        )->all();
    }

    private function stockAlertLines(Collection $medicines): array
    {
        if ($medicines->isEmpty()) {
            return ['  • គ្មាន។'];
        }

        return $medicines->map(fn (Medicine $medicine): string =>
            '  • ' . TelegramBotService::escape($medicine->name) . '៖ '
            . TelegramBotService::escape(number_format($medicine->available_stock)) . ' '
            . TelegramBotService::escape($medicine->unit)
        )->all();
    }

    /**
     * @return array{expired: Collection, within_30: Collection, within_60: Collection, within_90: Collection}
     */
    private function expiryBuckets(Carbon $today): array
    {
        $buckets = [
            'expired' => collect(),
            'within_30' => collect(),
            'within_60' => collect(),
            'within_90' => collect(),
        ];
        $batches = MedicineBatch::with('medicine')
            ->where('remaining_quantity', '>', 0)
            ->whereDate('expiration_date', '<=', $today->copy()->addDays(90)->toDateString())
            ->orderBy('expiration_date')
            ->orderBy('id')
            ->get();

        foreach ($batches as $batch) {
            $expirationDate = Carbon::parse($batch->expiration_date->toDateString(), 'Asia/Phnom_Penh');
            $daysUntilExpiration = (int) $today->diffInDays($expirationDate, false);

            if ($daysUntilExpiration <= 0) {
                $buckets['expired']->push($batch);
            } elseif ($daysUntilExpiration <= 30) {
                $buckets['within_30']->push($batch);
            } elseif ($daysUntilExpiration <= 60) {
                $buckets['within_60']->push($batch);
            } else {
                $buckets['within_90']->push($batch);
            }
        }

        return $buckets;
    }

    private function expiryLines(Collection $batches): array
    {
        if ($batches->isEmpty()) {
            return ['  • គ្មាន។'];
        }

        return $batches->map(function (MedicineBatch $batch): string {
            $name = $batch->medicine?->name ?: 'ឱសថលេខ #' . $batch->medicine_id;
            $unit = $batch->medicine?->unit ?: 'ឯកតា';
            $expiry = $batch->expiration_date->format('d/m/Y');

            return '  • ' . TelegramBotService::escape($name)
                . ' | Batch ' . TelegramBotService::escape($batch->batch_number)
                . ' | ' . TelegramBotService::escape($expiry)
                . ' | ' . TelegramBotService::escape(number_format((int) $batch->remaining_quantity))
                . ' ' . TelegramBotService::escape($unit);
        })->all();
    }

    private function recommendations(Collection $lowStock, Collection $outOfStock, array $expiry): array
    {
        $recommendations = [];
        if ($outOfStock->isNotEmpty()) {
            $recommendations[] = '• ពិនិត្យ និងរៀបចំបំពេញស្តុកឱសថអស់ ' . $outOfStock->count() . ' មុខ។';
        }
        if ($lowStock->isNotEmpty()) {
            $recommendations[] = '• ពិនិត្យកម្រិតបញ្ជាទិញឡើងវិញសម្រាប់ឱសថស្តុកទាប ' . $lowStock->count() . ' មុខ។';
        }
        if ($expiry['expired']->isNotEmpty()) {
            $recommendations[] = '• ដាក់ឱសថផុតកំណត់ដោយឡែក និងអនុវត្តតាមនីតិវិធីរបស់មន្ទីរពេទ្យ។';
        }
        if ($expiry['within_30']->isNotEmpty() || $expiry['within_60']->isNotEmpty()) {
            $recommendations[] = '• ពិនិត្យការប្រើប្រាស់តាម FEFO និងរៀបចំចាត់ចែង Batch ជិតផុតកំណត់។';
        }

        return $recommendations !== []
            ? $recommendations
            : ['• មិនមានការជូនដំណឹងស្តុកបន្ទាន់តាមទិន្នន័យដែលបានពិនិត្យ។'];
    }

    private function formatUnitTotals(array $totals): string
    {
        if ($totals === []) {
            return '0';
        }

        ksort($totals, SORT_STRING);

        return implode('; ', array_map(
            fn (string $unit, int $quantity): string => number_format($quantity) . ' ' . $unit,
            array_keys($totals),
            array_values($totals)
        ));
    }

    private function chunkMessages(string $header, array $lines): array
    {
        $limit = 3500;
        $prefix = $header . "\n\n";
        $chunks = [];
        $current = [];

        foreach ($lines as $line) {
            $candidate = implode("\n", [...$current, $line]);
            if (mb_strlen($prefix . $candidate) > $limit) {
                if ($current === []) {
                    throw new LengthException('A report line exceeds the safe Telegram message length.');
                }

                $chunks[] = $current;
                $current = [];
                $candidate = $line;
            }

            if (mb_strlen($prefix . $candidate) > $limit) {
                throw new LengthException('A report line exceeds the safe Telegram message length.');
            }

            $current[] = $line;
        }

        if ($current !== [] || $chunks === []) {
            $chunks[] = $current;
        }

        $total = count($chunks);

        return array_map(
            fn (array $chunk, int $index): string =>
                $prefix
                . ($total > 1 ? '<i>ផ្នែក ' . ($index + 1) . '/' . $total . "</i>\n" : '')
                . implode("\n", $chunk),
            $chunks,
            array_keys($chunks)
        );
    }
}
