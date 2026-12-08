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

class PharmacyMonthlyReportCommand extends Command
{
    protected $signature = 'pharmacy:monthly-report {--date= : Period end date used for testing}';
    protected $description = 'Send the previous completed month pharmacy report to Telegram';

    public function handle(TelegramNotificationService $notifications): int
    {
        $anchor = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Phnom_Penh')
            : Carbon::now('Asia/Phnom_Penh');

        $from = $anchor->copy()->subMonthNoOverflow()->startOfMonth();
        $to = $anchor->copy()->subMonthNoOverflow()->endOfMonth();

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

        $receivedText = $this->quantityByUnit($received, $medicines);
        $issuedText = $this->quantityByUnit($issued, $medicines);

        $message = '📊 <b>MONTHLY PHARMACY REPORT</b>\n\n'
            . '📅 Period: ' . TelegramBotService::escape($from->format('F Y')) . "\n"
            . '📥 Total Stock In: ' . TelegramBotService::escape($receivedText) . "\n"
            . '📤 Total Stock Out: ' . TelegramBotService::escape($issuedText) . "\n"
            . '💊 Total Medicine Items: ' . TelegramBotService::escape($medicines->count()) . "\n"
            . '⚠️ Low Stock Items: ' . TelegramBotService::escape($lowStock) . "\n"
            . '⏳ Near Expiry Items: ' . TelegramBotService::escape($nearExpiry) . "\n"
            . '❌ Expired Items: ' . TelegramBotService::escape($expired);

        if ($topIssued->isNotEmpty()) {
            $message .= "\n\n🏆 <b>Most Frequently Issued</b>";
            foreach ($topIssued as $medicineId => $quantity) {
                $medicine = $topNames->get($medicineId);
                if ($medicine) {
                    $message .= "\n" . TelegramBotService::escape($medicine->name) . ': ' . TelegramBotService::escape($quantity) . ' ' . TelegramBotService::escape($medicine->unit);
                }
            }
        }

        $periodKey = $from->format('Y-m');
        $sent = $notifications->sendOnce(
            'monthly_report',
            $message,
            null,
            null,
            null,
            null,
            "monthly_report:{$periodKey}"
        );

        $this->info("Monthly report for {$periodKey}: " . ($sent ? 'delivery succeeded.' : 'delivery failed or configuration missing; safe rerun is available.'));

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
