<?php

namespace Tests\Feature;

use App\Models\TelegramNotificationLog;
use App\Services\TelegramNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
                ->push(['ok' => false, 'error_code' => 400], 400)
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
        Http::assertSentCount(2);
    }

    public function test_duplicate_send_is_skipped_while_the_first_send_is_in_progress(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        $notifications = app(TelegramNotificationService::class);
        $duplicateResult = null;

        Http::fake(function () use ($notifications, &$duplicateResult) {
            $duplicateResult = $notifications->sendOnce(
                'stock_in',
                'Stock in test',
                null,
                null,
                'StockReceiving',
                789,
                'stock_in:789:concurrent'
            );

            return Http::response(['ok' => true], 200);
        });

        $firstResult = $notifications->sendOnce(
            'stock_in',
            'Stock in test',
            null,
            null,
            'StockReceiving',
            789,
            'stock_in:789:concurrent'
        );

        $this->assertTrue($firstResult);
        $this->assertFalse($duplicateResult);
        $this->assertSame(1, TelegramNotificationLog::count());
        Http::assertSentCount(1);
    }

    public function test_abandoned_pending_notification_is_reclaimed_after_its_lease_expires(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        TelegramNotificationLog::create([
            'notification_type' => 'stock_in',
            'idempotency_key' => 'stock_in:999:abandoned',
            'status' => 'pending',
            'claim_token' => 'old-claim-token',
            'claimed_at' => now()->subMinutes(3),
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'stock_in',
            'Stock in test',
            null,
            null,
            'StockReceiving',
            999,
            'stock_in:999:abandoned'
        );

        $this->assertTrue($sent);
        $log = TelegramNotificationLog::where('idempotency_key', 'stock_in:999:abandoned')->firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertNull($log->claim_token);
        $this->assertNull($log->claimed_at);
        Http::assertSentCount(1);
    }

    public function test_expired_claim_owner_cannot_overwrite_reclaimed_claim_completion(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '-100123',
        ]);
        $notifications = app(TelegramNotificationService::class);
        $requestCount = 0;
        $newOwnerSent = null;
        Log::shouldReceive('error')
            ->once()
            ->with('Telegram notification result could not be recorded because its claim changed.', [
                'notification_type' => 'stock_in',
            ]);

        Http::fake(function () use ($notifications, &$requestCount, &$newOwnerSent) {
            $requestCount++;

            if ($requestCount === 1) {
                TelegramNotificationLog::where('idempotency_key', 'stock_in:1000:ownership')
                    ->update(['claimed_at' => now()->subMinutes(3)]);

                $newOwnerSent = $notifications->sendOnce(
                    'stock_in',
                    'Stock in test',
                    null,
                    null,
                    'StockReceiving',
                    1000,
                    'stock_in:1000:ownership'
                );
            }

            return Http::response(['ok' => true], 200);
        });

        $oldOwnerSent = $notifications->sendOnce(
            'stock_in',
            'Stock in test',
            null,
            null,
            'StockReceiving',
            1000,
            'stock_in:1000:ownership'
        );

        $log = TelegramNotificationLog::where('idempotency_key', 'stock_in:1000:ownership')->firstOrFail();
        $this->assertFalse($oldOwnerSent);
        $this->assertTrue($newOwnerSent);
        $this->assertSame('sent', $log->status);
        $this->assertNull($log->claim_token);
        $this->assertNull($log->claimed_at);
        Http::assertSentCount(2);
    }

    public function test_pharmacy_scheduler_events_use_shared_single_server_locks(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'pharmacy:'))
            ->values();

        $this->assertCount(3, $events);

        foreach ($events as $event) {
            $this->assertTrue($event->onOneServer);
            $this->assertTrue($event->withoutOverlapping);
            $this->assertSame('Asia/Phnom_Penh', $event->timezone);
        }
    }
}
