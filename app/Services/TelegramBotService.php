<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    private const MAX_MESSAGE_LENGTH = 4096;
    private const MAX_RETRY_AFTER_SECONDS = 5;

    public function sendMessage(string $message): bool
    {
        return $this->sendMessageWithResult($message)['success'];
    }

    /**
     * @return array{success: bool, status: ?int, error: ?string}
     */
    public function sendMessageWithResult(string $message): array
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (!is_string($token) || trim($token) === '' || !is_string($chatId) || trim($chatId) === '') {
            Log::warning('Telegram configuration missing.', [
                'bot_token_configured' => is_string($token) && trim($token) !== '',
                'chat_id_configured' => is_string($chatId) && trim($chatId) !== '',
            ]);

            return ['success' => false, 'status' => null, 'error' => 'Telegram configuration is missing.'];
        }

        $messageLength = mb_strlen($message);
        if ($messageLength > self::MAX_MESSAGE_LENGTH) {
            Log::warning('Telegram message exceeds the API message length limit.', [
                'message_length' => $messageLength,
            ]);

            return ['success' => false, 'status' => null, 'error' => 'Telegram message exceeds the API length limit.'];
        }

        $lastStatus = null;
        $lastError = 'Telegram connection failed.';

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
                    return ['success' => true, 'status' => $response->status(), 'error' => null];
                }

                $retryAfter = (int) $response->json('parameters.retry_after', 0);
                $description = $response->json('description');
                $lastError = is_string($description) && trim($description) !== ''
                    ? $this->safeErrorDescription($description, $token)
                    : 'Telegram API rejected the request.';
                Log::warning('Telegram send failed.', [
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'error_code' => $response->json('error_code'),
                    'error_description' => $lastError,
                    'retry_after' => $retryAfter ?: null,
                ]);

                if ($response->status() >= 400 && $response->status() < 500 && $response->status() !== 429) {
                    return ['success' => false, 'status' => $response->status(), 'error' => $lastError];
                }

                if ($attempt === 1 && $response->status() === 429) {
                    $delay = $retryAfter > 0 ? $retryAfter : 1;
                    if ($delay > self::MAX_RETRY_AFTER_SECONDS) {
                        return ['success' => false, 'status' => $response->status(), 'error' => $lastError];
                    }

                    usleep($delay * 1_000_000);
                    continue;
                }
            } catch (ConnectionException $exception) {
                Log::warning('Telegram connection error.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
                $lastStatus = null;
                $lastError = 'Telegram connection failed.';
            }

            if ($attempt === 1) {
                usleep(250_000);
            }
        }

        Log::error('Telegram send exhausted retries.', [
            'final_status' => $lastStatus,
        ]);

        return ['success' => false, 'status' => is_numeric($lastStatus) ? (int) $lastStatus : null, 'error' => $lastError];
    }

    private function safeErrorDescription(string $description, string $token): string
    {
        $safeDescription = str_replace($token, '[redacted]', trim($description));

        return mb_substr($safeDescription, 0, 500);
    }

    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
