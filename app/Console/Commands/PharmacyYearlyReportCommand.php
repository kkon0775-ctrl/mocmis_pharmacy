<?php

namespace App\Console\Commands;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Setting;
use App\Models\StockIssuingItem;
use App\Models\StockReceivingItem;
use App\Services\TelegramBotService;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PharmacyYearlyReportCommand extends Command
{
    protected $signature = 'pharmacy:yearly-report {--date= : Period end date used for testing}';
    protected $description = 'Send the previous completed calendar year pharmacy report to Telegram';

    public function handle(TelegramNotificationService $notifications): int
    {
        $anchor = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Phnom_Penh')
            : Carbon::now('Asia/Phnom_Penh');
        $year = $anchor->year - 1;
        $from = Carbon::create($year, 1, 1, 0, 0, 0, 'Asia/Phnom_Penh');
        $to = $from->copy()->endOfYear();

        $received = StockReceivingItem::whereHas('receiving', function ($query) use ($from, $to) {
            $query->where('status', '!=', 'cancelled')
                ->where('verification_status', 'verified')
                ->whereDate('receiving_date', '>=', $from->toDateString())
                ->whereDate('receiving_date', '<=', $to->toDateString());
        })->get(['medicine_id', 'quantity']);

        $issued = StockIssuingItem::whereHas('issuing', function ($query) use ($from, $to) {
            $query->where('status', '!=', 'cancelled')
                ->where('approval_status', 'approved')
                ->whereDate('issuing_date', '>=', $from->toDateString())
                ->whereDate('issuing_date', '<=', $to->toDateString());
        })->get(['medicine_id', 'quantity']);

        $medicines = Medicine::active()->get();
        $lowStock = $medicines->filter(fn(Medicine $medicine) => $medicine->stock_status === 'low_stock')->count();
        $today = Carbon::today('Asia/Phnom_Penh');
        $nearDays = Setting::getInt('near_expiry_days', 90);
        $nearExpiry = MedicineBatch::where('remaining_quantity', '>', 0)
            ->whereDate('expiration_date', '>', $today)
            ->whereDate('expiration_date', '<=', $today->copy()->addDays($nearDays))
            ->count();
        $expired = MedicineBatch::where('remaining_quantity', '>', 0)
            ->whereDate('expiration_date', '<=', $today)
            ->count();

        $topIssued = $issued->groupBy('medicine_id')->map(fn($items) => (int) $items->sum('quantity'))
            ->sortDesc()->take(10);
        $topNames = Medicine::whereIn('id', $topIssued->keys())->get()->keyBy('id');

        $message = '📈 <b>YEARLY PHARMACY REPORT</b>\n\n'
            . '📅 Period: ' . TelegramBotService::escape((string) $year) . "\n"
            . '📥 Total Stock In: ' . TelegramBotService::escape($this->quantityByUnit($received, $medicines)) . "\n"
            . '📤 Total Stock Out: ' . TelegramBotService::escape($this->quantityByUnit($issued, $medicines)) . "\n"
            . '💊 Total Medicine Items: ' . TelegramBotService::escape($medicines->count()) . "\n"
            . '⚠️ Low Stock Items: ' . TelegramBotService::escape($lowStock) . "\n"
            . '⏳ Near Expiry Items: ' . TelegramBotService::escape($nearExpiry) . "\n"
            . '❌ Expired Items: ' . TelegramBotService::escape($expired);

        if ($topIssued->isNotEmpty()) {
            $message .= "\n\n🏆 <b>Top 10 Issued Medicines</b>";
            foreach ($topIssued as $medicineId => $quantity) {
                $medicine = $topNames->get($medicineId);
                if ($medicine) {
                    $message .= "\n" . TelegramBotService::escape($medicine->name) . ': ' . TelegramBotService::escape($quantity) . ' ' . TelegramBotService::escape($medicine->unit);
                }
            }
        }

        $message .= "\n\n<b>Monthly Stock Movement</b>";
        for ($month = 1; $month <= 12; $month++) {
            $monthFrom = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Phnom_Penh');
            $monthTo = $monthFrom->copy()->endOfMonth();

            $monthIn = (int) StockReceivingItem::whereHas('receiving', function ($query) use ($monthFrom, $monthTo) {
                $query->where('status', '!=', 'cancelled')
                    ->where('verification_status', 'verified')
                    ->whereDate('receiving_date', '>=', $monthFrom->toDateString())
                    ->whereDate('receiving_date', '<=', $monthTo->toDateString());
            })->sum('quantity');

            $monthOut = (int) StockIssuingItem::whereHas('issuing', function ($query) use ($monthFrom, $monthTo) {
                $query->where('status', '!=', 'cancelled')
                    ->where('approval_status', 'approved')
                    ->whereDate('issuing_date', '>=', $monthFrom->toDateString())
                    ->whereDate('issuing_date', '<=', $monthTo->toDateString());
            })->sum('quantity');

            $message .= "\n" . $monthFrom->format('M') . ': In ' . TelegramBotService::escape($monthIn) . ', Out ' . TelegramBotService::escape($monthOut);
        }

        $sent = $notifications->sendOnce(
            'yearly_report',
            $message,
            null,
            null,
            null,
            null,
            "yearly_report:{$year}"
        );

        $this->info("Yearly report for {$year}: " . ($sent ? 'delivery succeeded.' : 'delivery failed or configuration missing; safe rerun is available.'));

        return $sent ? self::SUCCESS : self::FAILURE;
    }

    private function quantityByUnit($items, $medicines): string
    {
        $units = $medicines->keyBy('id');
        $totals = [];

        foreach ($items as $item) {
            $medicine = $units->get($item->medicine_id);
            $unit = $medicine?->unit ?: 'Unit';
            $totals[$unit] = ($totals[$unit] ?? 0) + (int) $item->quantity;
        }

        if ($totals === []) {
            return '0';
        }

        return implode('; ', array_map(
            fn(string $unit, int $quantity) => number_format($quantity) . ' ' . $unit,
            array_keys($totals),
            array_values($totals)
        ));
    }
}
