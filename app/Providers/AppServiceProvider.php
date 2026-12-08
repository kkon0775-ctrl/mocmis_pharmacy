<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::component('layouts.app', 'app-layout');

        Password::defaults(function () {
            $rule = Password::min(10)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols();

            return config('omcmis.password_compromised_check', false)
                ? $rule->uncompromised()
                : $rule;
        });

        self::configureHttpsScheme();
    }

    /**
     * Enforce HTTPS URL generation only when explicitly enabled via configuration
     * (never on localhost/127.0.0.1 development hosts).
     */
    public static function configureHttpsScheme(): void
    {
        $forceHttps = (bool) config('omcmis.force_https', false)
            || isset($_ENV['VERCEL'])
            || isset($_SERVER['VERCEL']);

        $host = app()->runningInConsole() && !app()->runningUnitTests()
            ? parse_url((string) config('app.url'), PHP_URL_HOST)
            : request()->getHost();

        if ($forceHttps && !in_array($host, ['127.0.0.1', 'localhost'], true)) {
            URL::forceScheme('https');
        } else {
            URL::forceScheme(null);
        }
    }
}

