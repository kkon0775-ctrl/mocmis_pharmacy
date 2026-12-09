<?php

namespace Tests\Feature;

use App\Models\StockIssuing;
use App\Models\TelegramNotificationLog;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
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

    public function test_stock_out_notification_failure_is_logged_without_exception_message(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->with(
                'Telegram stock-out notification failed after the issuing transaction committed.',
                [
                    'issuing_id' => 456,
                    'exception' => RuntimeException::class,
                ]
            );

        $issuing = \Mockery::mock(StockIssuing::class)->makePartial();
        $issuing->shouldReceive('fresh')->once()->andThrow(new RuntimeException('sensitive exception details'));
        $issuing->shouldReceive('getKey')->andReturn(456);

        app(TelegramNotificationService::class)->sendStockOutSafely($issuing);
    }

    public function test_monthly_report_tracks_completion_and_prevents_duplicate_messages(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $notifications = app(TelegramNotificationService::class);
        $this->assertTrue($notifications->sendReportOnce('2026-11', ['Part one', 'Part two']));
        $this->assertTrue($notifications->sendReportOnce('2026-11', ['Part one', 'Part two']));

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-11',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-11:part:1',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-11:part:2',
            'status' => 'sent',
        ]);
        Http::assertSentCount(2);
    }

    public function test_monthly_report_retry_resends_only_failed_parts(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::sequence()
                ->push(['ok' => true], 200)
                ->push(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request'], 400)
                ->push(['ok' => true], 200),
        ]);

        $notifications = app(TelegramNotificationService::class);
        $this->assertFalse($notifications->sendReportOnce('2026-11', ['Part one', 'Part two']));
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-11',
            'status' => 'failed',
        ]);

        $this->assertTrue($notifications->sendReportOnce('2026-11', ['Part one', 'Part two']));
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-11',
            'status' => 'sent',
        ]);
        Http::assertSentCount(3);
    }

    public function test_telegram_failure_status_and_safe_error_details_are_recorded(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 403,
                'description' => 'Forbidden',
            ], 403),
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'monthly_report',
            'Test report',
            null,
            null,
            null,
            null,
            'monthly_report:2026-11:part:1'
        );

        $this->assertFalse($sent);
        $log = TelegramNotificationLog::where('idempotency_key', 'monthly_report:2026-11:part:1')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertSame('403', $log->telegram_response_status);
        $this->assertStringContainsString('Forbidden', $log->error_message);
        $this->assertStringNotContainsString('test-token', $log->error_message);
    }
}
