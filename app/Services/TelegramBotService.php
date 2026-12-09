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

        if (!is_string($token) || trim($token) === '' || !is_string($chatId) || trim($chatId) === '') {
            Log::warning('Telegram configuration missing.', [
                'bot_token_configured' => is_string($token) && trim($token) !== '',
                'chat_id_configured' => is_string($chatId) && trim($chatId) !== '',
            ]);

            return false;
        }

        $lastStatus = 'connection_error';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::timeout(15)
                    ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                        'chat_id' => trim($chatId),
                        'text' => $message,
                        'parse_mode' => 'HTML',
                        'disable_web_page_preview' => true,
                    ]);

                $lastStatus = (string) $response->status();

                if ($response->successful() && $response->json('ok') === true) {
                    return true;
                }

                Log::warning('Telegram send failed.', [
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'error_code' => $response->json('error_code'),
                    'error_description' => $response->json('description'),
                ]);

                if ($response->status() >= 400 && $response->status() < 500 && $response->status() !== 429) {
                    return false;
                }
            } catch (ConnectionException $exception) {
                Log::warning('Telegram connection error.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
            } catch (\Throwable $exception) {
                Log::warning('Telegram request exception.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
                $lastStatus = 'exception';
            }

            if ($attempt === 1) {
                usleep(250_000);
            }
        }

        Log::error('Telegram send exhausted retries.', [
            'final_status' => $lastStatus,
        ]);

        return false;
    }

    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
