<?php

namespace App\Console\Commands;

use App\Models\TelegramNotificationLog;
use App\Services\TelegramBotService;
use App\Services\TelegramNotificationService;
use Illuminate\Console\Command;

class TelegramHealthCommand extends Command
{
    private const SELF_TYPE = 'health_report';

    private const STALE_SENDING_SECONDS = 300;

    private const MAX_LISTED_PROBLEMS = 10;

    protected $signature = 'telegram:health {--hours=24 : How many hours back to look for failed sends}';

    protected $description = 'Report failed or stuck Telegram alerts and alert the chat when problems exist';

    public function handle(TelegramNotificationService $notifications): int
    {
        $hours = max(1, (int) $this->option('hours'));

        $failed = TelegramNotificationLog::query()
            ->where('notification_type', '!=', self::SELF_TYPE)
            ->where('status', 'failed')
            ->where('updated_at', '>=', now()->subHours($hours))
            ->orderByDesc('id')
            ->get();

        $stuck = TelegramNotificationLog::query()
            ->where('notification_type', '!=', self::SELF_TYPE)
            ->where('status', 'sending')
            ->where('claimed_at', '<=', now()->subSeconds(self::STALE_SENDING_SECONDS))
            ->orderByDesc('id')
            ->get();

        $this->line("Window: last {$hours} hour(s)");
        $this->line("Failed sends: {$failed->count()}");
        $this->line("Stuck sends: {$stuck->count()}");

        if ($failed->isEmpty() && $stuck->isEmpty()) {
            $this->info('No Telegram delivery problems found.');

            return self::SUCCESS;
        }

        $problemIds = array_merge($failed->modelKeys(), $stuck->modelKeys());
        sort($problemIds);
        $idempotencyKey = self::SELF_TYPE . ':' . sha1(implode(',', $problemIds) . ':' . $hours);

        $lines = [
            '🔔 <b>OMCMIS PHARMACY ALERT / សារជូនដំណឹង OMCMIS</b>',
            '',
            '⚠️ <b>Event / ព្រឹត្តិការណ៍:</b> Telegram delivery problems / បញ្ហាការផ្ញើ Telegram',
            '❌ <b>Failed sends / ការផ្ញើបរាជ័យ:</b> ' . $failed->count() . " in last {$hours} hour(s)",
            '⏳ <b>Stuck in sending / កំពុងផ្ញើគាំង:</b> ' . $stuck->count(),
        ];

        $problems = implode("\n", array_slice(array_merge(
            $failed->map(fn (TelegramNotificationLog $row): string => $this->describe($row, 'failed'))->all(),
            $stuck->map(fn (TelegramNotificationLog $row): string => $this->describe($row, 'stuck'))->all()
        ), 0, self::MAX_LISTED_PROBLEMS));

        if ($problems !== '') {
            $lines[] = '';
            $lines[] = '📋 <b>Details / ព័ត៌មានលម្អិត:</b>';
            $lines[] = $problems;
        }

        $totalProblems = $failed->count() + $stuck->count();
        if ($totalProblems > self::MAX_LISTED_PROBLEMS) {
            $lines[] = 'ℹ️ ' . ($totalProblems - self::MAX_LISTED_PROBLEMS) . ' more problem(s) not listed.';
        }

        $lines[] = '';
        $lines[] = '🕒 <b>Date / កាលបរិច្ឆេទ:</b> ' . now('Asia/Phnom_Penh')->format('Y-m-d H:i');
        $lines[] = '🔁 Run php artisan telegram:retry-failed to resend failed alerts.';

        $alreadyReported = TelegramNotificationLog::query()
            ->where('idempotency_key', $idempotencyKey)
            ->where('status', 'sent')
            ->exists();

        if ($alreadyReported) {
            $this->warn('These problems were already reported to the chat. No new alert was sent.');

            return self::SUCCESS;
        }

        $sent = $notifications->sendOnce(
            self::SELF_TYPE,
            implode("\n", $lines),
            null,
            null,
            null,
            null,
            $idempotencyKey
        );

        if (!$sent) {
            $category = TelegramNotificationLog::query()
                ->where('idempotency_key', $idempotencyKey)
                ->value('error_category');
            $this->error(
                'Telegram health alert could not be sent. Failure category: '
                . ($category ?? 'unknown')
                . '.'
            );

            return self::FAILURE;
        }

        $this->warn('Telegram health alert sent to the configured chat.');

        return self::SUCCESS;
    }

    private function describe(TelegramNotificationLog $row, string $state): string
    {
        $context = $row->related_transaction_type
            ? ' (' . $row->related_transaction_type . ' #' . $row->related_transaction_id . ')'
            : '';

        $details = $state === 'stuck'
            ? 'stuck since ' . optional($row->claimed_at)->format('Y-m-d H:i')
            : ($row->error_category ?? 'unknown') . ', ' . (int) $row->attempt_count . ' attempt(s)';

        return '• ' . TelegramBotService::escape((string) $row->notification_type)
            . TelegramBotService::escape($context)
            . ' — ' . TelegramBotService::escape((string) $details);
    }
}
