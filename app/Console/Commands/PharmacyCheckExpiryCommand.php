<?php

namespace App\Console\Commands;

use App\Models\MedicineBatch;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PharmacyCheckExpiryCommand extends Command
{
    protected $signature = 'pharmacy:check-expiry';
    protected $description = 'Send daily medicine expiry warnings to the configured private Telegram chat';

    public function handle(TelegramNotificationService $notifications): int
    {
        $today = Carbon::today('Asia/Phnom_Penh');
        $intervals = [30, 15, 7, 3, 1];
        $checked = 0;
        $sent = 0;
        $failed = 0;

        foreach ($intervals as $days) {
            $expirationDate = $today->copy()->addDays($days);
            $batches = MedicineBatch::with('medicine')
                ->where('remaining_quantity', '>', 0)
                ->whereDate('expiration_date', $expirationDate)
                ->get();

            foreach ($batches as $batch) {
                $checked++;
                if ($notifications->sendExpiryAlert($batch, $days)) {
                    $sent++;
                } else {
                    $failed++;
                }
            }
        }

        $expiredBatches = MedicineBatch::with('medicine')
            ->where('remaining_quantity', '>', 0)
            ->whereDate('expiration_date', '<=', $today)
            ->get();

        foreach ($expiredBatches as $batch) {
            $checked++;
            $daysRemaining = (int) $today->diffInDays($batch->expiration_date, false);
            if ($notifications->sendExpiryAlert($batch, $daysRemaining)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        $stockAlertsSent = $notifications->sendLowStockAlerts();

        $this->info("Pharmacy alerts complete: {$checked} expiry batch(es) checked, {$sent} expiry delivery attempt(s) succeeded, {$failed} expiry delivery attempt(s) failed, {$stockAlertsSent} low/out-of-stock alert(s) sent.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
