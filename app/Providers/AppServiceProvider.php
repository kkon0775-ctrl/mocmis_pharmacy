<?php

namespace App\Providers;

use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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

        View::composer('layouts.sidebar', function ($view): void {
            $user = Auth::user();

            $empty = [
                'sidebarDepartments' => collect(),
                'sidebarDepartmentId' => null,
                'sidebarAllDepartments' => false,
                'sidebarModuleDepartmentId' => null,
                'sidebarReportDepartment' => null,
                'sidebarModules' => [],
            ];

            if (!$user) {
                $view->with($empty);

                return;
            }

            Department::ensureReady();

            if (!Schema::hasTable('departments')) {
                $view->with($empty);

                return;
            }

            $departments = Department::active()->orderBy('id')->get();

            // A department whose name is the same as a module label is the same
            // menu entry. Drop that duplicate row and keep the module only.
            $sidebarDepartments = $departments
                ->reject(fn (Department $department): bool => Department::duplicatesModuleName($department->name))
                ->values();

            $allDepartments = $user->hasFullDepartmentAccess();
            $assignedId = $user->hasApprovedDepartment() ? (int) $user->department_id : null;

            // Child modules belong to one department only: the approved one, or the
            // first department for an admin with full access. This keeps one menu
            // group and never renders a second global module list.
            $moduleDepartment = $assignedId
                ? $departments->firstWhere('id', $assignedId)
                : ($allDepartments ? $departments->first() : null);

            $view->with([
                'sidebarDepartments' => $sidebarDepartments,
                'sidebarDepartmentId' => $assignedId,
                'sidebarAllDepartments' => $allDepartments,
                'sidebarModuleDepartmentId' => $moduleDepartment?->id,
                'sidebarReportDepartment' => $moduleDepartment,
                'sidebarModules' => Department::modulesFor($user, $moduleDepartment),
            ]);
        });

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

