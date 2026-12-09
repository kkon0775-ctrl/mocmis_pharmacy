<?php

namespace App\Http\Controllers;

use Illuminate\Console\Command;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class MonthlyPharmacyReportCronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.vercel.cron_secret');

        if (!is_string($secret) || strlen($secret) < 16) {
            Log::error('Monthly pharmacy report cron secret is missing or shorter than 16 characters.');

            return response()->json(['message' => 'Cron authentication is not configured.'], 503);
        }

        if (!hash_equals('Bearer ' . $secret, (string) $request->header('Authorization', ''))) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $exitCode = Artisan::call('pharmacy:monthly-report');
        if ($exitCode !== Command::SUCCESS) {
            Log::error('Scheduled monthly pharmacy report failed.', ['exit_code' => $exitCode]);

            return response()->json(['message' => 'Monthly report delivery failed.'], 500);
        }

        return response()->json(['message' => 'Monthly report sent.']);
    }
}
