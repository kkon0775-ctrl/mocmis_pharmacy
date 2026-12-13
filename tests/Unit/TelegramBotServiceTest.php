<?php

namespace Tests\Unit;

use App\Services\TelegramBotService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TelegramBotServiceTest extends TestCase
{
    public function test_sends_a_message_to_telegram(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $sent = app(TelegramBotService::class)->sendMessage('<b>Hello</b>');

        $this->assertTrue($sent);
        Http::assertSent(
            fn(Request $request): bool =>
            $request->url() === 'https://api.telegram.org/bottest-token/sendMessage'
                && $request->method() === 'POST'
                && $request->data() === [
                    'chat_id' => '100123',
                    'text' => '<b>Hello</b>',
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]
        );
    }

    public function test_returns_false_and_logs_when_telegram_configuration_is_missing(): void
    {
        config([
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '',
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram configuration missing.', [
                'bot_token_configured' => false,
                'chat_id_configured' => false,
            ]);
        Http::fake();

        $sent = app(TelegramBotService::class)->sendMessage('Hello');

        $this->assertFalse($sent);
        Http::assertNothingSent();
    }

    public function test_returns_false_when_telegram_rejects_the_message(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 400,
            ], 400),
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram send failed.', \Mockery::type('array'));
        Log::shouldReceive('error')
            ->once()
            ->with('Telegram send exhausted retries.', [
                'final_status' => '400',
            ]);

        $sent = app(TelegramBotService::class)->sendMessage('Hello');

        $this->assertFalse($sent);
    }

    #[DataProvider('telegramErrorStatuses')]
    public function test_retries_and_returns_false_for_telegram_api_errors(int $status): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => $status,
            ], $status),
        ]);
        Log::shouldReceive('warning')
            ->times(in_array($status, [429, 500], true) ? 3 : 1)
            ->with('Telegram send failed.', \Mockery::type('array'));
        Log::shouldReceive('error')
            ->once()
            ->with('Telegram send exhausted retries.', [
                'final_status' => (string) $status,
            ]);

        $sent = app(TelegramBotService::class)->sendMessage('Hello');

        $this->assertFalse($sent);
        Http::assertSentCount(in_array($status, [429, 500], true) ? 3 : 1);
    }

    public function test_connection_check_verifies_the_private_chat_without_sending_a_message(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/bottest-token/getMe' => Http::response(['ok' => true], 200),
            'https://api.telegram.org/bottest-token/getChat*' => Http::response([
                'ok' => true,
                'result' => ['type' => 'private'],
            ], 200),
        ]);

        $this->assertTrue(app(TelegramBotService::class)->checkConnection());
        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request): bool =>
            str_ends_with($request->url(), '/sendMessage')
        );
    }

    public function test_safe_connection_command_reports_status_without_sending_a_message(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/bottest-token/getMe' => Http::response(['ok' => true], 200),
            'https://api.telegram.org/bottest-token/getChat*' => Http::response([
                'ok' => true,
                'result' => ['type' => 'private'],
            ], 200),
        ]);

        $this->artisan('telegram:check-connection')
            ->expectsOutput('Telegram bot and configured chat are reachable. No message was sent.')
            ->assertExitCode(0);

        Http::assertNotSent(fn (Request $request): bool =>
            str_ends_with($request->url(), '/sendMessage')
        );
    }

    public function test_connection_check_supports_group_chat_ids(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/bottest-token/getMe' => Http::response(['ok' => true], 200),
            'https://api.telegram.org/bottest-token/getChat*' => Http::response([
                'ok' => true,
                'result' => ['type' => 'supergroup'],
            ], 200),
        ]);

        $this->assertTrue(app(TelegramBotService::class)->checkConnection());
        Http::assertSentCount(2);
    }

    public static function telegramErrorStatuses(): array
    {
        return [
            'invalid token' => [401],
            'forbidden' => [403],
            'rate limited' => [429],
            'server error' => [500],
        ];
    }
}
