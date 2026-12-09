<?php

namespace App\Services;

use App\Models\StockIssuing;
use App\Models\StockReceiving;
use App\Models\StockMovement;
use App\Models\TelegramNotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    private const PENDING_LEASE_MINUTES = 10;

    public function __construct(private TelegramBotService $telegram) {}

    public function sendStockIn(StockReceiving $receiving): void
    {
        $receiving->loadMissing(['receiver', 'verifier', 'items.medicine', 'items.batch']);

        foreach ($receiving->items as $item) {
            $medicine = $item->medicine;
            $batch = $item->batch;
            if (!$medicine) {
                continue;
            }

            $movement = StockMovement::where('reference_type', 'StockReceiving')
                ->where('reference_id', $receiving->id)
                ->where('medicine_id', $medicine->id)
                ->where('batch_id', $batch?->id)
                ->latest('id')
                ->first();

            $previousStock = $movement?->previous_stock;
            $currentStock = $movement?->current_stock ?? $medicine->fresh()?->total_stock;
            $actor = $receiving->verifier ?? $receiving->receiver;
            $timestamp = $receiving->verified_at ?? now();

            $message = "📥 <b>STOCK IN — OMCMIS PHARMACY</b>\n\n"
                . "💊 Medicine: " . TelegramBotService::escape($medicine->name) . "\n"
                . "📦 Quantity Received: " . TelegramBotService::escape($item->quantity) . ' ' . TelegramBotService::escape($medicine->unit) . "\n"
                . ($previousStock !== null ? "📉 Previous Stock: " . TelegramBotService::escape($previousStock) . ' ' . TelegramBotService::escape($medicine->unit) . "\n" : '')
                . "📊 Current Stock: " . TelegramBotService::escape($currentStock) . ' ' . TelegramBotService::escape($medicine->unit) . "\n"
                . ($batch ? "🏷 Batch: " . TelegramBotService::escape($batch->batch_number) . "\n" : '')
                . ($batch?->expiration_date ? "📅 Expiry: " . TelegramBotService::escape($batch->expiration_date->toDateString()) . "\n" : '')
                . ($actor ? "👤 Received By: " . TelegramBotService::escape($actor->name) . "\n" : '')
                . "🕒 Date: " . TelegramBotService::escape(Carbon::parse($timestamp)->timezone('Asia/Phnom_Penh')->format('Y-m-d H:i'));

            $this->sendOnce(
                'stock_in',
                $message,
                $medicine->id,
                $batch?->id,
                'StockReceiving',
                $receiving->id,
                "stock_in:{$receiving->id}:{$medicine->id}:{$batch?->id}:{$item->id}"
            );
        }
    }

    public function sendStockOut(StockIssuing $issuing): void
    {
        $issuing->loadMissing(['issuer', 'approver', 'items.medicine', 'items.batch']);

        foreach ($issuing->items as $item) {
            $medicine = $item->medicine;
            $batch = $item->batch;
            if (!$medicine) {
                continue;
            }

            $movement = StockMovement::where('reference_type', 'StockIssuing')
                ->where('reference_id', $issuing->id)
                ->where('medicine_id', $medicine->id)
                ->where('batch_id', $batch?->id)
                ->latest('id')
                ->first();

            $previousStock = $movement?->previous_stock;
            $remainingStock = $movement?->current_stock ?? $medicine->fresh()?->total_stock;
            $actor = $issuing->approver ?? $issuing->issuer;
            $timestamp = $issuing->approved_at ?? now();

            $message = "📤 <b>STOCK OUT — OMCMIS PHARMACY</b>\n\n"
                . "💊 Medicine: " . TelegramBotService::escape($medicine->name) . "\n"
                . "📦 Quantity Issued: " . TelegramBotService::escape($item->quantity) . ' ' . TelegramBotService::escape($medicine->unit) . "\n"
                . ($previousStock !== null ? "📉 Previous Stock: " . TelegramBotService::escape($previousStock) . ' ' . TelegramBotService::escape($medicine->unit) . "\n" : '')
                . "📊 Remaining Stock: " . TelegramBotService::escape($remainingStock) . ' ' . TelegramBotService::escape($medicine->unit) . "\n"
                . ($batch ? "🏷 Batch: " . TelegramBotService::escape($batch->batch_number) . "\n" : '')
                . ($actor ? "👤 Issued By: " . TelegramBotService::escape($actor->name) . "\n" : '')
                . "🕒 Date: " . TelegramBotService::escape(Carbon::parse($timestamp)->timezone('Asia/Phnom_Penh')->format('Y-m-d H:i'));

            $this->sendOnce(
                'stock_out',
                $message,
                $medicine->id,
                $batch?->id,
                'StockIssuing',
                $issuing->id,
                "stock_out:{$issuing->id}:{$medicine->id}:{$batch?->id}:{$item->id}"
            );
        }
    }

    public function sendStockOutSafely(StockIssuing $issuing): void
    {
        try {
            $freshIssuing = $issuing->fresh();
            if (!$freshIssuing) {
                Log::warning('Telegram stock-out notification skipped; issuing record was not found.', [
                    'issuing_id' => $issuing->getKey(),
                ]);

                return;
            }

            $this->sendStockOut($freshIssuing);
        } catch (\Throwable $exception) {
            Log::error('Telegram stock-out notification failed after the issuing transaction committed.', [
                'issuing_id' => $issuing->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }

    public function sendExpiryAlert($batch, int $daysRemaining): bool
    {
        $batch->loadMissing('medicine');
        $medicine = $batch->medicine;
        if (!$medicine || (int) $batch->remaining_quantity <= 0) {
            return false;
        }

        if ($daysRemaining <= 0) {
            $title = 'MEDICINE EXPIRED';
            $remainingText = 'Expired';
            $idempotencyKey = "expiry_expired:{$batch->id}";
            $notificationType = 'medicine_expired';
            $expiryInterval = null;
        } else {
            $title = 'MEDICINE EXPIRY WARNING';
            $remainingText = $daysRemaining === 1 ? '1 Day' : "{$daysRemaining} Days";
            $idempotencyKey = "expiry_warning:{$batch->id}:{$daysRemaining}";
            $notificationType = 'medicine_expiry_warning';
            $expiryInterval = $daysRemaining;
        }

        $message = "⚠️ <b>{$title}</b>\n\n"
            . '💊 Medicine: ' . TelegramBotService::escape($medicine->name) . "\n"
            . '🏷 Batch: ' . TelegramBotService::escape($batch->batch_number) . "\n"
            . '📅 Expiry Date: ' . TelegramBotService::escape($batch->expiration_date->toDateString()) . "\n"
            . '⏳ Remaining: ' . TelegramBotService::escape($remainingText) . "\n"
            . '📦 Quantity: ' . TelegramBotService::escape($batch->remaining_quantity) . ' ' . TelegramBotService::escape($medicine->unit);

        return $this->sendOnce(
            $notificationType,
            $message,
            $medicine->id,
            $batch->id,
            null,
            null,
            $idempotencyKey,
            $expiryInterval
        );
    }

    public function sendOnce(
        string $notificationType,
        string $message,
        ?int $medicineId,
        ?int $batchId,
        ?string $relatedTransactionType,
        ?int $relatedTransactionId,
        string $idempotencyKey,
        ?int $expiryInterval = null,
    ): bool {
        $claim = $this->claimNotification(
            $notificationType,
            $medicineId,
            $batchId,
            $relatedTransactionType,
            $relatedTransactionId,
            $expiryInterval,
            $idempotencyKey
        );

        if ($claim['status'] === 'sent') {
            return true;
        }
        if ($claim['status'] !== 'claimed') {
            Log::notice('Telegram notification delivery is already in progress.', [
                'notification_type' => $notificationType,
            ]);

            return false;
        }

        $result = $this->telegram->sendMessageWithResult($message);
        $this->finishNotification(
            $claim['id'],
            $result['success'],
            $result['status'],
            $result['error']
        );

        return $result['success'];
    }

    public function sendReportOnce(string $reportMonth, array $messages): bool
    {
        if ($messages === []) {
            throw new \InvalidArgumentException('A monthly report must contain at least one message.');
        }

        $reportKey = "monthly_report:{$reportMonth}";
        $claim = $this->claimNotification(
            'monthly_report',
            null,
            null,
            null,
            null,
            null,
            $reportKey
        );

        if ($claim['status'] === 'sent') {
            return true;
        }
        if ($claim['status'] !== 'claimed') {
            Log::notice('Monthly pharmacy report delivery is already in progress.', [
                'report_month' => $reportMonth,
            ]);

            return false;
        }

        foreach ($messages as $index => $message) {
            $partKey = $reportKey . ':part:' . ($index + 1);
            if (!$this->sendOnce('monthly_report', $message, null, null, null, null, $partKey)) {
                $this->finishNotification(
                    $claim['id'],
                    false,
                    null,
                    'One or more Telegram report messages failed; safe retry may be attempted.'
                );

                return false;
            }
        }

        $this->finishNotification($claim['id'], true);

        return true;
    }

    private function claimNotification(
        string $notificationType,
        ?int $medicineId,
        ?int $batchId,
        ?string $relatedTransactionType,
        ?int $relatedTransactionId,
        ?int $expiryInterval,
        string $idempotencyKey
    ): array {
        $now = now();

        return DB::transaction(function () use (
            $notificationType,
            $medicineId,
            $batchId,
            $relatedTransactionType,
            $relatedTransactionId,
            $expiryInterval,
            $idempotencyKey,
            $now
        ): array {
            $inserted = DB::table('telegram_notification_logs')->insertOrIgnore([
                'notification_type' => $notificationType,
                'medicine_id' => $medicineId,
                'batch_id' => $batchId,
                'related_transaction_type' => $relatedTransactionType,
                'related_transaction_id' => $relatedTransactionId,
                'expiry_interval' => $expiryInterval,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $log = TelegramNotificationLog::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->firstOrFail();

            if ($log->status === 'sent') {
                return ['status' => 'sent', 'id' => $log->id];
            }

            $leaseIsActive = $log->status === 'pending'
                && $log->updated_at?->greaterThan($now->copy()->subMinutes(self::PENDING_LEASE_MINUTES));
            if ($inserted === 0 && $leaseIsActive) {
                return ['status' => 'busy', 'id' => $log->id];
            }

            $log->update([
                'status' => 'pending',
                'telegram_response_status' => null,
                'error_message' => null,
            ]);

            return ['status' => 'claimed', 'id' => $log->id];
        });
    }

    private function finishNotification(
        int $logId,
        bool $sent,
        ?int $httpStatus = null,
        ?string $errorMessage = null
    ): void
    {
        TelegramNotificationLog::query()->whereKey($logId)->update([
            'status' => $sent ? 'sent' : 'failed',
            'telegram_response_status' => $httpStatus !== null ? (string) $httpStatus : ($sent ? '200' : 'failed'),
            'sent_at' => $sent ? now() : null,
            'error_message' => $sent ? null : ($errorMessage ?? 'Telegram delivery failed; safe retry may be attempted.'),
            'updated_at' => now(),
        ]);
    }
}
