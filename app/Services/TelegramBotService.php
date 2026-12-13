<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    private const MAX_ATTEMPTS = 3;

    private ?string $lastFailureCategory = null;

    public function sendMessage(string $message): bool
    {
        $this->lastFailureCategory = null;
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (!$this->hasConfiguration($token, $chatId)) {
            Log::warning('Telegram configuration missing.', [
                'bot_token_configured' => is_string($token) && trim($token) !== '',
                'chat_id_configured' => is_string($chatId) && trim($chatId) !== '',
            ]);
            $this->lastFailureCategory = 'configuration';

            return false;
        }

        if (!$this->isSupportedChatId(trim($chatId))) {
            Log::warning('Telegram chat ID is invalid.');
            $this->lastFailureCategory = 'invalid_chat_id';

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

                $lastStatus = (string) $response->status();
                Log::warning('Telegram send failed.', [
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'error_code' => $response->json('error_code'),
                ]);
                $this->lastFailureCategory = 'telegram_api';

                if (!$this->isRetryableStatus($response->status())) {
                    break;
                }

                if ($attempt < self::MAX_ATTEMPTS) {
                    $this->waitBeforeRetry($attempt, $response->header('Retry-After'));
                }
            } catch (ConnectionException $exception) {
                Log::warning('Telegram connection error.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
                $this->lastFailureCategory = 'connection';
                $lastStatus = 'connection_error';
                if ($attempt < self::MAX_ATTEMPTS) {
                    $this->waitBeforeRetry($attempt);
                }
            } catch (\Throwable $exception) {
                Log::warning('Telegram request exception.', [
                    'attempt' => $attempt,
                    'exception' => $exception::class,
                ]);
                $this->lastFailureCategory = 'request_exception';
                $lastStatus = 'exception';
                break;
            }
        }

        Log::error('Telegram send exhausted retries.', [
            'final_status' => $lastStatus,
        ]);

        return false;
    }

    public function lastFailureCategory(): ?string
    {
        return $this->lastFailureCategory;
    }

    public function checkConnection(): bool
    {
        $this->lastFailureCategory = null;
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (!$this->hasConfiguration($token, $chatId)) {
            Log::warning('Telegram configuration missing.', [
                'bot_token_configured' => is_string($token) && trim($token) !== '',
                'chat_id_configured' => is_string($chatId) && trim($chatId) !== '',
            ]);
            $this->lastFailureCategory = 'configuration';

            return false;
        }

        if (!$this->isSupportedChatId(trim($chatId))) {
            Log::warning('Telegram chat ID is invalid.');
            $this->lastFailureCategory = 'invalid_chat_id';

            return false;
        }

        try {
            $botResponse = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getMe");
            if (!$botResponse->successful() || $botResponse->json('ok') !== true) {
                $this->lastFailureCategory = 'telegram_api';
                Log::warning('Telegram connection check failed.', ['step' => 'get_me', 'status' => $botResponse->status()]);

                return false;
            }

            $chatResponse = Http::timeout(10)->get(
                "https://api.telegram.org/bot{$token}/getChat",
                ['chat_id' => trim($chatId)]
            );

            if (
                !$chatResponse->successful()
                || $chatResponse->json('ok') !== true
                || !in_array($chatResponse->json('result.type'), ['private', 'group', 'supergroup', 'channel'], true)
            ) {
                $this->lastFailureCategory = 'telegram_api';
                Log::warning('Telegram connection check failed.', [
                    'step' => 'get_chat',
                    'status' => $chatResponse->status(),
                    'chat_type' => $chatResponse->json('result.type'),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->lastFailureCategory = 'request_exception';
            Log::warning('Telegram connection check raised an exception.', [
                'exception' => $exception::class,
            ]);

            return false;
        }
    }

    private function hasConfiguration(mixed $token, mixed $chatId): bool
    {
        return is_string($token)
            && trim($token) !== ''
            && is_string($chatId)
            && trim($chatId) !== '';
    }

    private function isSupportedChatId(string $chatId): bool
    {
        return preg_match('/^-?[1-9][0-9]{0,19}$/D', $chatId) === 1;
    }

    private function isRetryableStatus(int $status): bool
    {
        return in_array($status, [408, 425, 429], true) || $status >= 500;
    }

    private function waitBeforeRetry(int $attempt, ?string $retryAfter = null): void
    {
        $delaySeconds = is_string($retryAfter) && ctype_digit($retryAfter)
            ? min(2, (int) $retryAfter)
            : min(2, 0.25 * $attempt);

        if ($delaySeconds > 0) {
            usleep((int) ($delaySeconds * 1_000_000));
        }
    }

    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
