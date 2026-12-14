<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineRequest;
use App\Models\Role;
use App\Models\StockAdjustment;
use App\Models\StockIssuing;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\StockIssuingItem;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\TelegramNotificationLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TelegramNotificationService
{
    private const CLAIM_LEASE_SECONDS = 300;

    public function __construct(private TelegramBotService $telegram) {}

    public function sendStockIn(StockReceiving $receiving): void
    {
        $receiving->loadMissing([
            'receiver',
            'verifier',
            'supplier',
            'warehouse',
            'items.medicine',
            'items.batch',
        ]);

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

            $timestamp = $receiving->verified_at ?? $receiving->updated_at ?? now();
            $message = $this->formatAlert('Stock received / បានទទួលឱសថចូល', [
                ['🧾', 'Receiving voucher / លេខប័ណ្ណទទួល', $receiving->receiving_number],
                ['💰', 'Total amount / ទឹកប្រាក់សរុប', $receiving->total_amount],
                ['💊', 'Medicine / ឱសថ', $medicine->name],
                ['📦', 'Quantity / បរិមាណ', $item->quantity . ' ' . $medicine->unit],
                ['📉', 'Previous stock / ស្តុកមុន', $movement?->previous_stock ?? 'N/A'],
                ['📈', 'Current stock / ស្តុកបច្ចុប្បន្ន', $movement?->current_stock ?? $medicine->fresh()?->total_stock ?? 'N/A'],
                ['🏷', 'Batch / លេខឡូត៍', $batch?->batch_number ?? 'N/A'],
                ['📅', 'Expiry / ផុតកំណត់', $batch?->expiration_date?->toDateString() ?? 'N/A'],
                ['🚚', 'Supplier / អ្នកផ្គត់ផ្គង់', $receiving->supplier?->name ?? 'N/A'],
                ['🏥', 'Branch / ឃ្លាំង', $receiving->warehouse?->name ?? 'N/A'],
                ['👤', 'Receiving user / អ្នកទទួលឱសថ', $receiving->receiver?->name ?? 'N/A'],
                ['✅', 'Verified by / អ្នកផ្ទៀងផ្ទាត់', $receiving->verifier?->name ?? 'N/A'],
                ['🕒', 'Date / កាលបរិច្ឆេទ', Carbon::parse($timestamp)->timezone('Asia/Phnom_Penh')->format('Y-m-d H:i')],
            ]);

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
        $issuing->loadMissing([
            'issuer',
            'approver',
            'warehouse',
            'items.medicine',
            'items.batch',
        ]);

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

            $timestamp = $issuing->approved_at ?? $issuing->updated_at ?? now();
            $message = $this->formatAlert('Stock issued / បានបញ្ចេញឱសថ', [
                ['🧾', 'Issuing voucher / លេខប័ណ្ណបញ្ចេញ', $issuing->issuing_number],
                ['💊', 'Medicine / ឱសថ', $medicine->name],
                ['📦', 'Quantity / បរិមាណ', $item->quantity . ' ' . $medicine->unit],
                ['💵', 'Unit cost / តម្លៃឯកតា', $item->unit_price],
                ['📉', 'Previous stock / ស្តុកមុន', $movement?->previous_stock ?? 'N/A'],
                ['📈', 'Remaining stock / ស្តុកនៅសល់', $movement?->current_stock ?? $medicine->fresh()?->total_stock ?? 'N/A'],
                ['🏷', 'Batch / លេខឡូត៍', $batch?->batch_number ?? 'N/A'],
                ['🏥', 'Branch / ឃ្លាំង', $issuing->warehouse?->name ?? 'N/A'],
                ['🎯', 'Destination / ផ្នែកទទួល', $issuing->receiving_department],
                ['👤', 'Issuing user / អ្នកបញ្ចេញ', $issuing->issuer?->name ?? 'N/A'],
                ['✅', 'Approved by / អ្នកអនុម័ត', $issuing->approver?->name ?? 'N/A'],
                ['🕒', 'Date / កាលបរិច្ឆេទ', Carbon::parse($timestamp)->timezone('Asia/Phnom_Penh')->format('Y-m-d H:i')],
            ]);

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

    public function sendStockInSafely(StockReceiving $receiving): void
    {
        $this->safely('stock_in', $receiving->getKey(), fn () => $this->sendStockIn($receiving->fresh() ?? $receiving));
        $this->safely('low_stock', $receiving->getKey(), function () use ($receiving): void {
            $this->sendLowStockForMedicineIdsSafely(
                StockReceivingItem::where('stock_receiving_id', $receiving->getKey())->pluck('medicine_id')->all()
            );
        });
    }

    public function sendStockOutSafely(StockIssuing $issuing): void
    {
        $this->safely('stock_out', $issuing->getKey(), fn () => $this->sendStockOut($issuing->fresh() ?? $issuing));
        $this->safely('low_stock', $issuing->getKey(), function () use ($issuing): void {
            $this->sendLowStockForMedicineIdsSafely(
                StockIssuingItem::where('stock_issuing_id', $issuing->getKey())->pluck('medicine_id')->all()
            );
        });
    }

    public function sendStockCancellationSafely(StockReceiving|StockIssuing $transaction): void
    {
        $this->safely('stock_cancellation', $transaction->getKey(), function () use ($transaction): void {
            $isReceiving = $transaction instanceof StockReceiving;
            $transactionType = $isReceiving ? 'StockReceiving' : 'StockIssuing';
            $numberField = $isReceiving ? 'receiving_number' : 'issuing_number';
            $event = $isReceiving
                ? 'Stock receiving cancelled / បានបោះបង់ការទទួលឱសថ'
                : 'Stock issuing cancelled / បានបោះបង់ការបញ្ចេញឱសថ';
            $transaction = ($transaction->fresh() ?? $transaction)->load([
                'warehouse',
                'items.medicine',
            ]);
            $items = $transaction->items
                ->map(fn ($item) => ($item->medicine?->name ?? 'Unknown medicine')
                    . ': ' . $item->quantity . ' ' . ($item->medicine?->unit ?? ''))
                ->implode("\n");

            $this->sendOnce(
                'stock_cancellation',
                $this->formatAlert($event, [
                    ['🧾', 'Transaction / លេខប្រតិបត្តិការ', $transaction->{$numberField}],
                    ['💊', 'Medicine and quantity / ឱសថ និងបរិមាណ', $items ?: 'No committed stock items / គ្មានមុខថ្នាំបានប្តូរស្តុក'],
                    ['🏥', 'Warehouse / ឃ្លាំង', $transaction->warehouse?->name ?? 'N/A'],
                    ['📌', 'Status / ស្ថានភាព', 'Cancelled / បានបោះបង់'],
                ], 'warning'),
                null,
                null,
                $transactionType,
                $transaction->id,
                strtolower($transactionType) . ':cancel:' . $transaction->id
            );

            $this->sendLowStockForMedicineIdsSafely(
                $transaction->items()->pluck('medicine_id')->unique()->all()
            );
        });
    }

    public function sendMedicineRequestSafely(MedicineRequest $medicineRequest): void
    {
        $this->safely('medicine_request', $medicineRequest->getKey(), function () use ($medicineRequest): void {
            $request = ($medicineRequest->fresh() ?? $medicineRequest)->load([
                'requester',
                'approver',
                'warehouse',
                'items.medicine',
            ]);
            $items = $request->items
                ->map(fn ($item) => ($item->medicine?->name ?? 'Unknown medicine')
                    . ': ' . $item->requested_quantity
                    . ($item->approved_quantity !== null ? ' / approved ' . $item->approved_quantity : ''))
                ->implode("\n");

            $status = match ($request->status) {
                'submitted' => 'Submitted / បានបញ្ជូន',
                'approved' => 'Approved / បានអនុម័ត',
                'rejected' => 'Rejected / បានបដិសេធ',
                'fulfilled' => 'Fulfilled / បានបំពេញ',
                default => $request->status,
            };
            $event = match ($request->status) {
                'submitted' => 'Medicine request submitted / បានបញ្ជូនសំណើឱសថ',
                'approved' => 'Medicine request approved / បានអនុម័តសំណើឱសថ',
                'rejected' => 'Medicine request rejected / បានបដិសេធសំណើឱសថ',
                'fulfilled' => 'Medicine request fulfilled / បានបំពេញសំណើឱសថ',
                default => 'Medicine request updated / បានធ្វើបច្ចុប្បន្នភាពសំណើឱសថ',
            };

            $message = $this->formatAlert($event, [
                ['🧾', 'Request ID / លេខសំណើ', $request->request_number],
                ['💊', 'Medicine and quantity / ឱសថ និងបរិមាណ', $items ?: 'N/A'],
                ['👤', 'Requester / អ្នកស្នើ', $request->requester?->name ?? 'N/A'],
                ['✅', 'Approver / អ្នកអនុម័ត', $request->approver?->name ?? 'N/A'],
                ['📌', 'Status / ស្ថានភាព', $status],
                ['🏥', 'Branch / ឃ្លាំង', $request->warehouse?->name ?? $request->department_name ?? 'N/A'],
            ], $request->status === 'rejected' ? 'warning' : 'success');

            $this->sendOnce(
                'medicine_request',
                $message,
                null,
                null,
                'MedicineRequest',
                $request->id,
                "medicine_request:{$request->id}:{$request->status}"
            );
        });
    }

    public function sendStockAdjustmentSafely(StockAdjustment $adjustment): void
    {
        $this->safely('stock_adjustment', $adjustment->getKey(), function () use ($adjustment): void {
            $adjustment = ($adjustment->fresh() ?? $adjustment)->load([
                'adjuster',
                'authorizer',
                'items.medicine',
                'items.batch.warehouse',
            ]);
            $items = $adjustment->items
                ->map(fn ($item) => ($item->medicine?->name ?? 'Unknown medicine')
                    . ' [' . ($item->batch?->batch_number ?? 'N/A') . ']'
                    . ': ' . $item->system_quantity . ' → ' . $item->physical_quantity
                    . ' (' . ($item->difference_quantity > 0 ? '+' : '') . $item->difference_quantity . ')'
                    . ' ' . ($item->medicine?->unit ?? '')
                    . ' (' . ($item->batch?->warehouse?->name ?? 'N/A') . ')')
                ->implode("\n");

            $this->sendOnce(
                'stock_adjustment',
                $this->formatAlert('Stock adjustment completed / បានកែតម្រូវស្តុក', [
                    ['🧾', 'Adjustment ID / លេខប័ណ្ណ', $adjustment->adjustment_number],
                    ['💊', 'Medicine and stock / ឱសថ និងស្តុកមុន → ចុងក្រោយ', $items ?: 'N/A'],
                    ['📝', 'Reason / មូលហេតុ', $adjustment->reason_label ?? $adjustment->reason],
                    ['👤', 'Adjusted by / អ្នកកែតម្រូវ', $adjustment->adjuster?->name ?? 'N/A'],
                    ['✅', 'Authorized by / អ្នកអនុម័ត', $adjustment->authorizer?->name ?? 'N/A'],
                    ['📌', 'Status / ស្ថានភាព', 'Approved / បានអនុម័ត'],
                ]),
                null,
                null,
                'StockAdjustment',
                $adjustment->id,
                "stock_adjustment:{$adjustment->id}"
            );
        });

        $this->safely('low_stock', $adjustment->getKey(), function () use ($adjustment): void {
            $this->sendLowStockForMedicineIdsSafely(
                $adjustment->items()->pluck('medicine_id')->unique()->all()
            );
        });
    }

    public function sendStockTransferSafely(
        StockTransfer $transfer,
        string $event = 'completed',
        ?string $eventKey = null
    ): void
    {
        $this->safely('stock_transfer', $transfer->getKey(), function () use ($transfer, $event, $eventKey): void {
            $transfer = ($transfer->fresh() ?? $transfer)->load([
                'sourceWarehouse',
                'destinationWarehouse',
                'requester',
                'approvals.approver',
                'items.medicine',
                'items.sourceBatch',
                'items.destinationBatch',
            ]);
            $isCompleted = $event === 'completed';
            $items = $transfer->items
                ->map(function ($item) use ($transfer, $isCompleted): string {
                    $medicine = $item->medicine;
                    $quantity = (int) ($isCompleted ? $item->transferred_quantity : $item->requested_quantity);
                    $batch = $item->sourceBatch;
                    $currentSource = (int) ($medicine?->batches()
                        ->where('warehouse_id', $transfer->source_warehouse_id)
                        ->sum('remaining_quantity') ?? 0);
                    $currentDestination = (int) ($medicine?->batches()
                        ->where('warehouse_id', $transfer->destination_warehouse_id)
                        ->sum('remaining_quantity') ?? 0);
                    $unit = $medicine?->unit ?? '';

                    return ($medicine?->name ?? 'Unknown medicine')
                        . ' [' . ($batch?->batch_number ?? 'N/A') . ']: ' . $quantity . ' ' . $unit
                        . ($isCompleted
                            ? ' | source ' . ($currentSource + $quantity) . ' → ' . $currentSource
                                . ' | destination ' . max(0, $currentDestination - $quantity) . ' → ' . $currentDestination
                            : '');
                })
                ->implode("\n");
            $approver = $transfer->approvals->where('decision', 'approved')->last()?->approver;
            [$eventLabel, $status] = match ($event) {
                'created' => ['Stock transfer created / បានបង្កើតសំណើផ្ទេរស្តុក', 'success'],
                'approved' => ['Stock transfer approved / បានអនុម័តការផ្ទេរស្តុក', 'success'],
                'rejected' => ['Stock transfer rejected / បានបដិសេធការផ្ទេរស្តុក', 'warning'],
                default => ['Stock transfer completed / បានផ្ទេរស្តុករួចរាល់', 'success'],
            };

            $this->sendOnce(
                'stock_transfer',
                $this->formatAlert($eventLabel, [
                    ['🧾', 'Transfer ID / លេខប័ណ្ណ', $transfer->transfer_number],
                    ['💊', 'Medicine and quantity / ឱសថ និងបរិមាណ', $items ?: 'N/A'],
                    ['🏥', 'Source branch / ឃ្លាំងប្រភព', $transfer->sourceWarehouse?->name ?? 'N/A'],
                    ['🏥', 'Destination branch / ឃ្លាំងគោលដៅ', $transfer->destinationWarehouse?->name ?? 'N/A'],
                    ['📝', 'Reason / មូលហេតុ', $transfer->reason_label ?? $transfer->notes ?? 'N/A'],
                    ['👤', 'Responsible / អ្នកទទួលខុសត្រូវ', $approver?->name ?? $transfer->requester?->name ?? 'N/A'],
                    ['📌', 'Status / ស្ថានភាព', $transfer->status],
                ], $status),
                null,
                null,
                'StockTransfer',
                $transfer->id,
                'stock_transfer:' . $transfer->id . ':' . ($eventKey ?? $event)
            );
        });

        if ($event === 'completed') {
            $this->safely('low_stock', $transfer->getKey(), function () use ($transfer): void {
                $this->sendLowStockForMedicineIdsSafely(
                    $transfer->items()->pluck('medicine_id')->unique()->all()
                );
            });
        }
    }

    public function sendSupplierEventSafely(
        Supplier $supplier,
        string $event,
        ?string $eventKey = null
    ): void {
        $this->safely('supplier_' . $event, $supplier->getKey(), function () use ($supplier, $event, $eventKey): void {
            $supplier = $supplier->exists ? ($supplier->fresh() ?? $supplier) : $supplier;
            [$eventLabel, $status] = match ($event) {
                'created' => ['Supplier created / បានបង្កើតអ្នកផ្គត់ផ្គង់', 'success'],
                'updated' => ['Supplier information updated / បានកែប្រែព័ត៌មានអ្នកផ្គត់ផ្គង់', 'success'],
                'deactivated' => ['Supplier deactivated / បានផ្អាកអ្នកផ្គត់ផ្គង់', 'warning'],
                'deleted' => ['Supplier deleted / បានលុបអ្នកផ្គត់ផ្គង់', 'warning'],
                default => ['Supplier updated / បានធ្វើបច្ចុប្បន្នភាពអ្នកផ្គត់ផ្គង់', 'success'],
            };

            $this->sendOnce(
                'supplier_' . $event,
                $this->formatAlert($eventLabel, [
                    ['🚚', 'Supplier / អ្នកផ្គត់ផ្គង់', $supplier->name],
                    ['📌', 'Status / ស្ថានភាព', $event],
                ], $status),
                null,
                null,
                'Supplier',
                (int) $supplier->getKey(),
                'supplier:' . $supplier->getKey() . ':' . ($eventKey ?? $event)
            );
        });
    }

    public function sendUserCreatedSafely(User $user, ?User $actor = null, array $roleNames = []): void
    {
        $this->sendUserEventSafely(
            $user,
            'user_created',
            'User account created / បានបង្កើតគណនីអ្នកប្រើ',
            [
                ['🔐', 'Roles / តួនាទី', $roleNames ? implode(', ', $roleNames) : 'None / គ្មាន'],
                ['📌', 'Status / ស្ថានភាព', $user->is_active ? 'Active / សកម្ម' : 'Pending approval / រង់ចាំអនុម័ត'],
            ],
            $actor?->name,
            "user_created:{$user->id}"
        );
    }

    public function sendUserStatusSafely(User $user, ?User $actor = null, ?string $eventKey = null): void
    {
        $isActive = (bool) $user->is_active;
        $this->sendUserEventSafely(
            $user,
            $isActive ? 'user_approved' : 'user_deactivated',
            $isActive ? 'User approved / បានអនុម័តអ្នកប្រើ' : 'User deactivated / បានផ្អាកគណនីអ្នកប្រើ',
            [['📌', 'Status / ស្ថានភាព', $isActive ? 'Active / សកម្ម' : 'Deactivated / អសកម្ម']],
            $actor?->name,
            "user_status:{$user->id}:" . ($isActive ? 'active' : 'inactive') . ':' . ($eventKey ?? $user->updated_at?->format('YmdHis.u')),
            $isActive ? 'success' : 'warning'
        );
    }

    public function sendUserRolesChangedSafely(User $user, array $roleNames, ?User $actor, string $eventKey): void
    {
        $this->sendUserEventSafely(
            $user,
            'user_roles_changed',
            'User roles changed / បានផ្លាស់ប្តូរតួនាទីអ្នកប្រើ',
            [['🔐', 'Roles / តួនាទី', $roleNames ? implode(', ', $roleNames) : 'None / គ្មាន']],
            $actor?->name,
            "user_roles:{$user->id}:{$eventKey}"
        );
    }

    public function sendUserInfoChangedSafely(
        User $user,
        array $changedFields,
        ?User $actor,
        string $eventKey
    ): void {
        $labels = [
            'name' => 'Name / ឈ្មោះ',
            'username' => 'Username / ឈ្មោះអ្នកប្រើ',
            'email' => 'Email / អ៊ីមែល',
            'phone_number' => 'Phone / ទូរស័ព្ទ',
            'password' => 'Password changed / បានផ្លាស់ប្តូរពាក្យសម្ងាត់',
        ];
        $fields = array_values(array_filter(array_map(
            fn (string $field): ?string => $labels[$field] ?? null,
            $changedFields
        )));

        $this->sendUserEventSafely(
            $user,
            'user_info_changed',
            'User information updated / បានធ្វើបច្ចុប្បន្នភាពព័ត៌មានអ្នកប្រើ',
            [['📝', 'Changed fields / វាលដែលបានផ្លាស់ប្តូរ', $fields ? implode(', ', $fields) : 'Profile']],
            $actor?->name,
            "user_info:{$user->id}:{$eventKey}"
        );
    }

    public function sendRolePermissionsChangedSafely(Role $role, array $permissionNames, ?User $actor, string $eventKey): void
    {
        $this->safely('role_permissions_changed', $role->getKey(), function () use ($role, $permissionNames, $actor, $eventKey): void {
            $this->sendOnce(
                'role_permissions_changed',
                $this->formatAlert('Role permissions changed / បានផ្លាស់ប្តូរសិទ្ធិតួនាទី', [
                    ['🔐', 'Role / តួនាទី', $role->display_name ?: $role->name],
                    ['📋', 'Permissions / សិទ្ធិ', $permissionNames ? implode(', ', $permissionNames) : 'None / គ្មាន'],
                    ['👤', 'Responsible / អ្នកទទួលខុសត្រូវ', $actor?->name ?? 'System'],
                ]),
                null,
                null,
                'Role',
                $role->id,
                "role_permissions:{$role->id}:{$eventKey}"
            );
        });
    }

    public function sendReportExportSafely(string $reportType, string $from, string $to, ?User $actor, string $fileName): void
    {
        $this->safely('report_export', $actor?->getKey(), function () use ($reportType, $from, $to, $actor, $fileName): void {
            $this->sendOnce(
                'report_export',
                $this->formatAlert('Pharmacy report exported / បាននាំចេញរបាយការណ៍ឱសថស្ថាន', [
                    ['📊', 'Report / របាយការណ៍', $reportType],
                    ['📅', 'Period / រយៈពេល', "{$from} to {$to}"],
                    ['👤', 'Generated by / អ្នកបង្កើត', $actor?->name ?? 'System'],
                    ['📄', 'File / ឯកសារ', $fileName],
                ]),
                null,
                null,
                'ReportExport',
                $actor?->getKey(),
                'report_export:' . hash('sha256', implode('|', [
                    (string) $actor?->getKey(),
                    $reportType,
                    $from,
                    $to,
                    $fileName,
                ]))
            );
        });
    }

    private function sendUserEventSafely(
        User $user,
        string $notificationType,
        string $event,
        array $fields,
        ?string $actorName,
        string $idempotencyKey,
        string $status = 'success'
    ): void {
        $this->safely($notificationType, $user->getKey(), function () use ($user, $notificationType, $event, $fields, $actorName, $idempotencyKey, $status): void {
            $user = $user->fresh() ?? $user;
            $this->sendOnce(
                $notificationType,
                $this->formatAlert($event, array_merge([
                    ['👤', 'Account / គណនី', $user->name],
                ], $fields, [
                    ['👤', 'Responsible / អ្នកទទួលខុសត្រូវ', $actorName ?? 'System'],
                ]), $status),
                null,
                null,
                'User',
                $user->id,
                $idempotencyKey
            );
        });
    }

    public function sendExpiryAlert($batch, int $daysRemaining): bool
    {
        $batch->loadMissing(['medicine', 'warehouse']);
        $medicine = $batch->medicine;
        if (!$medicine || (int) $batch->remaining_quantity <= 0) {
            return false;
        }

        if ($daysRemaining <= 0) {
            $event = 'Medicine expired / ឱសថផុតកំណត់';
            $remainingText = 'Expired / ផុតកំណត់';
            $idempotencyKey = "expiry_expired:{$batch->id}";
            $notificationType = 'medicine_expired';
            $expiryInterval = null;
        } else {
            $event = 'Medicine approaching expiry / ឱសថជិតផុតកំណត់';
            $remainingText = $daysRemaining . ' day(s) / ថ្ងៃ';
            $idempotencyKey = "expiry_warning:{$batch->id}:{$daysRemaining}";
            $notificationType = 'medicine_expiry_warning';
            $expiryInterval = $daysRemaining;
        }

        $message = $this->formatAlert($event, [
            ['💊', 'Medicine / ឱសថ', $medicine->name],
            ['🏷', 'Batch / លេខឡូត៍', $batch->batch_number],
            ['📅', 'Expiry date / កាលបរិច្ឆេទផុតកំណត់', $batch->expiration_date->toDateString()],
            ['⏳', 'Remaining / ពេលនៅសល់', $remainingText],
            ['📦', 'Quantity / បរិមាណ', $batch->remaining_quantity . ' ' . $medicine->unit],
            ['🏥', 'Branch / ឃ្លាំង', $batch->warehouse?->name ?? 'N/A'],
        ], 'warning');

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

    public function sendLowStockAlerts(): int
    {
        $sent = 0;
        Medicine::query()->where('status', 'active')->chunkById(100, function ($medicines) use (&$sent): void {
            foreach ($medicines as $medicine) {
                if ($this->sendLowStockAlert($medicine)) {
                    $sent++;
                }
            }
        });

        return $sent;
    }

    public function sendLowStockAlert(Medicine $medicine): bool
    {
        $medicine = $medicine->fresh() ?? $medicine;
        $threshold = $medicine->effectiveMinStockLevel();
        $currentStock = $medicine->available_stock;
        $idempotencyKey = "low_stock:{$medicine->id}:{$threshold}";

        if ($currentStock <= 0) {
            TelegramNotificationLog::where('medicine_id', $medicine->id)
                ->where('notification_type', 'low_stock')
                ->where('status', 'sent')
                ->update(['status' => 'resolved']);

            return $this->sendOutOfStockAlert($medicine);
        }

        if ($currentStock > $threshold) {
            TelegramNotificationLog::where('medicine_id', $medicine->id)
                ->where('notification_type', 'low_stock')
                ->where('status', 'sent')
                ->update(['status' => 'resolved']);
            TelegramNotificationLog::where('medicine_id', $medicine->id)
                ->where('notification_type', 'out_of_stock')
                ->where('status', 'sent')
                ->update(['status' => 'resolved']);

            return false;
        }

        TelegramNotificationLog::where('medicine_id', $medicine->id)
            ->where('notification_type', 'out_of_stock')
            ->where('status', 'sent')
            ->update(['status' => 'resolved']);

        return $this->sendOnce(
            'low_stock',
            $this->formatAlert('Low stock / ស្តុកឱសថទាប', [
                ['💊', 'Medicine / ឱសថ', $medicine->name],
                ['📦', 'Current stock / ស្តុកបច្ចុប្បន្ន', $currentStock . ' ' . $medicine->unit],
                ['⚠️', 'Configured threshold / កម្រិតកំណត់', $threshold . ' ' . $medicine->unit],
                ['🏥', 'Warehouse scope / ឃ្លាំង', $this->warehouseSummary($medicine)],
                ['📝', 'Recommended action / សកម្មភាពណែនាំ', 'Review replenishment and reorder stock'],
            ], 'warning'),
            $medicine->id,
            null,
            'Medicine',
            $medicine->id,
            $idempotencyKey
        );
    }

    public function sendOutOfStockAlert(Medicine $medicine): bool
    {
        $medicine = $medicine->fresh() ?? $medicine;
        if ($medicine->available_stock > 0) {
            TelegramNotificationLog::where('medicine_id', $medicine->id)
                ->where('notification_type', 'out_of_stock')
                ->where('status', 'sent')
                ->update(['status' => 'resolved']);

            return false;
        }

        return $this->sendOnce(
            'out_of_stock',
            $this->formatAlert('Medicine out of stock / ឱសថអស់ពីស្តុក', [
                ['💊', 'Medicine / ឱសថ', $medicine->name],
                ['📦', 'Current stock / ស្តុកបច្ចុប្បន្ន', '0 ' . $medicine->unit],
                ['⚠️', 'Minimum stock / កម្រិតអប្បបរមា', $medicine->effectiveMinStockLevel() . ' ' . $medicine->unit],
                ['🏥', 'Warehouse scope / ឃ្លាំង', $this->warehouseSummary($medicine)],
                ['📝', 'Recommended action / សកម្មភាពណែនាំ', 'Replenish stock before the next issue'],
            ], 'error'),
            $medicine->id,
            null,
            'Medicine',
            $medicine->id,
            "out_of_stock:{$medicine->id}"
        );
    }

    private function warehouseSummary(Medicine $medicine): string
    {
        $names = $medicine->batches()
            ->with('warehouse')
            ->where('remaining_quantity', '>', 0)
            ->get()
            ->map(fn ($batch) => $batch->warehouse?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $names ? implode(', ', $names) : 'All warehouses / គ្រប់ឃ្លាំង';
    }

    private function sendLowStockForMedicineIdsSafely(array $medicineIds): void
    {
        foreach (array_unique(array_map('intval', $medicineIds)) as $medicineId) {
            $this->safely('low_stock', $medicineId, function () use ($medicineId): void {
                $medicine = Medicine::find($medicineId);
                if ($medicine) {
                    $this->sendLowStockAlert($medicine);
                }
            });
        }
    }

    private function formatAlert(string $event, array $fields, string $status = 'success'): string
    {
        [$statusIcon, $statusLabel] = match ($status) {
            'warning' => ['⚠️', 'Warning / ព្រមាន'],
            'error' => ['❌', 'Error / កំហុស'],
            default => ['✅', 'Success / ជោគជ័យ'],
        };
        $lines = [
            '🔔 <b>OMCMIS PHARMACY ALERT / សារជូនដំណឹង OMCMIS</b>',
            '',
            '📌 <b>Event / ព្រឹត្តិការណ៍:</b> ' . TelegramBotService::escape($event),
            $statusIcon . ' <b>Status / ស្ថានភាព:</b> ' . $statusLabel,
        ];

        foreach ($fields as [$icon, $label, $value]) {
            $rawValue = is_scalar($value) ? (string) $value : 'N/A';
            if (mb_strlen($rawValue) > 500) {
                $rawValue = mb_substr($rawValue, 0, 500) . '...';
            }
            $line = $icon . ' <b>' . TelegramBotService::escape($label) . ':</b> '
                . TelegramBotService::escape($rawValue);
            if (mb_strlen(implode("\n", $lines)) + mb_strlen($line) > 3500) {
                $lines[] = 'ℹ️ Additional details omitted / ព័ត៌មានបន្ថែមត្រូវបានកាត់ចេញ';
                break;
            }
            $lines[] = $line;
        }

        $lines[] = '🕒 <b>Date / កាលបរិច្ឆេទ:</b> '
            . TelegramBotService::escape(now('Asia/Phnom_Penh')->format('Y-m-d H:i'));

        return implode("\n", $lines);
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
            $expiryInterval,
            $message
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

        try {
            $sent = $this->telegram->sendMessage($message);
        } catch (Throwable $exception) {
            Log::error('Telegram delivery raised an exception.', [
                'notification_type' => $notificationType,
                'exception' => $exception::class,
            ]);
            $sent = false;
        }

        $finishedAt = now();
        $failureCategory = $sent ? null : ($this->telegram->lastFailureCategory() ?? 'delivery_failed');
        $updated = TelegramNotificationLog::query()
            ->whereKey($claim['id'])
            ->where('claim_token', $claim['token'])
            ->update([
                'status' => $sent ? 'sent' : 'failed',
                'telegram_response_status' => $sent ? '200' : 'failed',
                'error_category' => $failureCategory,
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

    /**
     * Resend alerts that failed earlier or stayed in sending past the claim
     * lease, using the stored message text.
     *
     * @return array{attempted: int, sent: int, failed: int}
     */
    public function retryFailedAlerts(int $limit = 20, int $maxAttempts = 3, int $days = 7): array
    {
        $leaseCutoff = now()->subSeconds(self::CLAIM_LEASE_SECONDS);

        $rows = TelegramNotificationLog::query()
            ->whereNotNull('message')
            ->where('attempt_count', '<', max(1, $maxAttempts))
            ->where('updated_at', '>=', now()->subDays(max(1, $days)))
            ->where(function ($query) use ($leaseCutoff): void {
                $query->where('status', 'failed')
                    ->orWhere(function ($stuck) use ($leaseCutoff): void {
                        $stuck->where('status', 'sending')
                            ->whereNotNull('claimed_at')
                            ->where('claimed_at', '<=', $leaseCutoff);
                    });
            })
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        $result = ['attempted' => 0, 'sent' => 0, 'failed' => 0];

        foreach ($rows as $row) {
            $result['attempted']++;

            $sent = $this->sendOnce(
                (string) $row->notification_type,
                (string) $row->message,
                $row->medicine_id !== null ? (int) $row->medicine_id : null,
                $row->batch_id !== null ? (int) $row->batch_id : null,
                $row->related_transaction_type !== null ? (string) $row->related_transaction_type : null,
                $row->related_transaction_id !== null ? (int) $row->related_transaction_id : null,
                (string) $row->idempotency_key,
                $row->expiry_interval !== null ? (int) $row->expiry_interval : null
            );

            $sent ? $result['sent']++ : $result['failed']++;
        }

        return $result;
    }

    private function claimNotification(
        string $notificationType,
        ?int $medicineId,
        ?int $batchId,
        ?string $relatedTransactionType,
        ?int $relatedTransactionId,
        string $idempotencyKey,
        ?int $expiryInterval,
        string $message
    ): array {
        return DB::transaction(function () use (
            $notificationType,
            $medicineId,
            $batchId,
            $relatedTransactionType,
            $relatedTransactionId,
            $idempotencyKey,
            $expiryInterval,
            $message
        ): array {
            $now = now();
            DB::table('telegram_notification_logs')->insertOrIgnore([
                'notification_type' => $notificationType,
                'medicine_id' => $medicineId,
                'batch_id' => $batchId,
                'related_transaction_type' => $relatedTransactionType,
                'related_transaction_id' => $relatedTransactionId,
                'expiry_interval' => $expiryInterval,
                'idempotency_key' => $idempotencyKey,
                'message' => $message,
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
                $log->status === 'sending'
                && $claimStartedAt !== null
                && $claimStartedAt->greaterThan($now->copy()->subSeconds(self::CLAIM_LEASE_SECONDS))
            ) {
                return ['state' => 'pending'];
            }

            $claimToken = (string) Str::uuid();
            $log->forceFill([
                'status' => 'sending',
                'message' => $message,
                'claim_token' => $claimToken,
                'claimed_at' => $now,
                'attempt_count' => ((int) $log->attempt_count) + 1,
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

    private function safely(string $notificationType, ?int $transactionId, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            Log::error('Post-commit Telegram notification failed.', [
                'notification_type' => $notificationType,
                'transaction_id' => $transactionId,
                'exception' => $exception::class,
            ]);
        }
    }
}
