<?php

namespace App\Services;

use App\Models\StockIssuing;
use App\Models\StockReceiving;
use App\Models\StockMovement;
use App\Models\TelegramNotificationLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelegramNotificationService
{
    private const CLAIM_LEASE_SECONDS = 120;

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
            $idempotencyKey,
            $expiryInterval
        );

        if ($claim['state'] === 'sent') {
            return true;
        }

        if ($claim['state'] !== 'claimed') {
            Log::notice('Telegram notification send skipped because a recent claim is pending.', [
                'notification_type' => $notificationType,
            ]);

            return false;
        }

        $sent = $this->telegram->sendMessage($message);
        $finishedAt = now();

        $updated = TelegramNotificationLog::query()
            ->whereKey($claim['id'])
            ->where('claim_token', $claim['token'])
            ->update([
                'status' => $sent ? 'sent' : 'failed',
                'telegram_response_status' => $sent ? '200' : 'failed',
                'sent_at' => $sent ? $finishedAt : null,
                'error_message' => $sent ? null : 'Telegram delivery failed; network outcome may be unknown.',
                'claim_token' => null,
                'claimed_at' => null,
                'updated_at' => $finishedAt,
            ]);

        if ($updated !== 1) {
            Log::error('Telegram notification result could not be recorded because its claim changed.', [
                'notification_type' => $notificationType,
            ]);

            return false;
        }

        return $sent;
    }

    private function claimNotification(
        string $notificationType,
        ?int $medicineId,
        ?int $batchId,
        ?string $relatedTransactionType,
        ?int $relatedTransactionId,
        string $idempotencyKey,
        ?int $expiryInterval,
    ): array {
        return DB::transaction(function () use (
            $notificationType,
            $medicineId,
            $batchId,
            $relatedTransactionType,
            $relatedTransactionId,
            $idempotencyKey,
            $expiryInterval
        ): array {
            $now = now();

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
                return ['state' => 'sent'];
            }

            $claimStartedAt = $log->claimed_at ?? $log->updated_at;
            if (
                !$inserted
                && $log->status === 'pending'
                && $claimStartedAt !== null
                && $claimStartedAt->greaterThan($now->copy()->subSeconds(self::CLAIM_LEASE_SECONDS))
            ) {
                return ['state' => 'pending'];
            }

            $claimToken = (string) Str::uuid();
            $log->forceFill([
                'status' => 'pending',
                'claim_token' => $claimToken,
                'claimed_at' => $now,
                'telegram_response_status' => null,
                'sent_at' => null,
                'error_message' => null,
            ])->save();

            return [
                'state' => 'claimed',
                'id' => $log->id,
                'token' => $claimToken,
            ];
        });
    }
}
