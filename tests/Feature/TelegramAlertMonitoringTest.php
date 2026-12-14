<?php

namespace Tests\Feature;

use App\Models\TelegramNotificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramAlertMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTelegram(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);
    }

    private function failedAlert(string $key = 'stock_in:12:1:1:1', int $attempts = 1): TelegramNotificationLog
    {
        return TelegramNotificationLog::create([
            'notification_type' => 'stock_in',
            'related_transaction_type' => 'StockReceiving',
            'related_transaction_id' => 12,
            'idempotency_key' => $key,
            'message' => 'Stored alert text for ' . $key,
            'status' => 'failed',
            'attempt_count' => $attempts,
            'error_category' => 'telegram_api',
        ]);
    }

    public function test_health_reports_nothing_when_delivery_is_clean(): void
    {
        $this->fakeTelegram();

        $this->artisan('telegram:health')->assertSuccessful();

        $this->assertSame(0, TelegramNotificationLog::count());
        Http::assertNothingSent();
    }

    public function test_health_alerts_the_chat_once_about_failed_sends(): void
    {
        $this->fakeTelegram();
        $this->failedAlert();

        $this->artisan('telegram:health')->assertSuccessful();

        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Telegram delivery problems')
            && str_contains($request['text'], 'stock_in')
        );
        Http::assertSentCount(1);

        $this->artisan('telegram:health')
            ->expectsOutputToContain('already reported')
            ->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'notification_type' => 'health_report',
            'status' => 'sent',
        ]);
    }

    public function test_health_counts_rows_stuck_in_sending(): void
    {
        $this->fakeTelegram();

        TelegramNotificationLog::create([
            'notification_type' => 'stock_out',
            'idempotency_key' => 'stock_out:99:stuck',
            'message' => 'Stuck alert',
            'status' => 'sending',
            'claim_token' => 'test-claim-token',
            'claimed_at' => now()->subMinutes(30),
            'attempt_count' => 1,
        ]);

        $this->artisan('telegram:health')->assertSuccessful();

        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stuck in sending / កំពុងផ្ញើគាំង:</b> 1')
        );
    }

    public function test_retry_command_resends_the_stored_message(): void
    {
        $this->fakeTelegram();
        $this->failedAlert();

        $this->artisan('telegram:retry-failed')->assertSuccessful();

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request['text'] === 'Stored alert text for stock_in:12:1:1:1'
        );
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_in:12:1:1:1',
            'status' => 'sent',
            'attempt_count' => 2,
        ]);
    }

    public function test_retry_command_skips_alerts_that_reached_the_attempt_limit(): void
    {
        $this->fakeTelegram();
        $this->failedAlert('stock_in:12:1:1:2', 3);

        $this->artisan('telegram:retry-failed')->assertSuccessful();

        Http::assertNothingSent();
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_in:12:1:1:2',
            'status' => 'failed',
            'attempt_count' => 3,
        ]);
    }

    public function test_retry_command_resends_rows_stuck_in_sending_past_the_lease(): void
    {
        $this->fakeTelegram();

        TelegramNotificationLog::create([
            'notification_type' => 'stock_out',
            'idempotency_key' => 'stock_out:99:stuck',
            'message' => 'Stuck alert text',
            'status' => 'sending',
            'claim_token' => 'test-claim-token',
            'claimed_at' => now()->subMinutes(30),
            'attempt_count' => 1,
        ]);

        $this->artisan('telegram:retry-failed')->assertSuccessful();

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request['text'] === 'Stuck alert text'
        );
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_out:99:stuck',
            'status' => 'sent',
            'attempt_count' => 2,
            'claim_token' => null,
        ]);
    }

    public function test_retry_command_leaves_rows_still_inside_the_lease(): void
    {
        $this->fakeTelegram();

        TelegramNotificationLog::create([
            'notification_type' => 'stock_out',
            'idempotency_key' => 'stock_out:98:fresh',
            'message' => 'Fresh claim text',
            'status' => 'sending',
            'claim_token' => 'test-claim-token',
            'claimed_at' => now()->subSeconds(30),
            'attempt_count' => 1,
        ]);

        $this->artisan('telegram:retry-failed')
            ->expectsOutputToContain('No failed or stuck Telegram alerts to retry.')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_out:98:fresh',
            'status' => 'sending',
            'attempt_count' => 1,
        ]);
    }

    public function test_retry_command_fails_when_telegram_still_rejects_the_message(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => false], 400),
        ]);
        $this->failedAlert();

        $this->artisan('telegram:retry-failed')->assertFailed();

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_in:12:1:1:1',
            'status' => 'failed',
            'attempt_count' => 2,
        ]);
    }
}
