<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MonthlyPharmacyReportCronTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('x', 32))]);
    }

    public function test_cron_endpoint_fails_when_the_secret_is_not_configured(): void
    {
        config(['services.vercel.cron_secret' => null]);

        $this->get('/api/cron/monthly-pharmacy-report')
            ->assertServiceUnavailable();
    }

    public function test_cron_endpoint_fails_when_the_secret_is_too_short(): void
    {
        config(['services.vercel.cron_secret' => 'short-secret']);

        $this->get('/api/cron/monthly-pharmacy-report')
            ->assertServiceUnavailable();
    }

    public function test_cron_endpoint_rejects_an_invalid_secret(): void
    {
        config(['services.vercel.cron_secret' => 'expected-secret-1234']);

        Artisan::shouldReceive('call')->never();

        $this->withHeader('Authorization', 'Bearer wrong-secret-1234')
            ->get('/api/cron/monthly-pharmacy-report')
            ->assertUnauthorized();
    }

    public function test_cron_endpoint_runs_the_report_with_a_valid_secret(): void
    {
        config(['services.vercel.cron_secret' => 'expected-secret-1234']);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report')
            ->andReturn(0);

        $this->withHeader('Authorization', 'Bearer expected-secret-1234')
            ->get('/api/cron/monthly-pharmacy-report')
            ->assertOk()
            ->assertJson(['message' => 'Monthly report sent.']);
    }

    public function test_cron_endpoint_does_not_report_success_when_delivery_fails(): void
    {
        config(['services.vercel.cron_secret' => 'expected-secret-1234']);
        Artisan::shouldReceive('call')
            ->once()
            ->with('pharmacy:monthly-report')
            ->andReturn(1);

        $this->withHeader('Authorization', 'Bearer expected-secret-1234')
            ->get('/api/cron/monthly-pharmacy-report')
            ->assertInternalServerError()
            ->assertJson(['message' => 'Monthly report delivery failed.']);
    }
}
