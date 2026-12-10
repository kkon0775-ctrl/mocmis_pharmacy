<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    private const MAX_ATTEMPTS = 3;

    private const BASE_RETRY_DELAY_MILLISECONDS = 250;

    private const MAX_RETRY_DELAY_MILLISECONDS = 10000;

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

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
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
                ]);

                if (!$this->isRetryable($response)) {
                    return false;
                }

                if ($attempt === self::MAX_ATTEMPTS) {
                    break;
                }

                $this->pause($this->retryDelayMilliseconds($response, $attempt));
            } catch (ConnectionException $exception) {
                $lastStatus = 'connection_error';
                Log::warning('Telegram connection error.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                    'delivery_outcome_may_be_unknown' => true,
                ]);

                if ($attempt === self::MAX_ATTEMPTS) {
                    break;
                }

                $this->pause($this->exponentialDelayMilliseconds($attempt));
            }
        }

        Log::error('Telegram send exhausted retries.', [
            'final_status' => $lastStatus,
        ]);

        return false;
    }

    private function isRetryable(Response $response): bool
    {
        return in_array($response->status(), [408, 429], true) || $response->serverError();
    }

    private function retryDelayMilliseconds(Response $response, int $attempt): int
    {
        if ($response->status() === 429) {
            $retryAfter = $response->json('parameters.retry_after');

            if (is_numeric($retryAfter)) {
                return min(
                    max(0, (int) $retryAfter * 1000),
                    self::MAX_RETRY_DELAY_MILLISECONDS
                );
            }
        }

        return $this->exponentialDelayMilliseconds($attempt);
    }

    private function exponentialDelayMilliseconds(int $attempt): int
    {
        return min(
            self::BASE_RETRY_DELAY_MILLISECONDS * (2 ** ($attempt - 1)),
            self::MAX_RETRY_DELAY_MILLISECONDS
        );
    }

    private function pause(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }

    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
