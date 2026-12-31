<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DbaMonitoringController;
use App\Http\Controllers\HrReportController;
use App\Http\Controllers\ReportAccountingController;
use App\Http\Controllers\ReportBudgetController;
use App\Http\Controllers\ReportCfiController;
use App\Http\Controllers\SalesApprovalController;
use App\Http\Controllers\SalesMarketingController;
use App\Http\Controllers\UserManualController;
use Illuminate\Support\Facades\Route;

// Login
Route::get('/', [AuthController::class, 'index'])->name('login');
Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/login', [AuthController::class, 'authenticate'])
    ->middleware('throttle:10,1')
    ->name('auth.authenticate');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Dashboard + Isian
Route::middleware('custom.auth')->group(function () {
    Route::match(['get', 'post'], '/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Accounting
    Route::get('/report/accounting-upload-journal', [ReportAccountingController::class, 'accountingUploadJournal'])
        ->name('report.accounting.accounting-upload-journal');
    Route::get('/report/report-ledger-balance-sheet', [ReportAccountingController::class, 'reportLedgerBalanceSheet'])
        ->name('report.accounting.report-ledger-balance-sheet');
    Route::get('/report/balance-sheet-mtd', [ReportAccountingController::class, 'balanceSheetMtd'])
        ->name('report.accounting.balance-sheet-mtd');
    Route::get('/report/balance-sheet-v2', [ReportAccountingController::class, 'balanceSheetV2'])
        ->name('report.accounting.balance-sheet-v2');
    Route::get('/report/income-statement-mtd', [ReportAccountingController::class, 'incomeStatementMtd'])
        ->name('report.accounting.income-statement-mtd');
    Route::get('/report/income-statement', [ReportAccountingController::class, 'incomeStatement'])
        ->name('report.accounting.income-statement');
    Route::get('/report/income-statement-by-category', [ReportAccountingController::class, 'incomeStatementByCategory'])
        ->name('report.accounting.income-statement-by-category');
    Route::get('/report/income-statement-by-category/branches', [ReportAccountingController::class, 'incomeStatementBranches'])
        ->name('report.accounting.income-statement-by-category.branches');
    Route::get('/report/income-statement-by-category-ytd', [ReportAccountingController::class, 'incomeStatementByCategoryYtd'])
        ->name('report.accounting.income-statement-by-category-ytd');

    // CFI Report
    Route::get('/report/Report-CFI', [ReportCfiController::class, 'index'])
        ->name('report.cfi');
    Route::post('/report/Report-CFI/export-detail', [ReportCfiController::class, 'exportDetail'])
        ->name('report.cfi.export-detail');
    Route::post('/report/Report-CFI/export-etm-detail', [ReportCfiController::class, 'exportEtmDetail'])
        ->name('report.cfi.export-etm-detail');

    // Budget
    Route::get('/report/dashboard-cfi', [ReportBudgetController::class, 'dashboardCfi'])
        ->name('report.budget.dashboard-cfi');
    Route::get('/report/monitoring-growth-nasional', [ReportBudgetController::class, 'monitoringGrowthNasional'])
        ->name('report.budget.monitoring-growth-nasional');
    Route::get('/report/monitoring-growth-area', [ReportBudgetController::class, 'monitoringGrowthArea'])
        ->name('report.budget.monitoring-growth-area');
    Route::get('/report/monitoring-growth-branch', [ReportBudgetController::class, 'monitoringGrowthBranch'])
        ->name('report.budget.monitoring-growth-branch');
    Route::get('/report/report-budget-branch-Non-Alloc-2W-4W', [ReportBudgetController::class, 'branchNonAlloc2W4W'])
        ->name('report.budget.branch-non-alloc-2w-4w');
    Route::get('/report/report-budget-actual-monthly-2W-4W', [ReportBudgetController::class, 'budgetActualMonthly2W4W'])
        ->name('report.budget.actual-monthly-2w-4w');
    Route::get('/report/report-budget-NonAlloc-Yearly-2W-4W', [ReportBudgetController::class, 'budgetNonAllocYearly2W4W'])
        ->name('report.budget.nonalloc-yearly-2w-4w');
    Route::get('/report/report-budget-actual-yearly-2W-4W', [ReportBudgetController::class, 'budgetActualYearly2W4W'])
        ->name('report.budget.actual-yearly-2w-4w');
    Route::get('/report/report-budget-actual-monthly', [ReportBudgetController::class, 'budgetActualMonthly'])
        ->name('report.budget.actual-monthly');
    Route::get('/report/report-budget-actual-yearly', [ReportBudgetController::class, 'budgetActualYearly'])
        ->name('report.budget.actual-yearly');
    Route::get('/report/report-budget-branch-Non-Alloc', [ReportBudgetController::class, 'budgetBranchNonAlloc'])
        ->name('report.budget.branch-non-alloc');
    Route::get('/report/report-budget-branch-Non-Alloc-Yearly', [ReportBudgetController::class, 'budgetBranchNonAllocYearly'])
        ->name('report.budget.branch-non-alloc-yearly');
    Route::get('/report/report-budgetHO-actual-monthly', [ReportBudgetController::class, 'budgetHoActualMonthly'])
        ->name('report.budget.ho-actual-monthly');
    Route::get('/report/report-budgetHO-actual-yearly', [ReportBudgetController::class, 'budgetHoActualYearly'])
        ->name('report.budget.ho-actual-yearly');
    Route::get('/report/report-budget-actual-control-monthly-allbranch', [ReportBudgetController::class, 'budgetActualControlMonthlyAllBranch'])
        ->name('report.budget.actual-control-monthly-allbranch');
    Route::get('/report/report-budget-actual-control-yearly-allbranch', [ReportBudgetController::class, 'budgetActualControlYearlyAllBranch'])
        ->name('report.budget.actual-control-yearly-allbranch');

    // Sales & Marketing
    Route::get('/report/download-excel-sales-detail', [SalesMarketingController::class, 'downloadExcelSalesDetail'])
        ->name('report.salesmarketing.download-excel-sales-detail');
    Route::post('/report/download-excel-sales-detail', [SalesMarketingController::class, 'exportSalesDetail'])
        ->name('report.sales.sales-detail.export');
    Route::get('/report/sales-apv-by-area', [SalesApprovalController::class, 'salesApvByArea'])
        ->name('report.salesmarketing.apv-by-area');
    Route::get('/report/sales-apv-by-area/areas', [SalesApprovalController::class, 'salesApvByAreaOptions'])
        ->name('report.salesmarketing.apv-by-area.areas');
    Route::get('/report/sales-apv-by-branch', [SalesApprovalController::class, 'salesApvByBranch'])
        ->name('report.salesmarketing.apv-by-branch');
    Route::get('/report/sales-apv-by-branch/options', [SalesApprovalController::class, 'salesApvByBranchOptions'])
        ->name('report.salesmarketing.apv-by-branch.options');
    Route::get('/report/sales-apv-by-product', [SalesApprovalController::class, 'salesApvByProduct'])
        ->name('report.salesmarketing.apv-by-product');
    Route::get('/report/sales-apv-by-product/options', [SalesApprovalController::class, 'salesApvByProductOptions'])
        ->name('report.salesmarketing.apv-by-product.options');
    Route::get('/report/download-excel-sales-detail-compare', [SalesMarketingController::class, 'downloadExcelSalesDetailCompare'])
        ->name('report.salesmarketing.download-excel-sales-detail-compare');
    Route::post('/report/download-excel-sales-detail-compare', [SalesMarketingController::class, 'exportSalesDetailCompare'])
        ->name('report.salesmarketing.download-excel-sales-detail-compare.export');
    Route::get('/report/download-excel-approval', [SalesMarketingController::class, 'downloadExcelApproval'])
        ->name('report.salesmarketing.download-excel-approval');
    Route::post('/report/download-excel-approval', [SalesMarketingController::class, 'exportApproval'])
        ->name('report.salesmarketing.download-excel-approval.export');
    Route::get('/report/download-excel-po-pending', [SalesMarketingController::class, 'downloadExcelPoPending'])
        ->name('report.salesmarketing.download-excel-po-pending');
    Route::post('/report/download-excel-po-pending', [SalesMarketingController::class, 'exportPoPending'])
        ->name('report.salesmarketing.download-excel-po-pending.export');
    Route::get('/report/download-excel-pic-dealer', [SalesMarketingController::class, 'downloadExcelPicDealer'])
        ->name('report.salesmarketing.download-excel-pic-dealer');
    Route::post('/report/download-excel-pic-dealer', [SalesMarketingController::class, 'exportPicDealer'])
        ->name('report.salesmarketing.download-excel-pic-dealer.export');

    // Collection
    Route::get('/report/daily-wo', [CollectionReportController::class, 'dailyWo'])
        ->name('report.collection.daily-wo');
    Route::get('/report/daily-wo/options', [CollectionReportController::class, 'dailyWoOptions'])
        ->name('report.collection.daily-wo.options');
    Route::get('/report/npf-summary', [CollectionReportController::class, 'npfSummary'])
        ->name('report.collection.npf-summary');
    Route::get('/report/npf-summary/options', [CollectionReportController::class, 'npfSummaryOptions'])
        ->name('report.collection.npf-summary.options');
    Route::get('/report/npf-detail', [CollectionReportController::class, 'npfDetail'])
        ->name('report.collection.npf-detail');
    Route::get('/report/npf-detail/options', [CollectionReportController::class, 'npfDetailOptions'])
        ->name('report.collection.npf-detail.options');
    Route::get('/report/collection-performance-branch', [CollectionReportController::class, 'collectionPerformanceBranch'])
        ->name('report.collection.performance-branch');
    Route::get('/report/collection-performance-branch/options', [CollectionReportController::class, 'collectionPerformanceBranchOptions'])
        ->name('report.collection.performance-branch.options');
    Route::get('/report/collection-performance-ho', [CollectionReportController::class, 'collectionPerformanceHo'])
        ->name('report.collection.performance-ho');
    Route::get('/report/collection-performance-ho/options', [CollectionReportController::class, 'collectionPerformanceHoOptions'])
        ->name('report.collection.performance-ho.options');
    Route::get('/report/monitoring-eod-olp', [DbaMonitoringController::class, 'monitoringEodOlp'])
        ->name('report.dba.monitoring-eod-olp');
    Route::get('/report/monitoring-olp-eom-eom', [DbaMonitoringController::class, 'monitoringOlpEomEom'])
        ->name('report.dba.monitoring-olp-eom-eom');
    Route::get('/report/report-score-card-area', [HrReportController::class, 'areaScoreCard'])
        ->name('report.hr.area-score-card');
    Route::get('/report/report-score-card-branch-detail', [HrReportController::class, 'branchDetailScoreCard'])
        ->name('report.hr.score-card-branch-detail');
    Route::get('/report/report-score-card-branch-national', [HrReportController::class, 'branchNationalScoreCard'])
        ->name('report.hr.score-card-branch-national');

    // User Manual
    Route::get('/report/guidelines-download', [UserManualController::class, 'guidelinesDownload'])
        ->name('report.user-manual.guidelines-download');
    Route::get('/report/guidelines-download/{filename}', [UserManualController::class, 'downloadGuideline'])
        ->name('report.user-manual.guidelines-download.download');
});
