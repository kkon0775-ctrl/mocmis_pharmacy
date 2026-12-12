<?php

namespace App\Http\Controllers;

use App\Models\TelegramNotificationLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PharmacyCronController extends Controller
{
    private const BUSINESS_TIMEZONE = 'Asia/Phnom_Penh';

    private const LOCK_NAME = 'pharmacy-telegram-workflow';

    private const LOCK_LEASE_SECONDS = 360;

    private const EXECUTION_BUDGET_SECONDS = 240;

    private const MONTHLY_REPORT_START_SECONDS = 60;

    private const YEARLY_REPORT_START_SECONDS = 120;

    public function __invoke(Request $request)
    {
        $secret = config('services.cron.secret');
        if (! is_string($secret) || trim($secret) === '') {
            return response()->json(['message' => 'Unavailable'], 503);
        }

        $providedSecret = $request->bearerToken();
        if (! is_string($providedSecret) || ! hash_equals($secret, $providedSecret)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $lockToken = (string) Str::uuid();
        $now = now();
        $deadline = microtime(true) + $this->executionBudgetSeconds();

        try {
            DB::table('pharmacy_cron_locks')->insertOrIgnore([
                'lock_name' => self::LOCK_NAME,
                'lock_token' => null,
                'locked_until' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $locked = DB::table('pharmacy_cron_locks')
                ->where('lock_name', self::LOCK_NAME)
                ->where(function ($query) use ($now): void {
                    $query->whereNull('locked_until')
                        ->orWhere('locked_until', '<=', $now);
                })
                ->update([
                    'lock_token' => $lockToken,
                    'locked_until' => $now->copy()->addSeconds(self::LOCK_LEASE_SECONDS),
                    'updated_at' => $now,
                ]);
        } catch (Throwable $exception) {
            Log::error('Scheduled pharmacy lock could not be acquired.', [
                'lock_name' => self::LOCK_NAME,
                'exception' => $exception::class,
            ]);

            return response()->json(['message' => 'Scheduled job unavailable'], 503);
        }

        if ($locked !== 1) {
            return response()->json(['status' => 'already_running'], 202);
        }

        try {
            $localNow = CarbonImmutable::now(self::BUSINESS_TIMEZONE);
            $monthlyPeriod = $this->nextUnsentMonthlyPeriod($localNow);
            $yearlyPeriod = $this->nextUnsentYearlyPeriod($localNow);

            if (Artisan::call('pharmacy:check-expiry') !== 0) {
                Log::error('Scheduled pharmacy command failed.', ['command' => 'pharmacy:check-expiry']);

                return response()->json(['message' => 'Scheduled job failed'], 500);
            }

            $deferredReports = [];
            if ($monthlyPeriod !== null) {
                if (! $this->hasExecutionBudget($deadline, $this->minimumReportStartSeconds('monthly'))) {
                    $deferredReports[] = 'monthly_report:'.$monthlyPeriod;
                } elseif (! $this->runReport(
                    'pharmacy:monthly-report',
                    $monthlyPeriod,
                    $this->monthlyReportAnchor($monthlyPeriod)
                )) {
                    return response()->json(['message' => 'Scheduled report failed'], 500);
                }
            }

            if ($yearlyPeriod !== null) {
                if (! $this->hasExecutionBudget($deadline, $this->minimumReportStartSeconds('yearly'))) {
                    $deferredReports[] = 'yearly_report:'.$yearlyPeriod;
                } elseif (! $this->runReport(
                    'pharmacy:yearly-report',
                    $yearlyPeriod,
                    ((int) $yearlyPeriod + 1).'-01-01'
                )) {
                    return response()->json(['message' => 'Scheduled report failed'], 500);
                }
            }

            if ($deferredReports !== []) {
                Log::notice('Scheduled pharmacy reports deferred because of the execution budget.', [
                    'periods' => $deferredReports,
                ]);

                return response()->json([
                    'status' => 'deferred',
                    'reports' => $deferredReports,
                ]);
            }

            return response()->json(['status' => 'ok']);
        } catch (Throwable $exception) {
            Log::error('Scheduled pharmacy job failed.', ['exception' => $exception::class]);

            return response()->json(['message' => 'Scheduled job failed'], 500);
        } finally {
            try {
                DB::table('pharmacy_cron_locks')
                    ->where('lock_name', self::LOCK_NAME)
                    ->where('lock_token', $lockToken)
                    ->update([
                        'lock_token' => null,
                        'locked_until' => null,
                        'updated_at' => now(),
                    ]);
            } catch (Throwable $exception) {
                Log::error('Scheduled pharmacy lock could not be released.', [
                    'lock_name' => self::LOCK_NAME,
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    private function executionBudgetSeconds(): int
    {
        $configuredBudget = (int) config(
            'services.cron.execution_budget_seconds',
            self::EXECUTION_BUDGET_SECONDS
        );

        return max(1, min(self::EXECUTION_BUDGET_SECONDS, $configuredBudget));
    }

    private function hasExecutionBudget(float $deadline, int $minimumSeconds): bool
    {
        return microtime(true) + $minimumSeconds <= $deadline;
    }

    private function minimumReportStartSeconds(string $report): int
    {
        $default = $report === 'monthly'
            ? self::MONTHLY_REPORT_START_SECONDS
            : self::YEARLY_REPORT_START_SECONDS;

        return max(1, min(
            self::EXECUTION_BUDGET_SECONDS,
            (int) config('services.cron.'.$report.'_report_start_seconds', $default)
        ));
    }

    private function nextUnsentMonthlyPeriod(CarbonImmutable $localNow): ?string
    {
        return $this->nextUnsentReportPeriod(
            'monthly_report',
            'monthly_report:',
            $localNow->subMonthNoOverflow()->format('Y-m'),
            'monthly'
        );
    }

    private function nextUnsentYearlyPeriod(CarbonImmutable $localNow): ?string
    {
        return $this->nextUnsentReportPeriod(
            'yearly_report',
            'yearly_report:',
            (string) ($localNow->year - 1),
            'yearly'
        );
    }

    private function nextUnsentReportPeriod(
        string $notificationType,
        string $keyPrefix,
        string $latestDuePeriod,
        string $periodType
    ): ?string {
        $records = TelegramNotificationLog::query()
            ->where('notification_type', $notificationType)
            ->where('idempotency_key', 'like', $keyPrefix.'%')
            ->get(['idempotency_key', 'status']);

        $knownPeriods = [];
        $sentPeriods = [];
        $pattern = $periodType === 'monthly'
            ? '/^\d{4}-\d{2}$/D'
            : '/^\d{4}$/D';

        foreach ($records as $record) {
            $period = substr($record->idempotency_key, strlen($keyPrefix));
            if (! preg_match($pattern, $period)) {
                continue;
            }

            $knownPeriods[] = $period;
            if ($record->status === 'sent') {
                $sentPeriods[$period] = true;
            }
        }

        $period = $knownPeriods === [] ? $latestDuePeriod : min($knownPeriods);
        if ($period > $latestDuePeriod) {
            return null;
        }

        while ($period <= $latestDuePeriod) {
            if (! isset($sentPeriods[$period])) {
                $timestamp = now();
                TelegramNotificationLog::query()->firstOrCreate(
                    ['idempotency_key' => $keyPrefix.$period],
                    [
                        'notification_type' => $notificationType,
                        'status' => 'pending',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]
                );

                return $period;
            }

            $period = $periodType === 'monthly'
                ? CarbonImmutable::createFromFormat('!Y-m', $period, self::BUSINESS_TIMEZONE)
                    ->addMonthNoOverflow()
                    ->format('Y-m')
                : (string) ((int) $period + 1);
        }

        return null;
    }

    private function monthlyReportAnchor(string $period): string
    {
        return CarbonImmutable::parse($period.'-01', self::BUSINESS_TIMEZONE)
            ->addMonthNoOverflow()
            ->toDateString();
    }

    private function runReport(string $command, string $period, string $anchorDate): bool
    {
        if (Artisan::call($command, ['--date' => $anchorDate]) === 0) {
            return true;
        }

        Log::error('Scheduled pharmacy report failed.', [
            'command' => $command,
            'period' => $period,
        ]);

        return false;
    }
}
