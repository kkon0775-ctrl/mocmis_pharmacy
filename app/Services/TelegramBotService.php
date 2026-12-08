<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    public function sendMessage(string $message): bool
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (!is_string($token) || $token === '' || !is_string($chatId) || $chatId === '') {
            Log::warning('Telegram configuration missing.');

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Telegram connection error.', [
                'exception' => $exception::class,
            ]);

            return false;
        }

        if (!$response->successful() || $response->json('ok') !== true) {
            Log::error('Telegram send failed.', [
                'status' => $response->status(),
                'error_code' => $response->json('error_code'),
            ]);

            return false;
        }

        return true;
    }
}
