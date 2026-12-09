<?php

namespace Tests\Feature;

use App\Models\TelegramNotificationLog;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_once_prevents_duplicate_successful_notifications(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $notifications = app(TelegramNotificationService::class);

        $first = $notifications->sendOnce(
            'stock_in',
            'Stock in test',
            null,
            null,
            'StockReceiving',
            123,
            'stock_in:123:test'
        );
        $second = $notifications->sendOnce(
            'stock_in',
            'Stock in test',
            null,
            null,
            'StockReceiving',
            123,
            'stock_in:123:test'
        );

        $this->assertTrue($first);
        $this->assertTrue($second);
        $this->assertSame(1, TelegramNotificationLog::count());
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_in:123:test',
            'status' => 'sent',
        ]);
        Http::assertSentCount(1);
    }

    public function test_failed_notification_can_be_retried(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::sequence()
                ->push(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request'], 400)
                ->push(['ok' => true], 200),
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'stock_out',
            'Stock out test',
            null,
            null,
            'StockIssuing',
            456,
            'stock_out:456:test'
        );

        $this->assertFalse($sent);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_out:456:test',
            'status' => 'failed',
        ]);

        $retried = app(TelegramNotificationService::class)->sendOnce(
            'stock_out',
            'Stock out test',
            null,
            null,
            'StockIssuing',
            456,
            'stock_out:456:test'
        );

        $this->assertTrue($retried);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_out:456:test',
            'status' => 'sent',
        ]);
    }
}
