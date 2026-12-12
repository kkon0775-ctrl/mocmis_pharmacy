<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class TelegramCheckConnectionCommand extends Command
{
    protected $signature = 'telegram:check-connection';

    protected $description = 'Check Telegram bot access to the configured private chat without sending a message';

    public function handle(TelegramBotService $telegram): int
    {
        if (!$telegram->checkConnection()) {
            $this->error('Telegram connection check failed; review configuration and safe logs.');

            return self::FAILURE;
        }

        $this->info('Telegram bot and private chat are reachable. No message was sent.');

        return self::SUCCESS;
    }
}
