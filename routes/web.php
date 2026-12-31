<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SiteExpenseController;

// Helper route to trigger, repair, sync, and diagnose storage link on live server
Route::get('/run-storage-link', function () {
    $target = storage_path('app/public');
    $shortcut = public_path('storage');
    $messages = [];

    // Ensure target storage directory exists
    if (!file_exists($target)) {
        @mkdir($target, 0755, true);
        $messages[] = "Created storage target directory: {$target}";
    }

    $symlinkSuccess = false;

    // Try to remove broken link or empty dir to make room for symlink
    if (is_link($shortcut)) {
        @unlink($shortcut);
        $messages[] = "Removed old symlink.";
    } elseif (is_dir($shortcut)) {
        $items = @scandir($shortcut);
        if ($items === false || count($items) <= 2) {
            @rmdir($shortcut);
            $messages[] = "Removed empty public/storage directory.";
        }
    }

    // 1. Attempt symlink creation
    if (!file_exists($shortcut) && !is_link($shortcut)) {
        if (@symlink($target, $shortcut)) {
            $symlinkSuccess = true;
            $messages[] = "SUCCESS: Created symlink via PHP symlink()!";
        } else {
            try {
                \Illuminate\Support\Facades\Artisan::call('storage:link');
                if (is_link($shortcut) || file_exists($shortcut)) {
                    $symlinkSuccess = true;
                    $messages[] = "SUCCESS: Created symlink via Artisan storage:link!";
                }
            } catch (\Exception $e) {
                $messages[] = "Artisan storage:link error: " . $e->getMessage();
            }
        }
    } else {
        $symlinkSuccess = is_link($shortcut);
    }

    // 2. Fallback for Shared Hosting without symlink support: Copy files directly into public/storage
    if (!$symlinkSuccess || is_dir($shortcut) && !is_link($shortcut)) {
        $messages[] = "Symlink disabled or public/storage is directory. Performing direct file sync...";
        if (!file_exists($shortcut)) {
            @mkdir($shortcut, 0755, true);
        }
        
        // Recursive copy function
        $copyDir = function ($src, $dst) use (&$copyDir) {
            $dir = opendir($src);
            @mkdir($dst, 0755, true);
            while (false !== ($file = readdir($dir))) {
                if (($file != '.') && ($file != '..')) {
                    if (is_dir($src . '/' . $file)) {
                        $copyDir($src . '/' . $file, $dst . '/' . $file);
                    } else {
                        @copy($src . '/' . $file, $dst . '/' . $file);
                    }
                }
            }
            closedir($dir);
        };

        if (file_exists($target)) {
            $copyDir($target, $shortcut);
            $messages[] = "SUCCESS: Copied all storage files to public/storage!";
        }
    }

    // Count uploaded project images
    $projectFiles = [];
    $checkDir = is_dir($shortcut) ? $shortcut . '/projects' : $target . '/projects';
    if (file_exists($checkDir)) {
        $projectFiles = array_map('basename', glob($checkDir . '/*') ?: []);
    }

    return response()->json([
        'status' => 'completed',
        'target_path' => $target,
        'shortcut_path' => $shortcut,
        'is_symlink' => is_link($shortcut),
        'uploaded_projects_images' => $projectFiles,
        'messages' => $messages,
    ]);
});

// Helper route to clear all compiled view, route, config, and application caches on live server
Route::get('/clear-cache', function () {
    $results = [];
    try {
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $results['view_clear'] = 'SUCCESS';
    } catch (\Exception $e) {
        $results['view_clear'] = 'ERROR: ' . $e->getMessage();
    }
    
    try {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        $results['cache_clear'] = 'SUCCESS';
    } catch (\Exception $e) {
        $results['cache_clear'] = 'ERROR: ' . $e->getMessage();
    }
    
    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $results['config_clear'] = 'SUCCESS';
    } catch (\Exception $e) {
        $results['config_clear'] = 'ERROR: ' . $e->getMessage();
    }
    
    try {
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        $results['route_clear'] = 'SUCCESS';
    } catch (\Exception $e) {
        $results['route_clear'] = 'ERROR: ' . $e->getMessage();
    }

    if (function_exists('opcache_reset')) {
        @opcache_reset();
        $results['opcache_reset'] = 'SUCCESS';
    }

    return response()->json([
        'status' => 'Cache cleared successfully!',
        'details' => $results
    ]);
});

// Helper route to clear transactional database data with DB password verification & audit log
Route::match(['get', 'post'], '/clear-data', function () {
    ob_start();
    require public_path('clear-data.php');
    return response(ob_get_clean());
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::match(['get', 'post'], '/clear-data.php', function () {
    ob_start();
    require public_path('clear-data.php');
    return response(ob_get_clean());
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

// Helper route to clear data for ONE selected project (preserving master, users, roles & other projects)
Route::match(['get', 'post'], '/clear-project-data', function () {
    ob_start();
    require public_path('clear-project-data.php');
    return response(ob_get_clean());
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::match(['get', 'post'], '/clear-project-data.php', function () {
    ob_start();
    require public_path('clear-project-data.php');
    return response(ob_get_clean());
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

// Fallback route to serve storage files directly if public/storage symlink is bypassed or inaccessible
Route::get('/storage/{path}', function ($path) {
    $file = storage_path('app/public/' . $path);
    if (!file_exists($file)) {
        $file = base_path('storage/app/public/' . $path);
    }
    if (!file_exists($file)) {
        abort(404, 'Storage file not found');
    }
    $mime = mime_content_type($file) ?: 'image/jpeg';
    return response()->file($file, ['Content-Type' => $mime]);
})->where('path', '.*')->name('storage.local');

Route::get('/{any}/storage/{path}', function ($any, $path) {
    $file = storage_path('app/public/' . $path);
    if (!file_exists($file)) {
        abort(404);
    }
    return response()->file($file);
})->where('any', '.*')->where('path', '.*')->name('storage.local.any');

// Authenticated and active system routes
Route::middleware(['auth', 'system.active', 'module.permission'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['patch', 'post'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::match(['delete', 'post'], '/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/account/change-password', [UserController::class, 'changeOwnPassword'])->name('account.change-password');

    // Approvals Inbox
    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('/approvals/{approval}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    // User Management
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::match(['put', 'post'], '/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::match(['put', 'post'], '/users/{user}/update', [UserController::class, 'update'])->name('users.update.post');
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::match(['delete', 'post'], '/users/{user}/delete', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/change-password', [UserController::class, 'changePassword'])->name('users.change-password');
        Route::post('/users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions');
        Route::get('/roles', [UserController::class, 'rolesIndex'])->name('roles.index');
        Route::post('/roles', [UserController::class, 'storeRole'])->name('roles.store');
        Route::post('/roles/{role}/permissions', [UserController::class, 'updateRolePermissions'])->name('roles.permissions');
        Route::delete('/roles/{role}', [UserController::class, 'destroyRole'])->name('roles.destroy');

        // Modules & Sub-modules Catalog
        Route::get('/modules', [\App\Http\Controllers\Admin\ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules', [\App\Http\Controllers\Admin\ModuleController::class, 'storeModule'])->name('modules.store');
        Route::match(['put', 'post'], '/modules/{id}', [\App\Http\Controllers\Admin\ModuleController::class, 'updateModule'])->name('modules.update');
        Route::match(['delete', 'post'], '/modules/{id}/delete', [\App\Http\Controllers\Admin\ModuleController::class, 'destroyModule'])->name('modules.destroy');
        Route::post('/modules/{id}/toggle-status', [\App\Http\Controllers\Admin\ModuleController::class, 'toggleModuleStatus'])->name('modules.toggle-status');
        Route::post('/modules/{id}/submodules', [\App\Http\Controllers\Admin\ModuleController::class, 'storeSubModule'])->name('modules.submodules.store');
        Route::match(['put', 'post'], '/modules/{id}/submodules/{subId}', [\App\Http\Controllers\Admin\ModuleController::class, 'updateSubModule'])->name('modules.submodules.update');
        Route::match(['delete', 'post'], '/modules/{id}/submodules/{subId}/delete', [\App\Http\Controllers\Admin\ModuleController::class, 'destroySubModule'])->name('modules.submodules.destroy');
        Route::post('/modules/{id}/submodules/{subId}/toggle-status', [\App\Http\Controllers\Admin\ModuleController::class, 'toggleSubModuleStatus'])->name('modules.submodules.toggle-status');

        // Activity & Audit Logs
        Route::get('/activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::post('/activity-logs/toggle', [\App\Http\Controllers\Admin\ActivityLogController::class, 'toggleLogging'])->name('activity-logs.toggle');
        Route::post('/activity-logs/clear', [\App\Http\Controllers\Admin\ActivityLogController::class, 'clearLogs'])->name('activity-logs.clear');
        Route::get('/activity-logs/export', [\App\Http\Controllers\Admin\ActivityLogController::class, 'exportBatch'])->name('activity-logs.export');
        Route::get('/activity-logs/export-pdf', [\App\Http\Controllers\Admin\ActivityLogController::class, 'exportPdf'])->name('activity-logs.export-pdf');

        // Lock In Period (Super Admin enforced lock & unlock approval)
        Route::get('/lock-in-period', [\App\Http\Controllers\LockInPeriodController::class, 'index'])->name('lock-in-period.index');
        Route::post('/lock-in-period/enable', [\App\Http\Controllers\LockInPeriodController::class, 'enable'])->name('lock-in-period.enable');
        Route::post('/lock-in-period/request-unlock', [\App\Http\Controllers\LockInPeriodController::class, 'requestUnlock'])->name('lock-in-period.request-unlock');
        Route::post('/lock-in-period/disable', [\App\Http\Controllers\LockInPeriodController::class, 'disableWithApproval'])->name('lock-in-period.disable');
        Route::post('/lock-in-period/unlock-requests/{unlockRequest}/approve', [\App\Http\Controllers\LockInPeriodController::class, 'approveUnlock'])->name('lock-in-period.unlock-requests.approve');
        Route::post('/lock-in-period/unlock-requests/{unlockRequest}/reject', [\App\Http\Controllers\LockInPeriodController::class, 'rejectUnlock'])->name('lock-in-period.unlock-requests.reject');

        // Database Backup (Super Admin only)
        Route::get('/database-backup', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'index'])->name('database-backup.index');
        Route::post('/database-backup/folders', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'createFolder'])->name('database-backup.folders.store');
        Route::post('/database-backup/generate', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'generate'])->name('database-backup.generate');
        Route::get('/database-backup/download', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'download'])->name('database-backup.download');
        Route::post('/database-backup/delete', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'destroy'])->name('database-backup.destroy');
    });

    // Project Settings
    Route::get('project/{project}/bulk-generate', [ProjectController::class, 'bulkGenerateShow'])->name('project.bulk-generate');
    Route::post('project/{project}/bulk-generate', [ProjectController::class, 'bulkGenerateStore'])->name('project.bulk-generate.store');
    Route::post('projects/{project}/set-active', [ProjectController::class, 'setActive'])->name('projects.set-active');
    Route::resource('projects', ProjectController::class);

    // Units Module
    Route::get('units/{unit}/json', [UnitController::class, 'showJson'])->name('units.json');
    Route::post('units/{unit}/rate', [UnitController::class, 'updateRate'])->name('units.update-rate');
    Route::post('units/{unit}/status', [UnitController::class, 'updateStatus'])->name('units.update-status');

    Route::get('/rate-revision', [UnitController::class, 'rateRevisionIndex'])->name('rate-revision.index');
    Route::get('/rate-revision/export-pdf', [UnitController::class, 'exportRateRevisionPdf'])->name('rate-revision.export-pdf');
    Route::post('/rate-revision', [UnitController::class, 'storeRateRevision'])->name('rate-revision.store');

    Route::get('/units', [UnitController::class, 'index'])->name('units.index');
    Route::post('/units/export-pdf', [UnitController::class, 'exportPdf'])->name('units.export-pdf');
    Route::get('/units-matrix', [\App\Http\Controllers\UnitMatrixController::class, 'index'])->name('unit-matrix.index');
    Route::match(['get', 'post'], '/units-matrix/export-pdf', [\App\Http\Controllers\UnitMatrixController::class, 'exportPdf'])->name('unit-matrix.export-pdf');
    Route::get('/units-matrix-alias', [\App\Http\Controllers\UnitMatrixController::class, 'index'])->name('units-matrix');
    Route::post('/units', [UnitController::class, 'store'])->name('units.store');
    Route::match(['put', 'post'], '/units/{unit}', [UnitController::class, 'update'])->name('units.update');
    Route::match(['put', 'post'], '/units/{unit}/update', [UnitController::class, 'update'])->name('units.update.post');
    Route::match(['get', 'post', 'delete'], '/units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');
    Route::match(['get', 'post', 'delete'], '/units/{unit}/delete', [UnitController::class, 'destroy'])->name('units.destroy.post');
    Route::match(['get', 'post', 'delete'], '/units/{unit}/remove', [UnitController::class, 'destroy'])->name('units.destroy.remove');
    Route::post('/units/bulk', [UnitController::class, 'bulkStore'])->name('units.bulk-store');

    // EMI & Collections Module (linked to Sales → Receipts workflow)
    Route::get('/emi-collections',                      [\App\Http\Controllers\EmiCollectionController::class, 'index'])->name('emi-collections.index');
    Route::get('/emi-collections/schedules',            [\App\Http\Controllers\EmiCollectionController::class, 'schedules'])->name('emi-collections.schedules');
    Route::post('/emi-collections/schedules/generate',  [\App\Http\Controllers\EmiCollectionController::class, 'generateSchedule'])->name('emi-collections.schedules.generate');
    Route::match(['get', 'post', 'delete'], '/emi-collections/schedules/{sale}',  [\App\Http\Controllers\EmiCollectionController::class, 'deleteSchedule'])->name('emi-collections.schedules.delete');
    Route::post('/emi-collections/schedules/{sale}/bulk-update', [\App\Http\Controllers\EmiCollectionController::class, 'bulkUpdateSchedule'])->name('emi-collections.schedules.bulk-update');
    Route::match(['put', 'post'], '/emi-collections/installments/{installment}', [\App\Http\Controllers\EmiCollectionController::class, 'updateInstallment'])->name('emi-collections.installments.update');
    Route::get('/emi-collections/receipts',             [\App\Http\Controllers\EmiCollectionController::class, 'receipts'])->name('emi-collections.receipts');
    Route::post('/emi-collections/receipts',            [\App\Http\Controllers\EmiCollectionController::class, 'store'])->name('emi-collections.store');
    Route::get('/emi-collections/outstanding',          [\App\Http\Controllers\EmiCollectionController::class, 'outstanding'])->name('emi-collections.outstanding');
    Route::get('/emi-collections/cash-book',            [\App\Http\Controllers\EmiCollectionController::class, 'cashBook'])->name('emi-collections.cash-book');
    Route::get('/emi-collections/ledger/{sale}',        [\App\Http\Controllers\EmiCollectionController::class, 'customerLedger'])->name('emi-collections.ledger');
    Route::post('/emi-collections/ledger/{sale}/apply-rate',     [\App\Http\Controllers\EmiCollectionController::class, 'applyLedgerRate'])->name('emi-collections.ledger.apply-rate');
    Route::post('/emi-collections/ledger/{sale}/apply-discount', [\App\Http\Controllers\EmiCollectionController::class, 'applyLedgerDiscount'])->name('emi-collections.ledger.apply-discount');
    Route::get('/emi-collections/loans',                [\App\Http\Controllers\EmiCollectionController::class, 'loans'])->name('emi-collections.loans');
    Route::post('/emi-collections/loans',               [\App\Http\Controllers\EmiCollectionController::class, 'storeLoan'])->name('emi-collections.loans.store');
    Route::get('/emi-collections/loans/{loan}/amortization', [\App\Http\Controllers\EmiCollectionController::class, 'loanAmortization'])->name('emi-collections.loans.amortization');
    // Reports Module (Separate Pages & Routes)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/dashboard', [\App\Http\Controllers\ReportController::class, 'dashboard'])->name('dashboard');
        Route::get('/gst', [\App\Http\Controllers\ReportController::class, 'gst'])->name('gst_report');
        Route::match(['get', 'post'], '/gst/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportGstPdf'])->name('gst_report.export_pdf');
        Route::get('/activity-statements', [\App\Http\Controllers\ReportController::class, 'activityStatements'])->name('activity_statements');
        Route::get('/availability', [\App\Http\Controllers\ReportController::class, 'availability'])->name('availability');
        Route::get('/sales', [\App\Http\Controllers\ReportController::class, 'sales'])->name('sales');
        Route::get('/emi-collections', [\App\Http\Controllers\ReportController::class, 'emiCollections'])->name('emi_collections');
        Route::get('/collection-forecast', [\App\Http\Controllers\ReportController::class, 'collectionForecast'])->name('collection_forecast');
        Route::get('/collection-forecast/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportCollectionForecastPdf'])->name('collection_forecast.export_pdf');
        Route::post('/collection-forecast/reminders', [\App\Http\Controllers\ReportController::class, 'generateReminders'])->name('collection_forecast.reminders');
        Route::get('/customer-ledger', [\App\Http\Controllers\ReportController::class, 'customerLedger'])->name('customer_ledger');
        Route::get('/customer-ledger/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportCustomerLedgerPdf'])->name('customer_ledger.export_pdf');
        Route::get('/customer-collection-dues', [\App\Http\Controllers\ReportController::class, 'customerCollectionDues'])->name('customer_collection_dues');
        Route::match(['get', 'post'], '/customer-collection-dues/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportCustomerCollectionDuesPdf'])->name('customer_collection_dues.export_pdf');
        Route::get('/cash-book', [\App\Http\Controllers\ReportController::class, 'cashBook'])->name('cash_book');
        Route::get('/bank-reports', [\App\Http\Controllers\ReportController::class, 'bankReports'])->name('bank_reports');
        Route::get('/partner-statements', [\App\Http\Controllers\ReportController::class, 'partnerStatements'])->name('partner_statements');
        Route::match(['get', 'post'], '/partner-statements/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPartnerStatementsPdf'])->name('partner_statements.export_pdf');
        Route::post('/partner-statements/payout', [\App\Http\Controllers\ReportController::class, 'recordPartnerPayout'])->name('partner_statements.payout');
        Route::get('/partner-outflow-ledger', [\App\Http\Controllers\ReportController::class, 'partnerOutflowLedger'])->name('partner_outflow_ledger');
        Route::get('/project-costing-summary', [\App\Http\Controllers\ReportController::class, 'projectCostingSummary'])->name('project_costing_summary');
        Route::get('/revenue-cost-breakdown', [\App\Http\Controllers\ReportController::class, 'revenueCostBreakdown'])->name('revenue_cost_breakdown');
        Route::get('/project-margin-analysis', [\App\Http\Controllers\ReportController::class, 'projectMarginAnalysis'])->name('project_margin_analysis');
        Route::get('/supplier-contractor', [\App\Http\Controllers\ReportController::class, 'supplierContractor'])->name('supplier_contractor');
        Route::get('/contractor-payout-report', [\App\Http\Controllers\ReportController::class, 'contractorPayoutReport'])->name('contractor_payout_report');
        Route::get('/sales-return', [\App\Http\Controllers\ReportController::class, 'salesReturn'])->name('sales_return');
        Route::get('/sales-return/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportSalesReturnPdf'])->name('sales_return.export_pdf');
        Route::get('/exchange', [\App\Http\Controllers\ReportController::class, 'exchange'])->name('exchange_report');
        Route::get('/exchange/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportExchangePdf'])->name('exchange_report.export_pdf');
        Route::get('/petty-cash', [\App\Http\Controllers\ReportController::class, 'pettyCash'])->name('petty_cash');
        Route::get('/petty-cash/reports', [\App\Http\Controllers\ReportController::class, 'pettyCashReports'])->name('petty_cash.reports');
        Route::get('/loan-schedules', [\App\Http\Controllers\ReportController::class, 'loanSchedules'])->name('loan_schedules');
        Route::get('/trial-balance', [\App\Http\Controllers\ReportController::class, 'trialBalance'])->name('trial_balance');
        Route::match(['get', 'post'], '/trial-balance/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportTrialBalancePdf'])->name('trial_balance.export_pdf');
        Route::get('/profit-loss', [\App\Http\Controllers\ReportController::class, 'profitLoss'])->name('profit_loss');
        Route::match(['get', 'post'], '/profit-loss/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportProfitLossPdf'])->name('profit_loss.export_pdf');
        Route::get('/balance-sheet', [\App\Http\Controllers\ReportController::class, 'balanceSheet'])->name('balance_sheet');
        Route::match(['get', 'post'], '/balance-sheet/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportBalanceSheetPdf'])->name('balance_sheet.export_pdf');
        Route::get('/audit-trail', [\App\Http\Controllers\ReportController::class, 'auditTrail'])->name('audit_trail');
        Route::get('/approvals', [\App\Http\Controllers\ReportController::class, 'approvals'])->name('approvals');
        Route::get('/vendor-aging', [\App\Http\Controllers\ReportController::class, 'vendorAging'])->name('vendor_aging');
        Route::match(['get', 'post'], '/vendor-aging/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportVendorAgingPdf'])->name('vendor_aging.export_pdf');
        Route::get('/liquidity-forecast', [\App\Http\Controllers\ReportController::class, 'liquidityForecast'])->name('liquidity_forecast');
        Route::match(['get', 'post'], '/liquidity-forecast/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportLiquidityForecastPdf'])->name('liquidity_forecast.export_pdf');
        Route::get('/capital-statements', [\App\Http\Controllers\ReportController::class, 'capitalStatements'])->name('capital_statements');
        Route::match(['get', 'post'], '/capital-statements/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportCapitalStatementsPdf'])->name('capital_statements.export_pdf');
    });

    Route::get('/trial-balance', fn() => redirect()->route('reports.trial_balance'));
    Route::get('/contractor-payout-report', fn() => redirect()->route('reports.contractor_payout_report'));
    Route::get('/vendor-aging', fn() => redirect()->route('reports.vendor_aging'));
    Route::get('/liquidity-forecast', fn() => redirect()->route('reports.liquidity_forecast'));
    Route::get('/capital-statements', fn() => redirect()->route('reports.capital_statements'));

    // Sales Module
    Route::get('/sales', [\App\Http\Controllers\SalesController::class, 'index'])->name('sales.index');
    Route::get('/sales/excel-table', [\App\Http\Controllers\SalesController::class, 'salesExcelTable'])->name('sales.excel-table');
    Route::get('/sales/export-pdf', [\App\Http\Controllers\SalesController::class, 'exportPdf'])->name('sales.export-pdf');
    Route::get('/sales/{id}/pdf', [\App\Http\Controllers\SalesController::class, 'downloadSalePdf'])->name('sales.pdf');
    Route::post('/sales', [\App\Http\Controllers\SalesController::class, 'store'])->name('sales.store');
    Route::get('/sales/available-units/{project}', [SalesController::class, 'availableUnits'])->name('sales.available-units');
    Route::get('/sales/{id}', [\App\Http\Controllers\SalesController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/json', [SalesController::class, 'show'])->name('sales.show.json');
    Route::match(['put', 'post'], '/sales/{id}', [\App\Http\Controllers\SalesController::class, 'update'])->name('sales.update');
    Route::match(['put', 'post'], '/sales/{id}/update', [\App\Http\Controllers\SalesController::class, 'update'])->name('sales.update.post');
    Route::post('/sales/{id}/receipt', [\App\Http\Controllers\SalesController::class, 'addReceipt'])->name('sales.add-receipt');
    Route::post('/sales/{id}/status', [\App\Http\Controllers\SalesController::class, 'changeStatus'])->name('sales.change-status');
    Route::post('/sales/{id}/toggle-lock', [\App\Http\Controllers\SalesController::class, 'toggleLock'])->name('sales.toggle-lock');
    Route::post('/sales/{id}/customer-refund', [\App\Http\Controllers\SalesController::class, 'processCustomerRefund'])->name('sales.customer-refund');
    Route::post('/sales/{sale}/receipts', [SalesController::class, 'addReceipt'])->name('sales.receipts.store');

    // Sales Register & Bookings
    Route::resource('bookings', \App\Http\Controllers\BookingController::class)->only(['index', 'create', 'store']);
    Route::post('bookings/{booking}/cancel', [\App\Http\Controllers\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('bookings/{booking}/resale', [\App\Http\Controllers\BookingController::class, 'resale'])->name('bookings.resale');

    // Bank Master
    Route::get('/bank', [\App\Http\Controllers\BankController::class, 'index'])->name('bank.index');
    Route::post('/bank', [\App\Http\Controllers\BankController::class, 'store'])->name('bank.store');
    Route::match(['put', 'post'], '/bank/{bank}', [\App\Http\Controllers\BankController::class, 'update'])->name('bank.update');
    Route::match(['put', 'post'], '/bank/{bank}/update', [\App\Http\Controllers\BankController::class, 'update'])->name('bank.update.post');
    Route::match(['get', 'post', 'delete'], '/bank/{bank}', [\App\Http\Controllers\BankController::class, 'destroy'])->name('bank.destroy');
    Route::match(['get', 'post', 'delete'], '/bank/{bank}/delete', [\App\Http\Controllers\BankController::class, 'destroy'])->name('bank.destroy.post');

    // Dedicated Company Bank Account Master
    Route::get('/company-bank-accounts', [\App\Http\Controllers\CompanyBankAccountController::class, 'index'])->name('company-bank-accounts.index');
    Route::post('/company-bank-accounts', [\App\Http\Controllers\CompanyBankAccountController::class, 'store'])->name('company-bank-accounts.store');
    Route::match(['put', 'post'], '/company-bank-accounts/{companyBankAccount}', [\App\Http\Controllers\CompanyBankAccountController::class, 'update'])->name('company-bank-accounts.update');
    Route::match(['put', 'post'], '/company-bank-accounts/{companyBankAccount}/update', [\App\Http\Controllers\CompanyBankAccountController::class, 'update'])->name('company-bank-accounts.update.post');
    Route::match(['get', 'post', 'delete'], '/company-bank-accounts/{companyBankAccount}', [\App\Http\Controllers\CompanyBankAccountController::class, 'destroy'])->name('company-bank-accounts.destroy');
    Route::match(['get', 'post', 'delete'], '/company-bank-accounts/{companyBankAccount}/delete', [\App\Http\Controllers\CompanyBankAccountController::class, 'destroy'])->name('company-bank-accounts.destroy.post');

    // Category Master Module
    Route::get('/categories', [\App\Http\Controllers\CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [\App\Http\Controllers\CategoryController::class, 'store'])->name('categories.store');
    Route::match(['put', 'post'], '/categories/{category}', [\App\Http\Controllers\CategoryController::class, 'update'])->name('categories.update');
    Route::match(['put', 'post'], '/categories/{category}/update', [\App\Http\Controllers\CategoryController::class, 'update'])->name('categories.update.post');
    Route::post('/categories/{category}/toggle-status', [\App\Http\Controllers\CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
    Route::match(['get', 'post', 'delete'], '/categories/{category}', [\App\Http\Controllers\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::match(['get', 'post', 'delete'], '/categories/{category}/delete', [\App\Http\Controllers\CategoryController::class, 'destroy'])->name('categories.destroy.post');

    // Site Expense Category Master Module
    Route::get('/site-expense-categories', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'index'])->name('site-expense-categories.index');
    Route::post('/site-expense-categories', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'store'])->name('site-expense-categories.store');
    Route::match(['put', 'post'], '/site-expense-categories/{siteExpenseCategory}', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'update'])->name('site-expense-categories.update');
    Route::match(['put', 'post'], '/site-expense-categories/{siteExpenseCategory}/update', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'update'])->name('site-expense-categories.update.post');
    Route::post('/site-expense-categories/{siteExpenseCategory}/toggle-status', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'toggleStatus'])->name('site-expense-categories.toggle-status');
    Route::match(['get', 'post', 'delete'], '/site-expense-categories/{siteExpenseCategory}', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'destroy'])->name('site-expense-categories.destroy');
    Route::match(['get', 'post', 'delete'], '/site-expense-categories/{siteExpenseCategory}/delete', [\App\Http\Controllers\SiteExpenseCategoryController::class, 'destroy'])->name('site-expense-categories.destroy.post');

    // Chart of Accounts Master Module
    Route::get('/chart-of-accounts', [\App\Http\Controllers\ChartOfAccountController::class, 'index'])->name('chart-of-accounts.index');
    Route::match(['get', 'post'], '/chart-of-accounts/export-pdf', [\App\Http\Controllers\ChartOfAccountController::class, 'exportPdf'])->name('chart-of-accounts.export-pdf');
    Route::post('/chart-of-accounts', [\App\Http\Controllers\ChartOfAccountController::class, 'store'])->name('chart-of-accounts.store');
    Route::post('/chart-of-accounts/{chartOfAccount}/update', [\App\Http\Controllers\ChartOfAccountController::class, 'update'])->name('chart-of-accounts.update');
    Route::post('/chart-of-accounts/{chartOfAccount}/delete', [\App\Http\Controllers\ChartOfAccountController::class, 'destroy'])->name('chart-of-accounts.destroy');
    Route::post('/chart-of-accounts/{chartOfAccount}/toggle-status', [\App\Http\Controllers\ChartOfAccountController::class, 'toggleStatus'])->name('chart-of-accounts.toggle-status');

    // Opening Balance Master Module
    Route::get('/opening-balances', [\App\Http\Controllers\OpeningBalanceController::class, 'index'])->name('opening-balances.index');
    Route::post('/opening-balances/save', [\App\Http\Controllers\OpeningBalanceController::class, 'save'])->name('opening-balances.save');
    Route::post('/opening-balances/save-account', [\App\Http\Controllers\OpeningBalanceController::class, 'saveAccount'])->name('opening-balances.save-account');
    Route::delete('/opening-balances/delete-account/{chartOfAccount}', [\App\Http\Controllers\OpeningBalanceController::class, 'deleteAccount'])->name('opening-balances.delete-account');
    Route::post('/opening-balances/lock', [\App\Http\Controllers\OpeningBalanceController::class, 'lock'])->name('opening-balances.lock');
    Route::post('/opening-balances/unlock', [\App\Http\Controllers\OpeningBalanceController::class, 'unlock'])->name('opening-balances.unlock');
    Route::get('/opening-balances/download-template', [\App\Http\Controllers\OpeningBalanceController::class, 'downloadTemplate'])->name('opening-balances.download-template');
    Route::post('/opening-balances/import', [\App\Http\Controllers\OpeningBalanceController::class, 'import'])->name('opening-balances.import');

    // Voucher Type Master Module
    Route::get('/voucher-types', [\App\Http\Controllers\VoucherTypeController::class, 'index'])->name('voucher-types.index');
    Route::post('/voucher-types', [\App\Http\Controllers\VoucherTypeController::class, 'store'])->name('voucher-types.store');
    Route::match(['put', 'post'], '/voucher-types/{voucherType}', [\App\Http\Controllers\VoucherTypeController::class, 'update'])->name('voucher-types.update');
    Route::match(['get', 'post', 'delete'], '/voucher-types/{voucherType}', [\App\Http\Controllers\VoucherTypeController::class, 'destroy'])->name('voucher-types.destroy');
    Route::post('/voucher-types/{voucherType}/toggle-status', [\App\Http\Controllers\VoucherTypeController::class, 'toggleStatus'])->name('voucher-types.toggle-status');

    // Journal Vouchers Management Module
    Route::resource('journal-vouchers', \App\Http\Controllers\JournalVoucherController::class);

    // Engineer Master Module
    Route::get('/engineers', [\App\Http\Controllers\EngineerController::class, 'index'])->name('engineers.index');
    Route::post('/engineers', [\App\Http\Controllers\EngineerController::class, 'store'])->name('engineers.store');
    Route::match(['put', 'post'], '/engineers/{engineer}', [\App\Http\Controllers\EngineerController::class, 'update'])->name('engineers.update');
    Route::match(['get', 'post', 'delete'], '/engineers/{engineer}', [\App\Http\Controllers\EngineerController::class, 'destroy'])->name('engineers.destroy');
    Route::post('/engineers/{engineer}/toggle-status', [\App\Http\Controllers\EngineerController::class, 'toggleStatus'])->name('engineers.toggle-status');


    // GST Master
    Route::get('/gst', function() {
        return view('gst.index');
    })->name('gst.index');

    // Floor & Unit Type Master
    Route::resource('floors', \App\Http\Controllers\FloorController::class)->except(['create', 'show', 'edit']);
    Route::resource('unit-types', \App\Http\Controllers\UnitTypeController::class)->except(['create', 'show', 'edit']);

    // Partner Management
    Route::get('/partners', [\App\Http\Controllers\PartnerController::class, 'index'])->name('partners.index');
    Route::post('/partners', [\App\Http\Controllers\PartnerController::class, 'storePartner'])->name('partners.store');
    Route::get('/partners/shares/{project}', [\App\Http\Controllers\PartnerController::class, 'shares'])->name('partners.shares');
    Route::post('/partners/shares/{project}', [\App\Http\Controllers\PartnerController::class, 'updateShares'])->name('partners.shares.update');
    Route::get('/partners/{partner}/statement', [\App\Http\Controllers\PartnerController::class, 'statement'])->name('partners.statement');
    Route::post('/partners/{partner}/payout', [\App\Http\Controllers\PartnerController::class, 'recordPayout'])->name('partners.payout');
    Route::match(['get', 'post', 'delete'], '/partners/{partner}', [\App\Http\Controllers\PartnerController::class, 'destroy'])->name('partners.destroy');

    // Partner Contribution
    Route::get('/partner-contributions', [\App\Http\Controllers\PartnerContributionController::class, 'index'])->name('partner-contributions.index');
    Route::match(['get', 'post'], '/partner-contributions/export-pdf', [\App\Http\Controllers\PartnerContributionController::class, 'exportPdf'])->name('partner-contributions.export-pdf');
    Route::post('/partner-contributions', [\App\Http\Controllers\PartnerContributionController::class, 'store'])->name('partner-contributions.store');
    Route::delete('/partner-contributions/{contribution}', [\App\Http\Controllers\PartnerContributionController::class, 'destroy'])->name('partner-contributions.destroy');


    // Brokerage & Commission Management
    Route::get('/brokers', [\App\Http\Controllers\BrokerController::class, 'index'])->name('brokers.index');
    Route::get('/brokers/commission-ledger', [\App\Http\Controllers\BrokerController::class, 'commissionLedger'])->name('brokers.commission-ledger');
    Route::post('/brokers/commission-ledger/export-pdf', [\App\Http\Controllers\BrokerController::class, 'exportCommissionLedgerPdf'])->name('brokers.commission-ledger.export-pdf');
    Route::post('/brokers', [\App\Http\Controllers\BrokerController::class, 'store'])->name('brokers.store');
    Route::get('/brokers/payable-report', [\App\Http\Controllers\BrokerController::class, 'payableReport'])->name('brokers.payable-report');
    Route::post('/brokers/payable-report/export-pdf', [\App\Http\Controllers\BrokerController::class, 'exportPayableReportPdf'])->name('brokers.payable-report.export-pdf');
    Route::post('/brokers/payout', [\App\Http\Controllers\BrokerController::class, 'recordPayout'])->name('brokers.payout');
    Route::match(['put', 'post'], '/brokers/{broker}', [\App\Http\Controllers\BrokerController::class, 'update'])->name('brokers.update');
    Route::match(['get', 'post', 'delete'], '/brokers/{broker}', [\App\Http\Controllers\BrokerController::class, 'destroy'])->name('brokers.destroy');


    // Customers
    Route::get('/customers', [\App\Http\Controllers\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/export-pdf', [\App\Http\Controllers\CustomerController::class, 'exportPdf'])->name('customers.export_pdf');
    Route::get('customers/{customer}/export-pdf', [\App\Http\Controllers\CustomerController::class, 'exportStatementPdf'])->name('customers.statement.export_pdf');
    Route::get('customers/{customer}/statement-data', [\App\Http\Controllers\CustomerController::class, 'statementData'])->name('customers.statement-data');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::match(['put', 'post'], 'customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::match(['put', 'post'], 'customers/{customer}/update', [CustomerController::class, 'update'])->name('customers.update.post');
    Route::match(['get', 'post', 'delete'], 'customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::match(['get', 'post', 'delete'], 'customers/{customer}/delete', [CustomerController::class, 'destroy'])->name('customers.destroy.post');

    // Bank Loans Repayment Schedule Management
    Route::get('/loans', [\App\Http\Controllers\LoanController::class, 'index'])->name('loans.index');
    Route::post('/loans', [\App\Http\Controllers\LoanController::class, 'store'])->name('loans.store');
    Route::get('/loans/reports', [\App\Http\Controllers\LoanController::class, 'reports'])->name('loans.reports');
    Route::match(['get', 'post'], '/loans/reports/export-pdf', [\App\Http\Controllers\LoanController::class, 'exportReportsPdf'])->name('loans.reports.export-pdf');
    Route::get('/loans/{loan}/schedule', [\App\Http\Controllers\LoanController::class, 'showSchedule'])->name('loans.schedule');
    Route::match(['get', 'post'], '/loans/{loan}/schedule/export-pdf', [\App\Http\Controllers\LoanController::class, 'exportSchedulePdf'])->name('loans.schedule.export-pdf');
    Route::post('/loans/{loan}/pay-emi/{installment}', [\App\Http\Controllers\LoanController::class, 'payEmi'])->name('loans.pay-emi');
    Route::post('/loans/{loan}/prepay', [\App\Http\Controllers\LoanController::class, 'prepay'])->name('loans.prepay');
    Route::post('/loans/{loan}/update-interest', [\App\Http\Controllers\LoanController::class, 'updateInterest'])->name('loans.update-interest');

    // Site Expenses Module (Dedicated Direct Operational Expenses & Workflow)
    Route::get('/site-expenses', [\App\Http\Controllers\SiteExpenseController::class, 'index'])->name('site-expenses.index');
    Route::match(['get', 'post'], '/site-expenses/export-pdf', [\App\Http\Controllers\SiteExpenseController::class, 'exportPdf'])->name('site-expenses.export-pdf');
    Route::get('/site-expenses/payment-release', [\App\Http\Controllers\SiteExpenseController::class, 'paymentRelease'])->name('site-expenses.payment-release');
    Route::match(['get', 'post'], '/site-expenses/payment-release/export-pdf', [\App\Http\Controllers\SiteExpenseController::class, 'exportPaymentReleasePdf'])->name('site-expenses.payment-release.export-pdf');
    Route::match(['put', 'post'], '/site-expenses/{id}/disburse', [\App\Http\Controllers\SiteExpenseController::class, 'disburse'])->name('site-expenses.disburse');
    Route::get('/site-expenses/workflow', [\App\Http\Controllers\SiteExpenseController::class, 'workflow'])->name('site-expenses.workflow');
    Route::get('/site-expenses/create', [\App\Http\Controllers\SiteExpenseController::class, 'create'])->name('site-expenses.create');
    Route::post('/site-expenses', [\App\Http\Controllers\SiteExpenseController::class, 'store'])->name('site-expenses.store');
    Route::put('/site-expenses/{siteExpense}', [\App\Http\Controllers\SiteExpenseController::class, 'update'])->name('site-expenses.update');
    Route::get('/site-expenses/{siteExpense}', [\App\Http\Controllers\SiteExpenseController::class, 'show'])->name('site-expenses.show');
    Route::post('/site-expenses/{siteExpense}/approve', [\App\Http\Controllers\SiteExpenseController::class, 'approve'])->name('site-expenses.approve');
    Route::post('/site-expenses/{siteExpense}/reject', [\App\Http\Controllers\SiteExpenseController::class, 'reject'])->name('site-expenses.reject');
    Route::delete('/site-expenses/{siteExpense}', [\App\Http\Controllers\SiteExpenseController::class, 'destroy'])->name('site-expenses.destroy');

    // Vendor Master Module (Site Expense Payees)
    Route::resource('vendors', \App\Http\Controllers\VendorController::class);

    // Site Expenses Module
    Route::get('/expenses/bills/create', [\App\Http\Controllers\ExpenseController::class, 'createBill'])->name('expenses.bills.create');
    Route::post('/expenses/bills', [\App\Http\Controllers\ExpenseController::class, 'storeBill'])->name('expenses.bills.store');
    Route::get('/expenses/bills', [\App\Http\Controllers\ExpenseController::class, 'listBills'])->name('expenses.bills.index');
    Route::get('/expenses/ledger', [\App\Http\Controllers\ExpenseController::class, 'expenseLedger'])->name('expenses.ledger');
    Route::get('/expenses/project/{project}/metrics', [\App\Http\Controllers\ExpenseController::class, 'projectMetrics'])->name('expenses.project.metrics');

    // Contractor Progress Billing (RA Bills) Module
    Route::get('/expenses/ra-bills', [\App\Http\Controllers\RaBillController::class, 'index'])->name('expenses.ra-bills.index');
    Route::get('/expenses/ra-bills/verification', [\App\Http\Controllers\RaBillController::class, 'verification'])->name('expenses.ra-bills.verification');
    Route::post('/expenses/ra-bills/verification/export-pdf', [\App\Http\Controllers\RaBillController::class, 'exportVerificationPdf'])->name('expenses.ra-bills.verification.export-pdf');
    Route::get('/expenses/ra-bills/payment-release', [\App\Http\Controllers\RaBillController::class, 'paymentRelease'])->name('expenses.ra-bills.payment-release');
    Route::post('/expenses/ra-bills/payment-release/export-pdf', [\App\Http\Controllers\RaBillController::class, 'exportPaymentReleasePdf'])->name('expenses.ra-bills.payment-release.export-pdf');
    Route::get('/expenses/ra-bills/ledger', [\App\Http\Controllers\RaBillController::class, 'ledger'])->name('expenses.ra-bills.ledger');
    Route::post('/expenses/ra-bills/ledger/export-pdf', [\App\Http\Controllers\RaBillController::class, 'exportLedgerPdf'])->name('expenses.ra-bills.ledger.export-pdf');
    Route::post('/expenses/ra-bills', [\App\Http\Controllers\RaBillController::class, 'store'])->name('expenses.ra-bills.store');
    Route::post('/expenses/ra-bills/contractors', [\App\Http\Controllers\RaBillController::class, 'storeContractor'])->name('expenses.ra-bills.contractor.store');
    Route::match(['put', 'post'], '/expenses/ra-bills/{id}/verify', [\App\Http\Controllers\RaBillController::class, 'verify'])->name('expenses.ra-bills.verify');
    Route::match(['put', 'post'], '/expenses/ra-bills/{id}/disburse', [\App\Http\Controllers\RaBillController::class, 'disburse'])->name('expenses.ra-bills.disburse');
    Route::delete('/expenses/ra-bills/{id}', [\App\Http\Controllers\RaBillController::class, 'destroy'])->name('expenses.ra-bills.destroy');

    // Contractor Master Module
    Route::get('/contractors', [\App\Http\Controllers\SupplierController::class, 'index'])->name('contractors.index');
    Route::post('/contractors', [\App\Http\Controllers\SupplierController::class, 'store'])->name('contractors.store');
    Route::match(['put', 'post'], '/contractors/{supplier}', [\App\Http\Controllers\SupplierController::class, 'update'])->name('contractors.update');
    Route::match(['get', 'post'], '/contractors/{supplier}/toggle-status', [\App\Http\Controllers\SupplierController::class, 'toggleStatus'])->name('contractors.toggle-status');
    Route::match(['get', 'post', 'delete'], '/contractors/{supplier}', [\App\Http\Controllers\SupplierController::class, 'destroy'])->name('contractors.destroy');

    // Legacy fallback redirect for /suppliers
    Route::get('/suppliers', function () {
        return redirect()->route('contractors.index');
    })->name('suppliers.index');

    // Employee Master Module
    Route::get('/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [\App\Http\Controllers\EmployeeController::class, 'show'])->name('employees.show');
    Route::match(['put', 'post'], '/employees/{employee}/update', [\App\Http\Controllers\EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/status', [\App\Http\Controllers\EmployeeController::class, 'updateStatus'])->name('employees.status');
    Route::post('/employees/{employee}/photo', [\App\Http\Controllers\EmployeeController::class, 'updatePhoto'])->name('employees.photo');
    Route::match(['get', 'post', 'delete'], '/employees/{employee}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroy'])->name('employees.destroy');

    Route::post('/employees/{employee}/experiences', [\App\Http\Controllers\EmployeeController::class, 'storeExperience'])->name('employees.experiences.store');
    Route::post('/employees/{employee}/experiences/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyExperience'])->name('employees.experiences.destroy');
    Route::post('/employees/{employee}/attendances', [\App\Http\Controllers\EmployeeController::class, 'storeAttendance'])->name('employees.attendances.store');
    Route::post('/employees/{employee}/attendances/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyAttendance'])->name('employees.attendances.destroy');
    Route::post('/employees/{employee}/overtimes', [\App\Http\Controllers\EmployeeController::class, 'storeOvertime'])->name('employees.overtimes.store');
    Route::post('/employees/{employee}/overtimes/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyOvertime'])->name('employees.overtimes.destroy');
    Route::post('/employees/{employee}/leaves', [\App\Http\Controllers\EmployeeController::class, 'storeLeave'])->name('employees.leaves.store');
    Route::post('/employees/{employee}/leaves/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyLeave'])->name('employees.leaves.destroy');
    Route::post('/employees/{employee}/leave-quota', [\App\Http\Controllers\EmployeeController::class, 'storeLeaveQuota'])->name('employees.leave-quota.store');
    Route::post('/employees/{employee}/leave-quota/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyLeaveQuota'])->name('employees.leave-quota.destroy');
    Route::post('/employees/{employee}/payrolls', [\App\Http\Controllers\EmployeeController::class, 'storePayroll'])->name('employees.payrolls.store');
    Route::post('/employees/{employee}/payrolls/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyPayroll'])->name('employees.payrolls.destroy');
    Route::post('/employees/{employee}/documents', [\App\Http\Controllers\EmployeeController::class, 'storeDocument'])->name('employees.documents.store');
    Route::post('/employees/{employee}/documents/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyDocument'])->name('employees.documents.destroy');
    Route::post('/employees/{employee}/assets', [\App\Http\Controllers\EmployeeController::class, 'storeAsset'])->name('employees.assets.store');
    Route::post('/employees/{employee}/assets/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyAsset'])->name('employees.assets.destroy');
    Route::post('/employees/{employee}/emergency-contacts', [\App\Http\Controllers\EmployeeController::class, 'storeEmergencyContact'])->name('employees.emergency.store');
    Route::post('/employees/{employee}/emergency-contacts/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroyEmergencyContact'])->name('employees.emergency.destroy');
    Route::post('/employees/{employee}/link-user', [\App\Http\Controllers\EmployeeController::class, 'linkUser'])->name('employees.link-user');
    Route::post('/employees/{employee}/salary-structure', [\App\Http\Controllers\EmployeeController::class, 'updateSalaryStructure'])->name('employees.salary-structure.update');
    Route::post('/employees/{employee}/bank-details', [\App\Http\Controllers\EmployeeController::class, 'updateBankDetails'])->name('employees.bank.update');
    Route::post('/employees/{employee}/salary-components', [\App\Http\Controllers\EmployeeController::class, 'storeSalaryComponent'])->name('employees.salary-components.store');
    Route::post('/employees/{employee}/salary-components/{item}/update', [\App\Http\Controllers\EmployeeController::class, 'updateSalaryComponent'])->name('employees.salary-components.update');
    Route::post('/employees/{employee}/salary-components/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroySalaryComponent'])->name('employees.salary-components.destroy');
    Route::post('/employees/{employee}/salary-revisions', [\App\Http\Controllers\EmployeeController::class, 'storeSalaryRevision'])->name('employees.salary-revisions.store');
    Route::post('/employees/{employee}/salary-revisions/{item}/delete', [\App\Http\Controllers\EmployeeController::class, 'destroySalaryRevision'])->name('employees.salary-revisions.destroy');

    // Unit Assignment to Marketing Staff
    Route::get('/marketing-unit-assignments', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'index'])->name('marketing-unit-assignments.index');
    Route::post('/marketing-unit-assignments', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'store'])->name('marketing-unit-assignments.store');
    Route::match(['put', 'post'], '/marketing-unit-assignments/{assignment}/update', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'update'])->name('marketing-unit-assignments.update');
    Route::match(['post', 'delete'], '/marketing-unit-assignments/{assignment}/delete', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'destroy'])->name('marketing-unit-assignments.destroy');
    Route::get('/staff-commission-report', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'commissionReport'])->name('staff-commission-report.index');
    Route::match(['get', 'post'], '/staff-commission-report/export-pdf', [\App\Http\Controllers\MarketingUnitAssignmentController::class, 'exportCommissionReportPdf'])->name('staff-commission-report.export-pdf');

    // Payroll Module (Financial Period, Leave Quota, Salary Head, Salary, Salary Report, Components)
    Route::prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/financial-period', [\App\Http\Controllers\PayrollController::class, 'financialPeriodIndex'])->name('financial-period.index');
        Route::post('/financial-period', [\App\Http\Controllers\PayrollController::class, 'storeFinancialPeriod'])->name('financial-period.store');
        Route::post('/financial-period/{id}/update', [\App\Http\Controllers\PayrollController::class, 'updateFinancialPeriod'])->name('financial-period.update');
        Route::post('/financial-period/{id}/delete', [\App\Http\Controllers\PayrollController::class, 'destroyFinancialPeriod'])->name('financial-period.destroy');

        Route::get('/leave-quota', [\App\Http\Controllers\PayrollController::class, 'leaveQuotaIndex'])->name('leave-quota.index');
        Route::post('/leave-quota/save', [\App\Http\Controllers\PayrollController::class, 'saveLeaveQuotas'])->name('leave-quota.save');
        Route::post('/leave-quota', [\App\Http\Controllers\PayrollController::class, 'storeLeaveQuota'])->name('leave-quota.store');
        Route::post('/leave-quota/{id}/update', [\App\Http\Controllers\PayrollController::class, 'updateLeaveQuota'])->name('leave-quota.update');
        Route::post('/leave-quota/{id}/delete', [\App\Http\Controllers\PayrollController::class, 'destroyLeaveQuota'])->name('leave-quota.destroy');

        Route::get('/salary-head', [\App\Http\Controllers\PayrollController::class, 'salaryHeadIndex'])->name('salary-head.index');
        Route::post('/salary-head', [\App\Http\Controllers\PayrollController::class, 'storeSalaryHead'])->name('salary-head.store');
        Route::post('/salary-head/{id}/update', [\App\Http\Controllers\PayrollController::class, 'updateSalaryHead'])->name('salary-head.update');
        Route::post('/salary-head/{id}/delete', [\App\Http\Controllers\PayrollController::class, 'destroySalaryHead'])->name('salary-head.destroy');

        Route::get('/salary', [\App\Http\Controllers\PayrollController::class, 'salaryIndex'])->name('salary.index');
        Route::get('/salary/eligible-commissions', [\App\Http\Controllers\PayrollController::class, 'eligibleCommissions'])->name('salary.eligible-commissions');
        Route::post('/salary', [\App\Http\Controllers\PayrollController::class, 'storeSalary'])->name('salary.store');
        Route::post('/salary/generate', [\App\Http\Controllers\PayrollController::class, 'generateSalaries'])->name('salary.generate');
        Route::post('/salary/{id}/update', [\App\Http\Controllers\PayrollController::class, 'updateSalary'])->name('salary.update');
        Route::post('/salary/{id}/pay', [\App\Http\Controllers\PayrollController::class, 'paySalary'])->name('salary.pay');
        Route::post('/salary/{id}/delete', [\App\Http\Controllers\PayrollController::class, 'destroySalary'])->name('salary.destroy');

        Route::get('/salary-report', [\App\Http\Controllers\PayrollController::class, 'salaryReportIndex'])->name('salary-report.index');
        Route::get('/salary-report/export', [\App\Http\Controllers\PayrollController::class, 'exportSalaryReportCsv'])->name('salary-report.export');

        Route::get('/components', [\App\Http\Controllers\PayrollController::class, 'componentsIndex'])->name('components.index');
        Route::post('/components', [\App\Http\Controllers\PayrollController::class, 'storeComponent'])->name('components.store');
        Route::post('/components/{id}/update', [\App\Http\Controllers\PayrollController::class, 'updateComponent'])->name('components.update');
        Route::post('/components/{id}/delete', [\App\Http\Controllers\PayrollController::class, 'destroyComponent'])->name('components.destroy');
    });

    // Office & Admin Expenses Module
    Route::prefix('office-admin-expenses')->name('office-admin-expenses.')->group(function () {
        Route::get('/', [\App\Http\Controllers\OfficeAdminExpenseController::class, 'index'])->name('index');
        Route::get('/export', [\App\Http\Controllers\OfficeAdminExpenseController::class, 'exportExcel'])->name('export');
        Route::post('/', [\App\Http\Controllers\OfficeAdminExpenseController::class, 'store'])->name('store');
        Route::post('/{id}/pay', [\App\Http\Controllers\OfficeAdminExpenseController::class, 'pay'])->name('pay');
        Route::post('/{id}/delete', [\App\Http\Controllers\OfficeAdminExpenseController::class, 'destroy'])->name('destroy');
    });
    Route::redirect('/office-rent', '/office-admin-expenses');

    // Office Expense Category Master Module
    Route::get('/office-expense-categories', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'index'])->name('office-expense-categories.index');
    Route::post('/office-expense-categories', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'store'])->name('office-expense-categories.store');
    Route::match(['put', 'post'], '/office-expense-categories/{officeExpenseCategory}', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'update'])->name('office-expense-categories.update');
    Route::match(['put', 'post'], '/office-expense-categories/{officeExpenseCategory}/update', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'update'])->name('office-expense-categories.update.post');
    Route::post('/office-expense-categories/{officeExpenseCategory}/toggle-status', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'toggleStatus'])->name('office-expense-categories.toggle-status');
    Route::delete('/office-expense-categories/{officeExpenseCategory}', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'destroy'])->name('office-expense-categories.destroy');
    Route::match(['post', 'delete'], '/office-expense-categories/{officeExpenseCategory}/delete', [\App\Http\Controllers\OfficeExpenseCategoryController::class, 'destroy'])->name('office-expense-categories.destroy.post');

    // Office Location Master Module
    Route::get('/office-locations', [\App\Http\Controllers\OfficeLocationController::class, 'index'])->name('office-locations.index');
    Route::post('/office-locations', [\App\Http\Controllers\OfficeLocationController::class, 'store'])->name('office-locations.store');
    Route::match(['put', 'post'], '/office-locations/{officeLocation}', [\App\Http\Controllers\OfficeLocationController::class, 'update'])->name('office-locations.update');
    Route::match(['put', 'post'], '/office-locations/{officeLocation}/update', [\App\Http\Controllers\OfficeLocationController::class, 'update'])->name('office-locations.update.post');
    Route::post('/office-locations/{officeLocation}/toggle-status', [\App\Http\Controllers\OfficeLocationController::class, 'toggleStatus'])->name('office-locations.toggle-status');
    Route::delete('/office-locations/{officeLocation}', [\App\Http\Controllers\OfficeLocationController::class, 'destroy'])->name('office-locations.destroy');
    Route::match(['post', 'delete'], '/office-locations/{officeLocation}/delete', [\App\Http\Controllers\OfficeLocationController::class, 'destroy'])->name('office-locations.destroy.post');

    // Vouchers & Core Accounting Engine
    Route::get('/vouchers/approvals', [\App\Http\Controllers\VoucherController::class, 'approvalsIndex'])->name('vouchers.approvals');
    Route::post('/vouchers/{id}/approve', [\App\Http\Controllers\VoucherController::class, 'approveVoucher'])->name('vouchers.approve');
    Route::get('/vouchers/source-details', [\App\Http\Controllers\VoucherController::class, 'fetchSourceDetails'])->name('vouchers.source.details');
    Route::get('/vouchers/project/{projectId}/units', [\App\Http\Controllers\VoucherController::class, 'getProjectUnits'])->name('vouchers.project.units');
    Route::get('/vouchers/receipt', [\App\Http\Controllers\VoucherController::class, 'createReceipt'])->name('vouchers.receipt.create');
    Route::post('/vouchers/receipt', [\App\Http\Controllers\VoucherController::class, 'storeReceipt'])->name('vouchers.receipt.store');
    Route::get('/vouchers/receipt/{id}/posted', [\App\Http\Controllers\VoucherController::class, 'receiptPosted'])->name('vouchers.receipt.posted');
    Route::get('/receipts/allocated-to-others', [\App\Http\Controllers\VoucherController::class, 'allocatedReceipts'])->name('receipts.allocated-to-others');
    Route::get('/receipts/allocate-to-others', [\App\Http\Controllers\VoucherController::class, 'allocateToOthersWorkspace'])->name('receipts.allocate-to-others');
    Route::post('/receipts/allocate-to-others', [\App\Http\Controllers\VoucherController::class, 'storeAllocateToOthers'])->name('receipts.allocate-to-others.store');
    Route::get('/receipts/allocate-to-others/{id}/posted', [\App\Http\Controllers\VoucherController::class, 'allocateToOthersPosted'])->name('receipts.allocate-to-others.posted');
    Route::get('/api/receipt/targets', [\App\Http\Controllers\VoucherController::class, 'receiptTargets'])->name('api.receipt.targets');
    Route::get('/api/receipt/{id}/detail', [\App\Http\Controllers\VoucherController::class, 'receiptDetail'])->name('api.receipt.detail');
    Route::get('/api/receipts/unallocated', [\App\Http\Controllers\VoucherController::class, 'unallocatedReceipts'])->name('api.receipts.unallocated');
    Route::get('/vouchers/payment', [\App\Http\Controllers\VoucherController::class, 'createPayment'])->name('vouchers.payment.create');
    Route::post('/vouchers/payment', [\App\Http\Controllers\VoucherController::class, 'storePayment'])->name('vouchers.payment.store');
    Route::get('/vouchers/contra', [\App\Http\Controllers\VoucherController::class, 'createContra'])->name('vouchers.contra.create');
    Route::post('/vouchers/contra', [\App\Http\Controllers\VoucherController::class, 'storeContra'])->name('vouchers.contra.store');
    Route::get('/vouchers/contra/export-excel', [\App\Http\Controllers\VoucherController::class, 'exportContraExcel'])->name('vouchers.contra.export');
    Route::match(['get', 'post'], '/vouchers/contra/export-pdf', [\App\Http\Controllers\VoucherController::class, 'exportContraPdf'])->name('vouchers.contra.export-pdf');
    Route::get('/vouchers/journal', [\App\Http\Controllers\VoucherController::class, 'createJournal'])->name('vouchers.journal.create');
    Route::post('/vouchers/journal', [\App\Http\Controllers\VoucherController::class, 'storeJournal'])->name('vouchers.journal.store');
    Route::get('/vouchers/sales-purchase', [\App\Http\Controllers\VoucherController::class, 'createSalesPurchase'])->name('vouchers.sales-purchase.create');
    Route::post('/vouchers/sales-purchase', [\App\Http\Controllers\VoucherController::class, 'storeSalesPurchase'])->name('vouchers.sales-purchase.store');
    Route::get('/vouchers/ledger-directory', [\App\Http\Controllers\VoucherController::class, 'ledgerIndex'])->name('vouchers.ledger.index');
    Route::get('/vouchers/cash-book', [\App\Http\Controllers\VoucherController::class, 'cashBook'])->name('vouchers.cash-book');
    Route::get('/vouchers/bank-book', [\App\Http\Controllers\VoucherController::class, 'bankBook'])->name('vouchers.bank-book');
    Route::get('/vouchers/entity-ledger', [\App\Http\Controllers\VoucherController::class, 'entityLedger'])->name('vouchers.entity-ledger');
    // Payment Mode Master Module
    Route::get('/payment-modes', [\App\Http\Controllers\PaymentModeController::class, 'index'])->name('payment-modes.index');
    Route::post('/payment-modes', [\App\Http\Controllers\PaymentModeController::class, 'store'])->name('payment-modes.store');
    Route::post('/payment-modes/{id}/update', [\App\Http\Controllers\PaymentModeController::class, 'update'])->name('payment-modes.update');
    Route::post('/payment-modes/{id}/delete', [\App\Http\Controllers\PaymentModeController::class, 'destroy'])->name('payment-modes.destroy');
    Route::post('/payment-modes/{id}/toggle-status', [\App\Http\Controllers\PaymentModeController::class, 'toggleStatus'])->name('payment-modes.toggle-status');
    // Cheque Status Master Module
    Route::resource('cheque-statuses', \App\Http\Controllers\ChequeStatusController::class)->except(['create', 'show', 'edit']);

    // Cheque Receipt Entry
    Route::get('/cheque-receipt-entry', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'index'])->name('cheque-receipt-entry.index');
    Route::get('/cheque-receipt-entry/export-pdf', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'exportPdf'])->name('cheque-receipt-entry.export_pdf');
    Route::post('/cheque-receipt-entry', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'store'])->name('cheque-receipt-entry.store');
    Route::post('/cheque-receipt-entry/{id}/realize', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'realize'])->name('cheque-receipt-entry.realize');
    Route::post('/cheque-receipt-entry/{id}/bounced', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'markBounced'])->name('cheque-receipt-entry.bounced');
    Route::post('/cheque-receipt-entry/{id}/reinitialize', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'reinitialize'])->name('cheque-receipt-entry.reinitialize');
    Route::post('/cheque-receipt-entry/{id}/advance-status', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'advanceStatus'])->name('cheque-receipt-entry.advance-status');
    Route::delete('/cheque-receipt-entry/{id}', [\App\Http\Controllers\ChequeReceiptEntryController::class, 'destroy'])->name('cheque-receipt-entry.destroy');

    Route::get('/receipt-management', [\App\Http\Controllers\ReceiptManagementController::class, 'index'])->name('receipt-management.index');
    Route::post('/receipt-management', [\App\Http\Controllers\ReceiptManagementController::class, 'store'])->name('receipt-management.store');
    Route::post('/receipt-management/bulk-assign-bank', [\App\Http\Controllers\ReceiptManagementController::class, 'assignBankBulk'])->name('receipt-management.assign-bank-bulk');
    Route::post('/receipt-management/{id}/assign-bank', [\App\Http\Controllers\ReceiptManagementController::class, 'assignBank'])->name('receipt-management.assign-bank');
    Route::delete('/receipt-management/{id}', [\App\Http\Controllers\ReceiptManagementController::class, 'destroy'])->name('receipt-management.destroy');

    // Cheque Realization Workflow (Steps 5.2 – 5.4)
    Route::get('/receipt-management/realization-queue', [\App\Http\Controllers\ReceiptManagementController::class, 'realizationQueue'])->name('receipt-management.realization-queue');
    Route::post('/receipt-management/{id}/realize', [\App\Http\Controllers\ReceiptManagementController::class, 'realize'])->name('receipt-management.realize');
    Route::post('/receipt-management/{id}/bounced', [\App\Http\Controllers\ReceiptManagementController::class, 'markBounced'])->name('receipt-management.bounced');
    Route::post('/receipt-management/{id}/reinitialize', [\App\Http\Controllers\ReceiptManagementController::class, 'reinitialize'])->name('receipt-management.reinitialize');
    Route::post('/receipt-management/{id}/advance-status', [\App\Http\Controllers\ReceiptManagementController::class, 'advanceStatus'])->name('receipt-management.advance-status');

    // Treasury Disbursement & Payment Voucher (Steps 5.5 – 5.6)
    Route::get('/vouchers/treasury-payment', [\App\Http\Controllers\VoucherController::class, 'treasuryPaymentIndex'])->name('vouchers.treasury-payment.index');
    Route::post('/vouchers/treasury-payment', [\App\Http\Controllers\VoucherController::class, 'treasuryPayment'])->name('vouchers.treasury-payment');
    Route::get('/vouchers/{id}/payment-voucher-print', [\App\Http\Controllers\VoucherController::class, 'printPaymentVoucher'])->name('vouchers.payment-voucher-print');

    Route::get('/treasury/dashboard', [\App\Http\Controllers\TreasuryController::class, 'dashboard'])->name('treasury.dashboard');
    Route::post('/treasury/export-pdf', [\App\Http\Controllers\TreasuryController::class, 'exportPdf'])->name('treasury.export-pdf');
    Route::get('/treasury/report', [\App\Http\Controllers\TreasuryController::class, 'report'])->name('treasury.report');
    Route::post('/treasury/report/export-pdf', [\App\Http\Controllers\TreasuryController::class, 'exportReportPdf'])->name('treasury.report.export-pdf');
    
    // Outward Payments Workflow (Screens 5.5 - 5.6)
    Route::get('/outward-payments/create', [\App\Http\Controllers\OutwardPaymentController::class, 'create'])->name('outward-payments.create');
    Route::post('/outward-payments', [\App\Http\Controllers\OutwardPaymentController::class, 'store'])->name('outward-payments.store');
    Route::get('/outward-payments/voucher', [\App\Http\Controllers\OutwardPaymentController::class, 'voucher'])->name('outward-payments.voucher');
    
    // Cheque Realization Workflow (Steps 5.2 – 5.4)
    Route::get('/cheque-realization/queue', [\App\Http\Controllers\ChequeRealizationController::class, 'realizationQueue'])->name('cheque-realization.queue');
    Route::get('/cheque-realization/realized', [\App\Http\Controllers\ChequeRealizationController::class, 'realizedReceipts'])->name('cheque-realization.realized');
    Route::get('/cheque-realization/export-pdf', [\App\Http\Controllers\ChequeRealizationController::class, 'exportPdf'])->name('cheque-realization.export_pdf');
    Route::get('/cheque-realization/{id}/process', [\App\Http\Controllers\ChequeRealizationController::class, 'showRealizationProcess'])->name('cheque-realization.process');
    Route::post('/cheque-realization/{id}/realize', [\App\Http\Controllers\ChequeRealizationController::class, 'realize'])->name('cheque-realization.realize');
    Route::post('/cheque-realization/{id}/bounced', [\App\Http\Controllers\ChequeRealizationController::class, 'markBounced'])->name('cheque-realization.bounced');
    Route::post('/cheque-realization/{id}/advance-status', [\App\Http\Controllers\ChequeRealizationController::class, 'advanceStatus'])->name('cheque-realization.advance-status');
    Route::post('/cheque-realization/{id}/replace', [\App\Http\Controllers\ChequeRealizationController::class, 'replaceInstrument'])->name('cheque-realization.replace');
    
    // Cancellation Charges & Additional Work
    Route::get('/cancellation-additional-work', [\App\Http\Controllers\CancellationAdditionalWorkController::class, 'index'])->name('cancellation-additional-work.index');
    Route::get('/cancellation-additional-work/export-pdf', [\App\Http\Controllers\CancellationAdditionalWorkController::class, 'exportPdf'])->name('cancellation-additional-work.export_pdf');

    // Petty Cash Module
    Route::get('/petty-cash/daily-site-expenses', [\App\Http\Controllers\PettyCashController::class, 'dailySiteExpenses'])->name('petty-cash.daily-site-expenses');
    Route::match(['get', 'post'], '/petty-cash/daily-site-expenses/export-pdf', [\App\Http\Controllers\PettyCashController::class, 'exportDailySiteExpensesPdf'])->name('petty-cash.daily-site-expenses.export-pdf');
    Route::post('/petty-cash/daily-site-expenses', [\App\Http\Controllers\PettyCashController::class, 'storeExpense'])->name('petty-cash.store-expense');
    Route::post('/petty-cash/daily-site-expenses/{id}', [\App\Http\Controllers\PettyCashController::class, 'updateExpense'])->name('petty-cash.update-expense');
    Route::put('/petty-cash/daily-site-expenses/{id}', [\App\Http\Controllers\PettyCashController::class, 'updateExpense']);
    Route::get('/petty-cash/balance-register', [\App\Http\Controllers\PettyCashController::class, 'balanceRegister'])->name('petty-cash.balance-register');
    Route::get('/petty-cash/balance-register/export-pdf', [\App\Http\Controllers\PettyCashController::class, 'exportBalanceRegisterPdf'])->name('petty-cash.balance-register.export-pdf');
    Route::get('/petty-cash/contra-withdrawal', [\App\Http\Controllers\PettyCashController::class, 'contraWithdrawal'])->name('petty-cash.contra-withdrawal');
    Route::post('/petty-cash/contra-withdrawal', [\App\Http\Controllers\PettyCashController::class, 'storeContraWithdrawal'])->name('petty-cash.store-contra-withdrawal');
    Route::get('/petty-cash/export', [\App\Http\Controllers\PettyCashController::class, 'export'])->name('petty-cash.export');
    Route::get('/petty-cash/transactions/{transaction}', [\App\Http\Controllers\PettyCashController::class, 'transactionDetails'])->name('petty-cash.transactions.details');

    // Document Management System (DMS)
    Route::prefix('dms')->name('dms.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DocumentController::class, 'index'])->name('index');
        Route::post('/store', [\App\Http\Controllers\DocumentController::class, 'store'])->name('store');
        Route::get('/{id}/download', [\App\Http\Controllers\DocumentController::class, 'download'])->name('download');
        Route::get('/{id}/preview', [\App\Http\Controllers\DocumentController::class, 'preview'])->name('preview');
        Route::post('/{id}/archive', [\App\Http\Controllers\DocumentController::class, 'archive'])->name('archive');
        Route::post('/{id}/unarchive', [\App\Http\Controllers\DocumentController::class, 'unarchive'])->name('unarchive');
        Route::delete('/{id}/delete', [\App\Http\Controllers\DocumentController::class, 'destroy'])->name('destroy');
        Route::resource('categories', \App\Http\Controllers\DmsCategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('document-types', \App\Http\Controllers\DmsDocumentTypeController::class)->except(['create', 'show', 'edit']);
    });

    // Standalone Bank Loan Disbursals
    Route::get('/loan-disbursals', [\App\Http\Controllers\LoanDisbursalController::class, 'index'])->name('loan-disbursals.index');
    Route::post('/loan-disbursals', [\App\Http\Controllers\LoanDisbursalController::class, 'store'])->name('loan-disbursals.store');
    Route::put('/loan-disbursals/{disbursal}', [\App\Http\Controllers\LoanDisbursalController::class, 'update'])->name('loan-disbursals.update');
    Route::delete('/loan-disbursals/{disbursal}', [\App\Http\Controllers\LoanDisbursalController::class, 'destroy'])->name('loan-disbursals.destroy');
    Route::post('/loan-disbursals/{disbursal}/post', [\App\Http\Controllers\LoanDisbursalController::class, 'post'])->name('loan-disbursals.post');
    Route::post('/loan-disbursals/{disbursal}/cancel', [\App\Http\Controllers\LoanDisbursalController::class, 'cancel'])->name('loan-disbursals.cancel');
    // Site Expenses Module
    Route::get('/site-expenses', [SiteExpenseController::class, 'index'])->name('site-expenses.index');
    Route::get('/expenses/site-expenses', [SiteExpenseController::class, 'index']);
    Route::match(['get', 'post'], '/site-expenses/export-pdf', [SiteExpenseController::class, 'exportPdf'])->name('site-expenses.export-pdf');
    Route::get('/site-expenses/workflow', [SiteExpenseController::class, 'workflow'])->name('site-expenses.workflow');
    Route::get('/site-expenses/create', [SiteExpenseController::class, 'create'])->name('site-expenses.create');
    Route::post('/site-expenses', [SiteExpenseController::class, 'store'])->name('site-expenses.store');
    Route::get('/site-expenses/{siteExpense}', [SiteExpenseController::class, 'show'])->name('site-expenses.show');
    Route::post('/site-expenses/{siteExpense}/approve', [SiteExpenseController::class, 'approve'])->name('site-expenses.approve');
    Route::post('/site-expenses/{siteExpense}/reject', [SiteExpenseController::class, 'reject'])->name('site-expenses.reject');
    Route::delete('/site-expenses/{siteExpense}', [SiteExpenseController::class, 'destroy'])->name('site-expenses.destroy');
});

require __DIR__ . '/auth.php';

