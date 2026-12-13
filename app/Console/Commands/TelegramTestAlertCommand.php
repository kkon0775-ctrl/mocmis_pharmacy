<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class TelegramTestAlertCommand extends Command
{
    protected $signature = 'telegram:test-alert';

    protected $description = 'Send one test alert to the configured Telegram chat';

    public function handle(TelegramBotService $telegram): int
    {
        $message = implode("\n", [
            '🔔 <b>OMCMIS PHARMACY ALERT / សារជូនដំណឹង OMCMIS</b>',
            '',
            '🧪 <b>Event / ព្រឹត្តិការណ៍:</b> Test alert / សារសាកល្បង',
            '✅ <b>Status / ស្ថានភាព:</b> Success / ជោគជ័យ',
            '🕒 <b>Date / កាលបរិច្ឆេទ:</b> ' . now('Asia/Phnom_Penh')->format('Y-m-d H:i:s'),
        ]);

        if (!$telegram->sendMessage($message)) {
            $this->error(
                'Telegram test alert failed. Failure category: '
                . ($telegram->lastFailureCategory() ?? 'unknown')
                . '. Review configuration and safe logs.'
            );

            return self::FAILURE;
        }

        $this->info('Telegram test alert sent. Check the chat now.');

        return self::SUCCESS;
    }
}
