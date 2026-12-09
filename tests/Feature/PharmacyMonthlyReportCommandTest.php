<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\StockIssuing;
use App\Models\StockIssuingItem;
use App\Models\StockMovement;
use App\Models\StockReceiving;
use App\Models\StockReceivingItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\TelegramNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PharmacyMonthlyReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_the_previous_month_summary_when_there_were_no_transactions(): void
    {
        $notifications = Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendReportOnce')
            ->once()
            ->withArgs(function (string $period, array $messages): bool {
                $report = implode("\n", $messages);

                return $period === '2026-11'
                    && str_contains($report, 'ខែវិច្ឆិកា ឆ្នាំ 2026')
                    && str_contains($report, 'បរិមាណទទួលចូល៖ 0')
                    && str_contains($report, 'បរិមាណបញ្ចេញ៖ 0')
                    && str_contains($report, 'ស្តុកសរុបតាមឯកតា៖ 0')
                    && collect($messages)->every(fn (string $message): bool => mb_strlen($message) <= 4096);
            })
            ->andReturnTrue();
        $this->app->instance(TelegramNotificationService::class, $notifications);

        $this->artisan('pharmacy:monthly-report', ['--date' => '2026-12-01'])
            ->assertSuccessful();
    }

    public function test_closing_stock_uses_period_end_movement_snapshots(): void
    {
        $category = MedicineCategory::create(['code' => 'CAT-TEST', 'name' => 'Test']);
        $medicineWithHistory = Medicine::create([
            'code' => 'MED-TEST',
            'name' => 'Test medicine',
            'category_id' => $category->id,
            'unit' => 'tablets',
            'status' => 'active',
        ]);
        $medicineWithoutEarlierMovement = Medicine::create([
            'code' => 'MED-TEST-2',
            'name' => 'Second test medicine',
            'category_id' => $category->id,
            'unit' => 'tablets',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['username' => 'reporter']);
        StockMovement::create([
            'medicine_id' => $medicineWithHistory->id,
            'type' => 'RECEIVING',
            'quantity' => 14,
            'previous_stock' => 0,
            'current_stock' => 14,
            'user_id' => $user->id,
            'movement_date' => '2026-11-30',
        ]);
        StockMovement::create([
            'medicine_id' => $medicineWithHistory->id,
            'type' => 'ISSUING',
            'quantity' => -2,
            'previous_stock' => 14,
            'current_stock' => 12,
            'user_id' => $user->id,
            'movement_date' => '2026-12-01',
        ]);
        StockMovement::create([
            'medicine_id' => $medicineWithoutEarlierMovement->id,
            'type' => 'ISSUING',
            'quantity' => -2,
            'previous_stock' => 9,
            'current_stock' => 7,
            'user_id' => $user->id,
            'movement_date' => '2026-12-02',
        ]);

        $notifications = Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendReportOnce')
            ->once()
            ->withArgs(fn (string $period, array $messages): bool =>
                $period === '2026-11'
                && str_contains(implode("\n", $messages), '23 tablets')
            )
            ->andReturnTrue();
        $this->app->instance(TelegramNotificationService::class, $notifications);

        $this->artisan('pharmacy:monthly-report', ['--date' => '2026-12-01'])
            ->assertSuccessful();
    }

    public function test_report_summarizes_approved_transactions_stock_alerts_and_expiry_buckets(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-09 08:00:00', 'Asia/Phnom_Penh'));

        try {
            $category = MedicineCategory::create(['code' => 'CAT-REPORT', 'name' => 'Report']);
            $supplier = Supplier::create(['code' => 'SUP-REPORT', 'name' => 'Report Supplier']);
            $user = User::factory()->create(['username' => 'monthly-report-user']);
            $warehouseId = Warehouse::defaultMainId();

            $receivedMedicine = $this->createMedicine($category, 'MED-REPORT-1', 'Received medicine', 5);
            $lowStockMedicine = $this->createMedicine($category, 'MED-REPORT-2', 'Low stock medicine', 5);
            $outOfStockMedicine = $this->createMedicine($category, 'MED-REPORT-3', 'Out of stock medicine', 5);
            $expiredMedicine = $this->createMedicine($category, 'MED-REPORT-4', 'Expired medicine', 5);
            $expiringMedicine30 = $this->createMedicine($category, 'MED-REPORT-5', 'Expiry in 30 days', 5);
            $expiringMedicine60 = $this->createMedicine($category, 'MED-REPORT-6', 'Expiry in 60 days', 5);
            $expiringMedicine90 = $this->createMedicine($category, 'MED-REPORT-7', 'Expiry in 90 days', 5);

            $receivedBatch = $this->createBatch($receivedMedicine, $warehouseId, 'BATCH-RECEIVED', '2027-12-09', 20);
            $this->createBatch($lowStockMedicine, $warehouseId, 'BATCH-LOW', '2027-12-09', 2);
            $this->createBatch($expiredMedicine, $warehouseId, 'BATCH-EXPIRED', '2026-12-08', 1, 'expired');
            $this->createBatch(
                $expiringMedicine30,
                $warehouseId,
                'BATCH-30',
                Carbon::today('Asia/Phnom_Penh')->addDays(30)->toDateString(),
                6
            );
            $this->createBatch(
                $expiringMedicine60,
                $warehouseId,
                'BATCH-60',
                Carbon::today('Asia/Phnom_Penh')->addDays(60)->toDateString(),
                6
            );
            $this->createBatch(
                $expiringMedicine90,
                $warehouseId,
                'BATCH-90',
                Carbon::today('Asia/Phnom_Penh')->addDays(90)->toDateString(),
                8
            );

            $receiving = StockReceiving::create([
                'receiving_number' => 'REC-REPORT-1',
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouseId,
                'receiving_date' => '2026-11-10',
                'total_amount' => 20,
                'received_by' => $user->id,
                'status' => 'completed',
                'verification_status' => 'verified',
            ]);
            StockReceivingItem::create([
                'stock_receiving_id' => $receiving->id,
                'medicine_id' => $receivedMedicine->id,
                'batch_id' => $receivedBatch->id,
                'batch_number' => $receivedBatch->batch_number,
                'expiration_date' => $receivedBatch->expiration_date->toDateString(),
                'quantity' => 10,
                'unit_price' => 2,
                'total_price' => 20,
            ]);
            StockReceiving::create([
                'receiving_number' => 'REC-REPORT-CANCELLED',
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouseId,
                'receiving_date' => '2026-11-11',
                'total_amount' => 200,
                'received_by' => $user->id,
                'status' => 'cancelled',
                'verification_status' => 'verified',
            ]);
            StockReceiving::create([
                'receiving_number' => 'REC-REPORT-PENDING',
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouseId,
                'receiving_date' => '2026-11-12',
                'total_amount' => 200,
                'received_by' => $user->id,
                'status' => 'completed',
                'verification_status' => 'pending',
            ]);
            foreach ([
                ['REC-REPORT-START', '2026-11-01'],
                ['REC-REPORT-END', '2026-11-30'],
                ['REC-REPORT-BEFORE', '2026-10-31'],
                ['REC-REPORT-AFTER', '2026-12-01'],
            ] as [$number, $date]) {
                StockReceiving::create([
                    'receiving_number' => $number,
                    'supplier_id' => $supplier->id,
                    'warehouse_id' => $warehouseId,
                    'receiving_date' => $date,
                    'total_amount' => 0,
                    'received_by' => $user->id,
                    'status' => 'completed',
                    'verification_status' => 'verified',
                ]);
            }

            $issuing = StockIssuing::create([
                'issuing_number' => 'ISS-REPORT-1',
                'warehouse_id' => $warehouseId,
                'issuing_date' => '2026-11-20',
                'receiving_department' => 'Emergency',
                'issued_by' => $user->id,
                'status' => 'completed',
                'approval_status' => 'approved',
            ]);
            StockIssuingItem::create([
                'stock_issuing_id' => $issuing->id,
                'medicine_id' => $receivedMedicine->id,
                'batch_id' => $receivedBatch->id,
                'quantity' => 3,
                'unit_price' => 2,
            ]);
            StockIssuing::create([
                'issuing_number' => 'ISS-REPORT-CANCELLED',
                'warehouse_id' => $warehouseId,
                'issuing_date' => '2026-11-21',
                'receiving_department' => 'Emergency',
                'issued_by' => $user->id,
                'status' => 'cancelled',
                'approval_status' => 'approved',
            ]);
            StockIssuing::create([
                'issuing_number' => 'ISS-REPORT-PENDING',
                'warehouse_id' => $warehouseId,
                'issuing_date' => '2026-11-22',
                'receiving_department' => 'Emergency',
                'issued_by' => $user->id,
                'status' => 'completed',
                'approval_status' => 'pending',
            ]);
            foreach ([
                ['ISS-REPORT-START', '2026-11-01'],
                ['ISS-REPORT-END', '2026-11-30'],
                ['ISS-REPORT-BEFORE', '2026-10-31'],
                ['ISS-REPORT-AFTER', '2026-12-01'],
            ] as [$number, $date]) {
                StockIssuing::create([
                    'issuing_number' => $number,
                    'warehouse_id' => $warehouseId,
                    'issuing_date' => $date,
                    'receiving_department' => 'Emergency',
                    'issued_by' => $user->id,
                    'status' => 'completed',
                    'approval_status' => 'approved',
                ]);
            }

            StockMovement::create([
                'medicine_id' => $receivedMedicine->id,
                'batch_id' => $receivedBatch->id,
                'type' => 'RECEIVING',
                'reference_type' => 'StockReceiving',
                'reference_id' => $receiving->id,
                'quantity' => 10,
                'previous_stock' => 10,
                'current_stock' => 20,
                'user_id' => $user->id,
                'movement_date' => '2026-11-10',
            ]);
            StockMovement::create([
                'medicine_id' => $receivedMedicine->id,
                'batch_id' => $receivedBatch->id,
                'type' => 'ISSUING',
                'reference_type' => 'StockIssuing',
                'reference_id' => $issuing->id,
                'quantity' => -3,
                'previous_stock' => 20,
                'current_stock' => 17,
                'user_id' => $user->id,
                'movement_date' => '2026-11-20',
            ]);

            $notifications = Mockery::mock(TelegramNotificationService::class);
            $notifications->shouldReceive('sendReportOnce')
                ->once()
                ->withArgs(function (string $period, array $messages): bool {
                    $report = implode("\n", $messages);

                    return $period === '2026-11'
                        && str_contains($report, 'ខែវិច្ឆិកា ឆ្នាំ 2026')
                        && str_contains($report, 'ប័ណ្ណទទួលចូលដែលបានផ្ទៀងផ្ទាត់៖ 3')
                        && str_contains($report, 'ប័ណ្ណបញ្ចេញដែលបានអនុម័ត៖ 3')
                        && str_contains($report, 'ចលនាស្តុកសរុប៖ 2 កំណត់ត្រា')
                        && str_contains($report, '10 tablets')
                        && str_contains($report, '3 tablets')
                        && str_contains($report, 'Report Supplier')
                        && str_contains($report, 'Emergency')
                        && str_contains($report, 'Received medicine៖ 17 tablets')
                        && str_contains($report, 'ស្តុកទាប៖ 1 មុខ')
                        && str_contains($report, 'អស់ស្តុក៖ 2 មុខ')
                        && str_contains($report, 'ផុតកំណត់ហើយ៖ 1 Batch')
                        && str_contains($report, 'ផុតកំណត់ក្នុង 1–30 ថ្ងៃ៖ 1 Batch')
                        && str_contains($report, 'ផុតកំណត់ក្នុង 31–60 ថ្ងៃ៖ 1 Batch')
                        && str_contains($report, 'ផុតកំណត់ក្នុង 61–90 ថ្ងៃ៖ 1 Batch')
                        && collect($messages)->every(fn (string $message): bool => mb_strlen($message) <= 4096);
                })
                ->andReturnTrue();
            $this->app->instance(TelegramNotificationService::class, $notifications);

            $this->artisan('pharmacy:monthly-report', ['--date' => '2026-12-01'])
                ->assertSuccessful();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_long_reports_are_split_into_safe_telegram_message_lengths(): void
    {
        $category = MedicineCategory::create(['code' => 'CAT-LONG-REPORT', 'name' => 'Long report']);
        for ($index = 1; $index <= 40; $index++) {
            $this->createMedicine(
                $category,
                'MED-LONG-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'Long medicine name ' . str_repeat('X', 80) . " {$index}",
                5
            );
        }

        $notifications = Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendReportOnce')
            ->once()
            ->withArgs(function (string $period, array $messages): bool {
                return $period === '2026-11'
                    && count($messages) > 1
                    && collect($messages)->every(fn (string $message): bool =>
                        mb_strlen($message) <= 4096
                        && str_contains($message, 'ផ្នែក ')
                        && substr_count($message, '<b>') === substr_count($message, '</b>')
                    );
            })
            ->andReturnTrue();
        $this->app->instance(TelegramNotificationService::class, $notifications);

        $this->artisan('pharmacy:monthly-report', ['--date' => '2026-12-01'])
            ->assertSuccessful();
    }

    private function createMedicine(MedicineCategory $category, string $code, string $name, int $minStock): Medicine
    {
        return Medicine::create([
            'code' => $code,
            'name' => $name,
            'category_id' => $category->id,
            'unit' => 'tablets',
            'min_stock_level' => $minStock,
            'status' => 'active',
        ]);
    }

    private function createBatch(
        Medicine $medicine,
        ?int $warehouseId,
        string $batchNumber,
        string $expirationDate,
        int $remainingQuantity,
        string $status = 'active'
    ): MedicineBatch {
        return MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'warehouse_id' => $warehouseId,
            'batch_number' => $batchNumber,
            'expiration_date' => $expirationDate,
            'received_quantity' => $remainingQuantity,
            'remaining_quantity' => $remainingQuantity,
            'status' => $status,
        ]);
    }
}
