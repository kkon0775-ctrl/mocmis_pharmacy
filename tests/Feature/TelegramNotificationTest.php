<?php

namespace Tests\Feature;

use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\TelegramNotificationLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineRequest;
use App\Models\MedicineRequestItem;
use App\Models\Role;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class TelegramNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_once_prevents_duplicate_successful_notifications(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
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
            'services.telegram.chat_id' => '100123',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => Http::sequence()
                ->push(['ok' => false], 500)
                ->push(['ok' => false], 500)
                ->push(['ok' => false], 500)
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
            'attempt_count' => 1,
            'error_category' => 'telegram_api',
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

    public function test_duplicate_send_does_not_claim_a_recent_in_flight_delivery(): void
    {
        $this->configureTelegram();
        Http::fake();
        TelegramNotificationLog::create([
            'notification_type' => 'stock_in',
            'idempotency_key' => 'stock_in:in-flight',
            'status' => 'sending',
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'stock_in',
            'Duplicate test',
            null,
            null,
            null,
            null,
            'stock_in:in-flight'
        );

        $this->assertFalse($sent);
        Http::assertNothingSent();
    }

    public function test_stale_claim_cannot_overwrite_a_newer_claim_result(): void
    {
        $this->configureTelegram();
        $log = TelegramNotificationLog::create([
            'notification_type' => 'stock_in',
            'idempotency_key' => 'stock_in:stale-owner',
            'status' => 'pending',
        ]);
        Http::fake([
            'https://api.telegram.org/*' => function () use ($log) {
                TelegramNotificationLog::whereKey($log->id)->update([
                    'claim_token' => 'newer-claim-token',
                ]);

                return Http::response(['ok' => true], 200);
            },
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'stock_in',
            'Stale claim test',
            null,
            null,
            null,
            null,
            'stock_in:stale-owner'
        );

        $this->assertFalse($sent);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'id' => $log->id,
            'status' => 'sending',
            'claim_token' => 'newer-claim-token',
        ]);
    }

    public function test_expired_claim_lease_can_be_reclaimed_for_delivery(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        TelegramNotificationLog::create([
            'notification_type' => 'stock_in',
            'idempotency_key' => 'stock_in:expired-lease',
            'status' => 'sending',
            'claim_token' => 'expired-claim-token',
            'claimed_at' => now()->subMinutes(10),
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'stock_in',
            'Expired lease test',
            null,
            null,
            null,
            null,
            'stock_in:expired-lease'
        );

        $this->assertTrue($sent);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'stock_in:expired-lease',
            'status' => 'sent',
            'claim_token' => null,
            'claimed_at' => null,
        ]);
        Http::assertSentCount(1);
    }

    public function test_stock_notification_processing_failures_are_logged_and_swallowed(): void
    {
        config(['services.telegram.bot_token' => 'test-token']);
        Log::shouldReceive('error')
            ->twice()
            ->with(
                'Post-commit Telegram notification failed.',
                \Mockery::on(fn (array $context): bool =>
                    $context['exception'] === RuntimeException::class
                    && !array_key_exists('message', $context)
                )
            );

        $notifications = app(TelegramNotificationService::class);
            /** @var StockReceiving&\Mockery\LegacyMockInterface $receiving */
        $receiving = \Mockery::mock(StockReceiving::class)->makePartial();
        $receiving->shouldReceive('fresh')->once()->andThrow(new RuntimeException('request failed for test-token'));
        $receiving->shouldReceive('getKey')->andReturn(123);
        $notifications->sendStockInSafely($receiving);

            /** @var StockIssuing&\Mockery\LegacyMockInterface $issuing */
        $issuing = \Mockery::mock(StockIssuing::class)->makePartial();
        $issuing->shouldReceive('fresh')->once()->andThrow(new RuntimeException('request failed for test-token'));
        $issuing->shouldReceive('getKey')->andReturn(456);
        $notifications->sendStockOutSafely($issuing);
    }

    public function test_receiving_and_issuing_notifications_include_committed_stock_context(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();

        $receiving = StockReceiving::create([
            'receiving_number' => 'REC-TEST-1',
            'supplier_id' => $fixture['supplier']->id,
            'warehouse_id' => $fixture['warehouse']->id,
            'receiving_date' => now()->toDateString(),
            'total_amount' => 2,
            'received_by' => $fixture['user']->id,
            'verified_by' => $fixture['user']->id,
            'verified_at' => now(),
            'status' => 'completed',
            'verification_status' => 'verified',
        ]);
        StockReceivingItem::create([
            'stock_receiving_id' => $receiving->id,
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'batch_number' => $fixture['batch']->batch_number,
            'expiration_date' => $fixture['batch']->expiration_date->toDateString(),
            'quantity' => 2,
            'unit_price' => 1,
            'total_price' => 2,
        ]);
        StockMovement::create([
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'warehouse_id' => $fixture['warehouse']->id,
            'type' => 'RECEIVING',
            'reference_type' => 'StockReceiving',
            'reference_id' => $receiving->id,
            'reference_number' => $receiving->receiving_number,
            'quantity' => 2,
            'previous_stock' => 8,
            'current_stock' => 10,
            'user_id' => $fixture['user']->id,
            'movement_date' => now()->toDateString(),
        ]);

        $issuing = StockIssuing::create([
            'issuing_number' => 'ISS-TEST-1',
            'issuing_date' => now()->toDateString(),
            'warehouse_id' => $fixture['warehouse']->id,
            'receiving_department' => 'OPD',
            'issued_by' => $fixture['user']->id,
            'approved_by' => $fixture['user']->id,
            'approved_at' => now(),
            'status' => 'completed',
            'approval_status' => 'approved',
        ]);
        StockIssuingItem::create([
            'stock_issuing_id' => $issuing->id,
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'quantity' => 3,
            'unit_price' => 1,
        ]);
        StockMovement::create([
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'warehouse_id' => $fixture['warehouse']->id,
            'type' => 'ISSUING',
            'reference_type' => 'StockIssuing',
            'reference_id' => $issuing->id,
            'reference_number' => $issuing->issuing_number,
            'quantity' => -3,
            'previous_stock' => 10,
            'current_stock' => 7,
            'user_id' => $fixture['user']->id,
            'movement_date' => now()->toDateString(),
        ]);

        $notifications = app(TelegramNotificationService::class);
        $notifications->sendStockInSafely($receiving);
        $notifications->sendStockOutSafely($issuing);

        $this->assertDatabaseHas('telegram_notification_logs', [
            'related_transaction_type' => 'StockReceiving',
            'related_transaction_id' => $receiving->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'related_transaction_type' => 'StockIssuing',
            'related_transaction_id' => $issuing->id,
            'status' => 'sent',
        ]);
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'REC-TEST-1')
            && str_contains($request['text'], '2.00')
            && str_contains($request['text'], 'Previous stock / ស្តុកមុន')
            && str_contains($request['text'], 'Supplier / អ្នកផ្គត់ផ្គង់')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Remaining stock / ស្តុកនៅសល់')
            && str_contains($request['text'], 'ISS-TEST-1')
            && str_contains($request['text'], 'Destination / ផ្នែកទទួល')
            && str_contains($request['text'], 'Issuing user / អ្នកបញ្ចេញ')
        );
    }

    public function test_stock_cancellation_notifications_are_idempotent(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $receiving = StockReceiving::create([
            'receiving_number' => 'REC-CANCEL-1',
            'supplier_id' => $fixture['supplier']->id,
            'warehouse_id' => $fixture['warehouse']->id,
            'receiving_date' => now()->toDateString(),
            'received_by' => $fixture['user']->id,
            'status' => 'cancelled',
            'verification_status' => 'verified',
        ]);
        StockReceivingItem::create([
            'stock_receiving_id' => $receiving->id,
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'batch_number' => $fixture['batch']->batch_number,
            'expiration_date' => $fixture['batch']->expiration_date->toDateString(),
            'quantity' => 2,
            'unit_price' => 1,
            'total_price' => 2,
        ]);
        $notifications = app(TelegramNotificationService::class);

        $notifications->sendStockCancellationSafely($receiving);
        $notifications->sendStockCancellationSafely($receiving);

        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stock receiving cancelled')
            && str_contains($request['text'], 'REC-CANCEL-1')
        );
    }

    public function test_request_adjustment_transfer_user_and_report_events_are_sent(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $destination = Warehouse::create([
            'code' => 'WH-TEST-DEST',
            'name' => 'Test destination',
            'type' => 'sub',
            'is_active' => true,
        ]);

        $request = MedicineRequest::create([
            'request_number' => 'REQ-TEST-1',
            'request_type' => 'quarterly',
            'request_date' => now()->toDateString(),
            'warehouse_id' => $fixture['warehouse']->id,
            'status' => 'submitted',
            'requested_by' => $fixture['user']->id,
            'approved_by' => $fixture['user']->id,
        ]);
        MedicineRequestItem::create([
            'medicine_request_id' => $request->id,
            'medicine_id' => $fixture['medicine']->id,
            'requested_quantity' => 4,
        ]);

        $adjustment = StockAdjustment::create([
            'adjustment_number' => 'ADJ-TEST-1',
            'adjustment_date' => now()->toDateString(),
            'adjusted_by' => $fixture['user']->id,
            'authorized_by' => $fixture['user']->id,
            'reason' => 'physical_count',
            'status' => 'approved',
            'approved_at' => now(),
        ]);
        StockAdjustmentItem::create([
            'stock_adjustment_id' => $adjustment->id,
            'medicine_id' => $fixture['medicine']->id,
            'batch_id' => $fixture['batch']->id,
            'system_quantity' => 10,
            'physical_quantity' => 9,
            'difference_quantity' => -1,
            'type' => 'decrease',
        ]);

        $destinationBatch = MedicineBatch::create([
            'medicine_id' => $fixture['medicine']->id,
            'warehouse_id' => $destination->id,
            'supplier_id' => $fixture['supplier']->id,
            'batch_number' => 'BATCH-TEST-DEST',
            'expiration_date' => now()->addMonths(6)->toDateString(),
            'received_quantity' => 3,
            'remaining_quantity' => 3,
            'status' => 'active',
        ]);
        $fixture['batch']->update(['remaining_quantity' => 7]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-TEST-1',
            'transfer_date' => now()->toDateString(),
            'source_warehouse_id' => $fixture['warehouse']->id,
            'destination_warehouse_id' => $destination->id,
            'requested_by' => $fixture['user']->id,
            'required_approvals' => 1,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'medicine_id' => $fixture['medicine']->id,
            'source_batch_id' => $fixture['batch']->id,
            'destination_batch_id' => $destinationBatch->id,
            'requested_quantity' => 3,
            'transferred_quantity' => 3,
        ]);

        $targetUser = User::factory()->create([
            'username' => 'target-' . uniqid(),
            'is_active' => false,
        ]);
        $role = Role::where('name', 'pharmacy')->firstOrFail();
        $notifications = app(TelegramNotificationService::class);
        $notifications->sendMedicineRequestSafely($request);
        $notifications->sendStockAdjustmentSafely($adjustment);
        $notifications->sendStockTransferSafely($transfer);
        $notifications->sendUserCreatedSafely($targetUser, $fixture['user'], [$role->name]);
        $notifications->sendUserStatusSafely($targetUser, $fixture['user']);
        $notifications->sendUserRolesChangedSafely($targetUser, [$role->name], $fixture['user'], 'event-1');
        $notifications->sendRolePermissionsChangedSafely($role, ['View Medicines'], $fixture['user'], 'event-1');
        $notifications->sendReportExportSafely(
            'current_stock',
            now()->startOfMonth()->toDateString(),
            now()->toDateString(),
            $fixture['user'],
            'report.csv'
        );

        $this->assertDatabaseHas('telegram_notification_logs', [
            'related_transaction_type' => 'MedicineRequest',
            'related_transaction_id' => $request->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'related_transaction_type' => 'StockAdjustment',
            'related_transaction_id' => $adjustment->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'related_transaction_type' => 'StockTransfer',
            'related_transaction_id' => $transfer->id,
            'status' => 'sent',
        ]);
        Http::assertSentCount(8);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Medicine request submitted')
            && str_contains($request['text'], 'REQ-TEST-1')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stock transfer completed')
            && str_contains($request['text'], 'Source branch / ឃ្លាំងប្រភព')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Pharmacy report exported')
            && str_contains($request['text'], 'report.csv')
        );
    }

    public function test_transfer_lifecycle_events_are_idempotent_and_distinct(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-LIFECYCLE',
            'transfer_date' => now()->toDateString(),
            'source_warehouse_id' => $fixture['warehouse']->id,
            'destination_warehouse_id' => $fixture['warehouse']->id,
            'requested_by' => $fixture['user']->id,
            'required_approvals' => 1,
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'medicine_id' => $fixture['medicine']->id,
            'requested_quantity' => 1,
            'transferred_quantity' => 1,
        ]);
        $notifications = app(TelegramNotificationService::class);

        $notifications->sendStockTransferSafely($transfer, 'created', 'created');
        $notifications->sendStockTransferSafely($transfer, 'approved', 'approval:1');
        $notifications->sendStockTransferSafely($transfer, 'completed', 'completed');
        $notifications->sendStockTransferSafely($transfer, 'completed', 'completed');

        Http::assertSentCount(3);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stock transfer created')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stock transfer approved')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Stock transfer completed')
        );
    }

    public function test_supplier_and_user_events_exclude_contact_and_password_values(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $supplier = $fixture['supplier'];
        $supplier->update([
            'email' => 'supplier-private@example.invalid',
            'phone' => '555000111',
            'contact_person' => 'Private supplier contact',
        ]);
        $targetUser = User::factory()->create([
            'username' => 'sensitive-test-' . uniqid(),
            'email' => 'user-private@example.invalid',
            'phone_number' => '555000222',
        ]);
        $notifications = app(TelegramNotificationService::class);

        $notifications->sendSupplierEventSafely($supplier, 'updated', 'audit-test');
        $notifications->sendUserInfoChangedSafely(
            $targetUser,
            ['email', 'phone_number', 'password'],
            $fixture['user'],
            'audit-test'
        );

        Http::assertSentCount(2);
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'supplier-private@example.invalid')
            || str_contains($request['text'], '555000111')
            || str_contains($request['text'], 'Private supplier contact')
            || str_contains($request['text'], 'user-private@example.invalid')
            || str_contains($request['text'], '555000222')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Password changed')
            && !str_contains($request['text'], 'password-value')
        );
    }

    public function test_expiry_alerts_cover_required_intervals_and_expired_batches(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $notifications = app(TelegramNotificationService::class);

        foreach ([30, 15, 7, 3, 1, 0] as $days) {
            $this->assertTrue($notifications->sendExpiryAlert($fixture['batch'], $days));
        }

        $this->assertSame(6, TelegramNotificationLog::where('batch_id', $fixture['batch']->id)->count());
        Http::assertSentCount(6);
    }

    public function test_expiry_and_low_stock_alerts_are_deduplicated_until_recovery(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture(['min_stock_level' => 5]);
        $notifications = app(TelegramNotificationService::class);

        $this->assertTrue($notifications->sendExpiryAlert($fixture['batch'], 7));
        $this->assertTrue($notifications->sendExpiryAlert($fixture['batch'], 7));
        Http::assertSentCount(1);

        $lowStockFixture = $this->createMedicineFixture(['min_stock_level' => 5]);
        $lowStockMedicine = $lowStockFixture['medicine'];
        $lowStockFixture['batch']->update(['remaining_quantity' => 0]);
        $this->assertTrue($notifications->sendLowStockAlert($lowStockMedicine));
        $this->assertTrue($notifications->sendLowStockAlert($lowStockMedicine));
        Http::assertSentCount(2);

        MedicineBatch::create([
            'medicine_id' => $lowStockMedicine->id,
            'warehouse_id' => $fixture['warehouse']->id,
            'batch_number' => 'BATCH-RECOVERY',
            'expiration_date' => now()->addMonths(6)->toDateString(),
            'received_quantity' => 10,
            'remaining_quantity' => 10,
            'status' => 'active',
        ]);
        $this->assertFalse($notifications->sendLowStockAlert($lowStockMedicine));

        MedicineBatch::where('medicine_id', $lowStockMedicine->id)->update(['remaining_quantity' => 2]);
        $this->assertTrue($notifications->sendLowStockAlert($lowStockMedicine));
        Http::assertSentCount(3);
    }

    public function test_out_of_stock_alert_is_deduplicated_until_replenishment(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $fixture = $this->createMedicineFixture();
        $medicine = $fixture['medicine'];
        $fixture['batch']->update(['remaining_quantity' => 0]);
        $notifications = app(TelegramNotificationService::class);

        $this->assertTrue($notifications->sendOutOfStockAlert($medicine));
        $this->assertTrue($notifications->sendOutOfStockAlert($medicine));
        Http::assertSentCount(1);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'notification_type' => 'out_of_stock',
            'status' => 'sent',
        ]);

        $fixture['batch']->update(['remaining_quantity' => 5]);
        $this->assertFalse($notifications->sendOutOfStockAlert($medicine));

        $fixture['batch']->update(['remaining_quantity' => 0]);
        $this->assertTrue($notifications->sendOutOfStockAlert($medicine));
        Http::assertSentCount(2);
    }

    public function test_rolled_back_transaction_does_not_send_after_commit_notification(): void
    {
        $this->configureTelegram();
        Http::fake();
        $fixture = $this->createMedicineFixture();
        $request = MedicineRequest::create([
            'request_number' => 'REQ-ROLLBACK',
            'request_type' => 'quarterly',
            'request_date' => now()->toDateString(),
            'requested_by' => $fixture['user']->id,
            'status' => 'submitted',
        ]);

        try {
            DB::transaction(function () use ($request): void {
                DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendMedicineRequestSafely($request));
                throw new RuntimeException('rollback test');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        Http::assertNothingSent();
        $this->assertDatabaseMissing('telegram_notification_logs', [
            'related_transaction_type' => 'MedicineRequest',
            'related_transaction_id' => $request->id,
        ]);
    }

    public function test_rolled_back_stock_receiving_does_not_send_after_commit_notification(): void
    {
        $this->configureTelegram();
        Http::fake();
        $fixture = $this->createMedicineFixture();

        try {
            DB::transaction(function () use ($fixture): void {
                $receiving = StockReceiving::create([
                    'receiving_number' => 'REC-ROLLBACK',
                    'supplier_id' => $fixture['supplier']->id,
                    'warehouse_id' => $fixture['warehouse']->id,
                    'receiving_date' => now()->toDateString(),
                    'total_amount' => 10,
                    'received_by' => $fixture['user']->id,
                    'verified_by' => $fixture['user']->id,
                    'verified_at' => now(),
                    'status' => 'completed',
                    'verification_status' => 'verified',
                ]);

                DB::afterCommit(fn () => app(TelegramNotificationService::class)->sendStockInSafely($receiving));
                throw new RuntimeException('rollback stock receiving test');
            });
        } catch (RuntimeException) {
            // Expected rollback.
        }

        Http::assertNothingSent();
        $this->assertDatabaseMissing('telegram_notification_logs', [
            'related_transaction_type' => 'StockReceiving',
        ]);
    }

    public function test_missing_configuration_is_recorded_as_a_safe_delivery_failure(): void
    {
        config([
            'services.telegram.bot_token' => '',
            'services.telegram.chat_id' => '',
        ]);
        Http::fake();
        Log::shouldReceive('warning')->once()->with('Telegram configuration missing.', [
            'bot_token_configured' => false,
            'chat_id_configured' => false,
        ]);

        $sent = app(TelegramNotificationService::class)->sendOnce(
            'test',
            'No credentials',
            null,
            null,
            null,
            null,
            'missing-config:test'
        );

        $this->assertFalse($sent);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'missing-config:test',
            'status' => 'failed',
        ]);
        Http::assertNothingSent();
    }

    public function test_cron_endpoint_requires_a_bearer_secret(): void
    {
        config(['services.cron.secret' => 'test-cron-secret']);

        $this->getJson('/api/cron/pharmacy-alerts')->assertUnauthorized();

        Artisan::shouldReceive('call')->never();
    }

    public function test_cron_endpoint_runs_due_tasks_sequentially_under_one_global_lock(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 17:30:00', 'UTC'));
        config(['services.cron.secret' => 'test-cron-secret']);
        Http::fake();

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->ordered()
            ->andReturn(0);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report', ['--date' => '2027-01-01'])
            ->ordered()
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('monthly_report', 'monthly_report:2026-12');

                return 0;
            });
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:yearly-report', ['--date' => '2027-01-01'])
            ->ordered()
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('yearly_report', 'yearly_report:2026');

                return 0;
            });

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('pharmacy_cron_locks', [
            'lock_name' => 'pharmacy-telegram-workflow',
            'lock_token' => null,
            'locked_until' => null,
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-12',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2026',
            'status' => 'sent',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_rejects_concurrent_invocations_with_the_global_lock(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('monthly_report', 'monthly_report:2026-11');
        $this->markReportAsSent('yearly_report', 'yearly_report:2025');
        Http::fake();

        $headers = ['Authorization' => 'Bearer test-cron-secret'];
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturnUsing(function () use ($headers): int {
                $lock = DB::table('pharmacy_cron_locks')
                    ->where('lock_name', 'pharmacy-telegram-workflow')
                    ->first();
                $leaseSeconds = now()->diffInSeconds(CarbonImmutable::parse($lock->locked_until));

                $this->assertGreaterThan(300, $leaseSeconds);
                $this->assertLessThanOrEqual(360, $leaseSeconds);
                $this->getJson('/api/cron/pharmacy-alerts', $headers)
                    ->assertStatus(202)
                    ->assertJson(['status' => 'already_running']);

                return 0;
            });

        $this->getJson('/api/cron/pharmacy-alerts', $headers)
            ->assertOk()
            ->assertJson(['status' => 'ok']);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_recovers_stale_locks_and_releases_only_its_own_token(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('monthly_report', 'monthly_report:2026-11');
        $this->markReportAsSent('yearly_report', 'yearly_report:2025');
        DB::table('pharmacy_cron_locks')->insert([
            'lock_name' => 'pharmacy-telegram-workflow',
            'lock_token' => 'expired-owner-token',
            'locked_until' => now()->subSecond(),
            'created_at' => now()->subMinutes(7),
            'updated_at' => now()->subMinutes(7),
        ]);

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturnUsing(function (): int {
                DB::table('pharmacy_cron_locks')
                    ->where('lock_name', 'pharmacy-telegram-workflow')
                    ->update([
                        'lock_token' => 'replacement-owner-token',
                        'locked_until' => now()->addMinute(),
                    ]);

                return 0;
            });

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertOk();

        $this->assertDatabaseHas('pharmacy_cron_locks', [
            'lock_name' => 'pharmacy-telegram-workflow',
            'lock_token' => 'replacement-owner-token',
        ]);
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_releases_lock_after_command_exception(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('monthly_report', 'monthly_report:2026-11');
        $this->markReportAsSent('yearly_report', 'yearly_report:2025');

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andThrow(new RuntimeException('test exception'));

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertStatus(500);

        $this->assertDatabaseHas('pharmacy_cron_locks', [
            'lock_name' => 'pharmacy-telegram-workflow',
            'lock_token' => null,
            'locked_until' => null,
        ]);
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_catches_up_missed_monthly_periods(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-04-02 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('monthly_report', 'monthly_report:2026-01');
        $this->markReportAsSent('yearly_report', 'yearly_report:2025');
        Http::fake();

        Artisan::shouldReceive('call')
            ->twice()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report', ['--date' => '2026-03-01'])
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('monthly_report', 'monthly_report:2026-02');

                return 0;
            });
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report', ['--date' => '2026-04-01'])
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('monthly_report', 'monthly_report:2026-03');

                return 0;
            });

        $headers = ['Authorization' => 'Bearer test-cron-secret'];
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertOk();
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertOk();

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-02',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-03',
            'status' => 'sent',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_catches_up_missed_yearly_periods(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2028-03-02 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('monthly_report', 'monthly_report:2028-02');
        $this->markReportAsSent('yearly_report', 'yearly_report:2024');
        Http::fake();

        Artisan::shouldReceive('call')
            ->twice()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:yearly-report', ['--date' => '2026-01-01'])
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('yearly_report', 'yearly_report:2025');

                return 0;
            });
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:yearly-report', ['--date' => '2027-01-01'])
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('yearly_report', 'yearly_report:2026');

                return 0;
            });

        $headers = ['Authorization' => 'Bearer test-cron-secret'];
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertOk();
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertOk();

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2025',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2026',
            'status' => 'sent',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_skips_already_sent_periods(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 08:00:00', 'Asia/Phnom_Penh'));
        config([
            'services.cron.secret' => 'test-cron-secret',
            'services.cron.execution_budget_seconds' => 1,
        ]);
        $this->markReportAsSent('monthly_report', 'monthly_report:2026-12');
        $this->markReportAsSent('yearly_report', 'yearly_report:2026');
        Http::fake();

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseMissing('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-12',
            'status' => 'pending',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_does_not_start_yearly_report_without_remaining_budget(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 08:00:00', 'Asia/Phnom_Penh'));
        config([
            'services.cron.secret' => 'test-cron-secret',
            'services.cron.execution_budget_seconds' => 4,
            'services.cron.monthly_report_start_seconds' => 1,
            'services.cron.yearly_report_start_seconds' => 3,
        ]);
        Http::fake();

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report', ['--date' => '2027-01-01'])
            ->andReturnUsing(function (): int {
                $this->markReportAsSent('monthly_report', 'monthly_report:2026-12');
                usleep(1_300_000);

                return 0;
            });

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertOk()
            ->assertJsonPath('status', 'deferred')
            ->assertJsonPath('reports.0', 'yearly_report:2026');

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2026',
            'status' => 'pending',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_defers_due_reports_when_remaining_budget_is_insufficient(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 08:00:00', 'Asia/Phnom_Penh'));
        config([
            'services.cron.secret' => 'test-cron-secret',
            'services.cron.execution_budget_seconds' => 1,
        ]);
        Http::fake();

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertOk()
            ->assertJsonPath('status', 'deferred')
            ->assertJsonPath('reports.0', 'monthly_report:2026-12')
            ->assertJsonPath('reports.1', 'yearly_report:2026');

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-12',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2026',
            'status' => 'pending',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_cron_endpoint_retries_a_failed_report_without_duplicate_success(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-03-01 08:00:00', 'Asia/Phnom_Penh'));
        config(['services.cron.secret' => 'test-cron-secret']);
        $this->markReportAsSent('yearly_report', 'yearly_report:2025');
        Http::fake();

        Artisan::shouldReceive('call')
            ->twice()
            ->with('pharmacy:check-expiry')
            ->andReturn(0);
        $monthlyAttempt = 0;
        Artisan::shouldReceive('call')
            ->twice()
            ->with('pharmacy:monthly-report', ['--date' => '2026-03-01'])
            ->andReturnUsing(function () use (&$monthlyAttempt): int {
                $monthlyAttempt++;
                TelegramNotificationLog::query()
                    ->where('idempotency_key', 'monthly_report:2026-02')
                    ->update(['status' => $monthlyAttempt === 1 ? 'failed' : 'sent']);

                return $monthlyAttempt === 1 ? 1 : 0;
            });

        $headers = ['Authorization' => 'Bearer test-cron-secret'];
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertStatus(500);
        $this->assertDatabaseHas('pharmacy_cron_locks', [
            'lock_name' => 'pharmacy-telegram-workflow',
            'lock_token' => null,
        ]);
        $this->getJson('/api/cron/pharmacy-alerts', $headers)->assertOk();

        $this->assertSame(2, $monthlyAttempt);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-02',
            'status' => 'sent',
        ]);
        Http::assertNothingSent();
        CarbonImmutable::setTestNow();
    }

    public function test_vercel_has_one_telegram_cron_trigger_and_no_duplicate_laravel_schedule(): void
    {
        $configuration = json_decode(file_get_contents(base_path('vercel.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([
            [
                // Vercel removes the leading "/api" from /api/* requests.
                'path' => '/cron/pharmacy-alerts',
                'schedule' => '0 1 * * *',
            ],
        ], $configuration['crons']);
        $this->assertSame(300, $configuration['functions']['api/index.php']['maxDuration']);

        $webRoutes = file_get_contents(base_path('routes/web.php'));
        $this->assertStringContainsString("Route::get('/cron/pharmacy-alerts'", $webRoutes);
        $this->assertStringNotContainsString('/api/cron/pharmacy-monthly-report', $webRoutes);
        $this->assertStringNotContainsString('/api/cron/pharmacy-yearly-report', $webRoutes);

        $laravelSchedule = file_get_contents(base_path('routes/console.php'));
        $this->assertStringNotContainsString("Schedule::command('pharmacy:", $laravelSchedule);
    }

    public function test_daily_expiry_command_runs_expiry_and_low_stock_checks(): void
    {
        $fixture = $this->createMedicineFixture();
        $fixture['batch']->update([
            'expiration_date' => CarbonImmutable::today('Asia/Phnom_Penh')->addDays(30)->toDateString(),
        ]);

        $notifications = Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendExpiryAlert')
            ->once()
            ->withArgs(fn (MedicineBatch $batch, int $days): bool => $batch->id === $fixture['batch']->id && $days === 30)
            ->andReturn(true);
        $notifications->shouldReceive('sendLowStockAlerts')
            ->once()
            ->andReturn(0);
        app()->instance(TelegramNotificationService::class, $notifications);
        Http::fake();

        $this->artisan('pharmacy:check-expiry')->assertExitCode(0);

        Http::assertNothingSent();
    }

    public function test_daily_expiry_command_returns_failure_when_an_expiry_delivery_fails(): void
    {
        $fixture = $this->createMedicineFixture();
        $fixture['batch']->update([
            'expiration_date' => CarbonImmutable::today('Asia/Phnom_Penh')->addDays(30)->toDateString(),
        ]);

        $notifications = Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendExpiryAlert')
            ->once()
            ->withArgs(fn (MedicineBatch $batch, int $days): bool => $batch->id === $fixture['batch']->id && $days === 30)
            ->andReturn(false);
        $notifications->shouldReceive('sendLowStockAlerts')->once()->andReturn(0);
        app()->instance(TelegramNotificationService::class, $notifications);

        $this->artisan('pharmacy:check-expiry')->assertExitCode(1);
    }

    public function test_cron_endpoint_returns_failure_when_expiry_delivery_fails(): void
    {
        config(['services.cron.secret' => 'test-cron-secret']);
        Http::fake();

        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:check-expiry')
            ->andReturn(1);

        $this->getJson('/api/cron/pharmacy-alerts', [
            'Authorization' => 'Bearer test-cron-secret',
        ])->assertStatus(500)
            ->assertJson(['message' => 'Scheduled job failed']);

        Http::assertNothingSent();
    }

    public function test_monthly_and_yearly_reports_are_sent_once_with_period_metadata(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $this->artisan('pharmacy:monthly-report', ['--date' => '2026-03-01'])
            ->assertExitCode(0);
        $this->artisan('pharmacy:yearly-report', ['--date' => '2026-01-01'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('telegram_notification_logs', [
            'notification_type' => 'monthly_report',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('telegram_notification_logs', [
            'notification_type' => 'yearly_report',
            'status' => 'sent',
        ]);
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Monthly report generated')
            && str_contains($request['text'], 'Generated by / អ្នកបង្កើត')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request['text'], 'Yearly report generated')
            && str_contains($request['text'], '2025')
        );
    }

    public function test_monthly_report_returns_failure_when_telegram_delivery_fails(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => false], 400)]);

        $this->artisan('pharmacy:monthly-report', ['--date' => '2026-03-01'])
            ->assertExitCode(1);

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'monthly_report:2026-02',
            'status' => 'failed',
        ]);
    }

    public function test_yearly_report_returns_failure_when_telegram_delivery_fails(): void
    {
        $this->configureTelegram();
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => false], 400)]);

        $this->artisan('pharmacy:yearly-report', ['--date' => '2026-01-01'])
            ->assertExitCode(1);

        $this->assertDatabaseHas('telegram_notification_logs', [
            'idempotency_key' => 'yearly_report:2025',
            'status' => 'failed',
        ]);
    }

    private function markReportAsSent(string $notificationType, string $idempotencyKey): void
    {
        TelegramNotificationLog::query()->updateOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'notification_type' => $notificationType,
                'status' => 'sent',
                'sent_at' => now(),
            ]
        );
    }

    private function configureTelegram(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '100123',
        ]);
    }

    private function createMedicineFixture(array $medicineOverrides = []): array
    {
        $user = User::factory()->create([
            'username' => 'staff-' . uniqid(),
            'is_active' => true,
        ]);
        $category = MedicineCategory::create([
            'code' => 'CAT-' . strtoupper(substr(uniqid(), -8)),
            'name' => 'Test category',
            'status' => 'active',
        ]);
        $supplier = Supplier::create([
            'code' => 'SUP-' . strtoupper(substr(uniqid(), -8)),
            'name' => 'Test supplier ' . uniqid(),
            'status' => 'active',
        ]);
        $warehouse = Warehouse::firstOrCreate(
            ['code' => 'WH-TEST'],
            ['name' => 'Test warehouse', 'type' => 'main', 'is_active' => true]
        );
        $medicine = Medicine::create(array_merge([
            'code' => 'MED-' . strtoupper(substr(uniqid(), -8)),
            'name' => 'Test medicine',
            'category_id' => $category->id,
            'unit' => 'box',
            'min_stock_level' => 2,
            'status' => 'active',
        ], $medicineOverrides));
        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'BATCH-' . strtoupper(substr(uniqid(), -8)),
            'expiration_date' => now()->addMonths(6)->toDateString(),
            'received_quantity' => 10,
            'remaining_quantity' => 10,
            'status' => 'active',
        ]);

        return compact('user', 'category', 'supplier', 'warehouse', 'medicine', 'batch');
    }
}
