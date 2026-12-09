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

    public function test_does_not_retry_permanent_telegram_errors_and_logs_the_description(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 403,
                'description' => 'Forbidden: bot cannot send messages to this chat',
            ], 403),
        ]);
        Log::shouldReceive('warning')
            ->once()
            ->with('Telegram send failed.', \Mockery::on(
                fn (array $context): bool =>
                    $context['status'] === 403
                    && $context['error_code'] === 403
                    && $context['error_description'] === 'Forbidden: bot cannot send messages to this chat'
            ));

        $sent = app(TelegramBotService::class)->sendMessage('Hello');

        $this->assertFalse($sent);
        Http::assertSentCount(1);
    }

    public function test_does_not_retry_a_bad_request(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 400,
                'description' => 'Bad Request',
            ], 400),
        ]);

        $this->assertFalse(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(1);
    }

    public function test_retries_a_rate_limit_according_to_the_retry_after_value(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::sequence()
                ->push([
                    'ok' => false,
                    'error_code' => 429,
                    'description' => 'Too Many Requests',
                    'parameters' => ['retry_after' => 0],
                ], 429)
                ->push(['ok' => true], 200),
        ]);

        $this->assertTrue(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(2);
    }

    public function test_retries_a_server_error_once(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::sequence()
                ->push(['ok' => false, 'error_code' => 500, 'description' => 'Server Error'], 500)
                ->push(['ok' => true], 200),
        ]);

        $this->assertTrue(app(TelegramBotService::class)->sendMessage('Hello'));
        Http::assertSentCount(2);
    }

    public function test_rejects_messages_over_telegram_limit_without_sending_them(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake();

        $this->assertFalse(app(TelegramBotService::class)->sendMessage(str_repeat('x', 4097)));
        Http::assertNothingSent();
    }
}
