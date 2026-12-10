<?php

namespace Tests\Unit;

use App\Services\TelegramBotService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TelegramBotServiceTest extends TestCase
{
    public function test_sends_a_message_to_telegram(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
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
                    'chat_id' => '-100123',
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

    public function test_does_not_retry_a_non_retryable_client_error(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 400,
            ], 400),
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram send failed.', [
                'attempt' => 1,
                'status' => 400,
                'error_code' => 400,
            ]);

        $sent = app(TelegramBotService::class)->sendMessage('Hello');

        $this->assertFalse($sent);
        Http::assertSentCount(1);
    }

    public function test_does_not_send_when_only_the_token_is_missing(): void
    {
        config([
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '-100123',
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram configuration missing.', [
                'bot_token_configured' => false,
                'chat_id_configured' => true,
            ]);
        Http::fake();

        $this->assertFalse(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertNothingSent();
    }

    public function test_does_not_send_when_only_the_chat_id_is_missing(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '',
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram configuration missing.', [
                'bot_token_configured' => true,
                'chat_id_configured' => false,
            ]);
        Http::fake();

        $this->assertFalse(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertNothingSent();
    }

    public function test_does_not_retry_an_invalid_token_response(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 401,
            ], 401),
        ]);

        $this->assertFalse(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(1);
    }

    public function test_retries_a_rate_limit_response_with_bounded_attempts(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fakeSequence('https://api.telegram.org/*')
            ->push([
                'ok' => false,
                'error_code' => 429,
                'parameters' => ['retry_after' => 0],
            ], 429)
            ->push(['ok' => true], 200);

        $this->assertTrue(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(2);
    }

    public function test_retries_a_server_error_and_succeeds(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fakeSequence('https://api.telegram.org/*')
            ->push(['ok' => false], 503)
            ->push(['ok' => true], 200);

        $this->assertTrue(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(2);
    }

    public function test_retries_a_connection_timeout_then_succeeds(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fakeSequence('https://api.telegram.org/*')
            ->pushFailedConnection('timed out')
            ->push(['ok' => true], 200);

        $this->assertTrue(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(2);
    }

    public function test_stops_after_the_bounded_number_of_transient_retries(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fakeSequence('https://api.telegram.org/*')
            ->push(['ok' => false], 503)
            ->push(['ok' => false], 503)
            ->push(['ok' => false], 503);

        $this->assertFalse(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(3);
    }
}
