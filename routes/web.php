<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExpirationController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MedicineBatchController;
use App\Http\Controllers\MedicineCategoryController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineRequestController;
use App\Http\Controllers\PharmacyCronController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockIssuingController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockReceivingController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - OMCMIS (Hospital Pharmacy Warehouse Management System)
| ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន របស់មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ
|--------------------------------------------------------------------------
*/

// Language Switcher Route
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('lang.switch');
Route::get('/api/cron/pharmacy-alerts', PharmacyCronController::class)->name('cron.pharmacy-alerts');
// Vercel treats /api/* as function paths and removes the leading "/api" from the
// request, so the scheduled job arrives here as /cron/pharmacy-alerts.
Route::get('/cron/pharmacy-alerts', PharmacyCronController::class)->name('cron.pharmacy-alerts.vercel');

// Landing Page
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'active_user'])->group(function () {
    // 1. Dashboard (ផ្ទាំងព័ត៌មាន)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 1.1 Department Lock (ផ្នែកទទួលបន្ទុក)
    Route::middleware('department.access')->group(function () {
        Route::get('/departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/departments/{department}/reports', [DepartmentController::class, 'reports'])->name('departments.reports');
            Route::get('/departments/{department}/reports/export', [DepartmentController::class, 'export'])->name('departments.reports.export');
        });
    });

    // 2. គ្រប់គ្រងឱសថ (Medicine Management)
    Route::middleware('permission:medicines.create')->group(function () {
        Route::get('/medicines/create', [MedicineController::class, 'create'])->name('medicines.create');
        Route::post('/medicines', [MedicineController::class, 'store'])->name('medicines.store');
    });
    Route::middleware('permission:medicines.edit')->group(function () {
        Route::get('/medicines/{medicine}/edit', [MedicineController::class, 'edit'])->name('medicines.edit');
        Route::match(['put', 'patch'], '/medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
    });
    Route::middleware('permission:medicines.create|medicines.edit')->group(function () {
        Route::get('/medicine-companies/search', [MedicineController::class, 'searchCompanies'])->name('medicine-companies.search');
        Route::get('/medicines/generate-barcode', [MedicineController::class, 'generateBarcode'])->name('medicines.generate-barcode');
    });
    Route::middleware('permission:medicines.delete')->group(function () {
        Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');
    });
    Route::middleware('permission:medicines.view')->group(function () {
        Route::get('/medicines', [MedicineController::class, 'index'])->name('medicines.index');
        Route::get('/medicines/{medicine}', [MedicineController::class, 'show'])->name('medicines.show');
    });
    Route::post('/medicine-companies', [MedicineController::class, 'storeCompany'])
        ->middleware('permission:suppliers.manage')
        ->name('medicine-companies.store');

    // 3. ប្រភេទឱសថ (Medicine Categories)
    Route::middleware('permission:categories.manage')->group(function () {
        Route::resource('categories', MedicineCategoryController::class)->except(['show']);
    });

    // 4. ឃ្លាំងឱសថ (Warehouses: Main & Sub-warehouses)
    Route::middleware(['permission:warehouses.manage', 'module.department:warehouses'])->group(function () {
        Route::patch('/warehouses/{warehouse}/toggle-active', [WarehouseController::class, 'toggleActive'])->name('warehouses.toggle-active');
        Route::resource('warehouses', WarehouseController::class)->except(['show']);
    });

    // 5. ទទួលឱសថចូល (Stock Receiving + Configurable Verification)
    Route::middleware(['permission:stock.receive', 'module.department:receivings'])->group(function () {
        Route::resource('receivings', StockReceivingController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    });
    Route::post('/receivings/{receiving}/verify', [StockReceivingController::class, 'verify'])
        ->middleware(['permission:receivings.verify', 'module.department:receivings'])
        ->name('receivings.verify');
    Route::post('/receivings/{receiving}/reject', [StockReceivingController::class, 'reject'])
        ->middleware(['permission:receivings.verify', 'module.department:receivings'])
        ->name('receivings.reject');
    Route::post('/receivings/{receiving}/cancel', [StockReceivingController::class, 'cancel'])
        ->middleware(['permission:receivings.verify|stock.receive', 'module.department:receivings'])
        ->name('receivings.cancel');

    // 6. បញ្ចេញឱសថ (Stock Issuing + Configurable Authorization)
    Route::middleware(['permission:stock.issue', 'module.department:issuings'])->group(function () {
        Route::resource('issuings', StockIssuingController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    });
    Route::post('/issuings/{issuing}/approve', [StockIssuingController::class, 'approve'])
        ->middleware(['permission:issuings.approve', 'module.department:issuings'])
        ->name('issuings.approve');
    Route::post('/issuings/{issuing}/reject', [StockIssuingController::class, 'reject'])
        ->middleware(['permission:issuings.approve', 'module.department:issuings'])
        ->name('issuings.reject');
    Route::post('/issuings/{issuing}/cancel', [StockIssuingController::class, 'cancel'])
        ->middleware(['permission:issuings.approve|stock.issue', 'module.department:issuings'])
        ->name('issuings.cancel');

    // 7. សំណើសុំថ្នាំ (Medicine Requests: Quarterly & Shortage)
    Route::middleware(['permission:requests.manage', 'module.department:requests'])->group(function () {
        Route::get('/requests/create', [MedicineRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [MedicineRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{medicineRequest}/edit', [MedicineRequestController::class, 'edit'])->name('requests.edit');
        Route::put('/requests/{medicineRequest}', [MedicineRequestController::class, 'update'])->name('requests.update');
        Route::post('/requests/{medicineRequest}/submit', [MedicineRequestController::class, 'submit'])->name('requests.submit');
        Route::delete('/requests/{medicineRequest}', [MedicineRequestController::class, 'destroy'])->name('requests.destroy');
    });
    Route::middleware(['permission:requests.manage|requests.approve', 'module.department:requests'])->group(function () {
        Route::get('/requests', [MedicineRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{medicineRequest}', [MedicineRequestController::class, 'show'])->name('requests.show');
    });
    Route::middleware(['permission:requests.approve', 'module.department:requests'])->group(function () {
        Route::post('/requests/{medicineRequest}/approve', [MedicineRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{medicineRequest}/reject', [MedicineRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{medicineRequest}/fulfill', [MedicineRequestController::class, 'fulfill'])->name('requests.fulfill');
        Route::post('/requests/{medicineRequest}/phd-permission', [MedicineRequestController::class, 'updatePhdPermission'])->name('requests.phd-permission');
    });

    // 8. ផ្ទេរថ្នាំរវាងឃ្លាំង (Stock Transfers + Configurable Multi-Approvals)
    Route::middleware(['permission:transfers.manage', 'module.department:transfers'])->group(function () {
        Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
        Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');
        Route::get('/transfers/{transfer}/edit', [StockTransferController::class, 'edit'])->name('transfers.edit');
        Route::put('/transfers/{transfer}', [StockTransferController::class, 'update'])->name('transfers.update');
        Route::delete('/transfers/{transfer}', [StockTransferController::class, 'destroy'])->name('transfers.destroy');
    });
    Route::middleware(['permission:transfers.manage|transfers.approve', 'module.department:transfers'])->group(function () {
        Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
        Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
    });
    Route::middleware(['permission:transfers.approve', 'module.department:transfers'])->group(function () {
        Route::post('/transfers/{transfer}/approve', [StockTransferController::class, 'approve'])->name('transfers.approve');
        Route::post('/transfers/{transfer}/reject', [StockTransferController::class, 'reject'])->name('transfers.reject');
    });

    // 9. គ្រប់គ្រងស្តុក (Warehouse Inventory)
    Route::middleware(['permission:medicines.view', 'module.department:inventory'])->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    });

    // 10. គ្រប់គ្រងលេខ Batch (Batch Management)
    Route::get('/batches', [MedicineBatchController::class, 'index'])
        ->middleware(['permission:medicines.view|batches.manage', 'module.department:batches'])
        ->name('batches.index');
    Route::patch('/batches/{batch}/status', [MedicineBatchController::class, 'updateStatus'])
        ->middleware(['permission:batches.manage', 'module.department:batches'])
        ->name('batches.status.update');

    // 11. ថ្ងៃផុតកំណត់ (Expiration Management)
    Route::get('/expiration', [ExpirationController::class, 'index'])
        ->middleware(['permission:medicines.view|batches.manage', 'module.department:expiration'])
        ->name('expiration.index');

    // 12. អ្នកផ្គត់ផ្គង់ (Supplier Management)
    Route::middleware('permission:suppliers.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class);
    });

    // 13. កែតម្រូវស្តុក (Stock Adjustment + Configurable Approval)
    Route::middleware(['permission:stock.adjust', 'module.department:adjustments'])->group(function () {
        Route::resource('adjustments', StockAdjustmentController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    });
    Route::middleware(['permission:adjustments.approve', 'module.department:adjustments'])->group(function () {
        Route::post('/adjustments/{adjustment}/approve', [StockAdjustmentController::class, 'approve'])->name('adjustments.approve');
        Route::post('/adjustments/{adjustment}/reject', [StockAdjustmentController::class, 'reject'])->name('adjustments.reject');
    });

    // 14. ប្រវត្តិចលនាស្តុក (Stock Movement History)
    Route::get('/movements', [StockMovementController::class, 'index'])
        ->middleware(['permission:medicines.view|reports.view', 'module.department:movements'])
        ->name('movements.index');

    // Profile photo (served from the database)
    Route::get('/users/{user}/photo', [ProfileController::class, 'photo'])->name('users.photo');

    // 15. គ្រប់គ្រងអ្នកប្រើប្រាស់ (User Management)
    Route::middleware('permission:users.manage')->group(function () {
        Route::patch('/users/{user}/department', [UserController::class, 'updateDepartment'])->name('users.department.update');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        // Admin-assisted password reset when staff cannot receive email.
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::resource('users', UserController::class);
    });

    // 16. តួនាទី និងសិទ្ធិ (Roles and Permissions)
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    // 17. របាយការណ៍ និងស្ថិតិ (Reports and Statistics)
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.index');

    // 18. ការកំណត់ប្រព័ន្ធ (System Settings)
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // 19. កំណត់ត្រាសវនកម្មប្រព័ន្ធ (System Audit Logs)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_logs.view')
        ->name('audit-logs.index');

    // Profile & Password Management
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/settings', [ProfileController::class, 'settings'])->name('profile.settings');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Authentication Routes
if (file_exists(__DIR__ . '/auth.php')) {
    require __DIR__ . '/auth.php';
}
