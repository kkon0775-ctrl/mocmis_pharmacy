<?php

namespace Tests\Unit;

use App\Http\Controllers\StockReceivingController;
use App\Models\StockReceiving;
use App\Services\TelegramNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class StockReceivingNotificationSafetyTest extends TestCase
{
    public function test_after_commit_notification_exceptions_are_logged_without_escaping(): void
    {
        $receiving = \Mockery::mock(StockReceiving::class)->makePartial();
        $receiving->setAttribute('id', 123);
        $receiving->shouldReceive('fresh')->once()->andReturn($receiving);

        $notifications = \Mockery::mock(TelegramNotificationService::class);
        $notifications->shouldReceive('sendStockIn')
            ->once()
            ->with($receiving)
            ->andThrow(new RuntimeException('Telegram unavailable'));
        $this->app->instance(TelegramNotificationService::class, $notifications);

        DB::shouldReceive('afterCommit')
            ->once()
            ->andReturnUsing(function (callable $callback): void {
                $callback();
            });
        Log::shouldReceive('error')
            ->once()
            ->with('Telegram stock-in notification failed after the receiving transaction committed.', [
                'receiving_id' => 123,
                'exception' => RuntimeException::class,
            ]);

        $method = new ReflectionMethod(StockReceivingController::class, 'sendStockInNotificationAfterCommit');
        $method->setAccessible(true);
        $method->invoke(app(StockReceivingController::class), $receiving);
    }
}
