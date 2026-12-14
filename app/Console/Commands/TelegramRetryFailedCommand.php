<?php

namespace App\Console\Commands;

use App\Services\TelegramNotificationService;
use Illuminate\Console\Command;

class TelegramRetryFailedCommand extends Command
{
    protected $signature = 'telegram:retry-failed
        {--limit=20 : Maximum number of alerts to retry}
        {--max-attempts=3 : Do not retry an alert that reached this many attempts}
        {--days=7 : Only retry alerts that failed in this many days}';

    protected $description = 'Resend Telegram alerts that failed or stayed stuck in sending';

    public function handle(TelegramNotificationService $notifications): int
    {
        $result = $notifications->retryFailedAlerts(
            (int) $this->option('limit'),
            (int) $this->option('max-attempts'),
            (int) $this->option('days')
        );

        if ($result['attempted'] === 0) {
            $this->info('No failed or stuck Telegram alerts to retry.');

            return self::SUCCESS;
        }

        $this->line(
            "Retried {$result['attempted']} alert(s): {$result['sent']} sent, {$result['failed']} still failing."
        );

        if ($result['failed'] > 0) {
            $this->error('Some Telegram alerts could not be resent. Review the delivery log and safe logs.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
