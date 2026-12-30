<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportBudgetController extends Controller
{
    private bool $failed = false;

    // Dashboard CFI: label baris => prefix kolom (ditambah _MTD dan _YTD)
    private const DASHBOARD_CFI_ROWS = [
        '2W - NMC'           => '2W_NMC',
        '2W - UMC'           => '2W_UMC',
        '4W NEW CAR - PASS'  => 'NEW_4W_PASS',
        '4W NEW CAR - COMM'  => 'NEW_4W_COMM',
        '4W DATUN - PASS'    => 'DATUN_4W_PASS',
        '4W DATUN - COMM'    => 'DATUN_4W_COMM',
        '4W USED CAR - PASS' => 'USED_4W_PASS',
        '4W USED CAR - COMM' => 'USED_4W_COMM',
        '4W EX ADP - PASS'   => 'EX_ADP_PASS',
        '4W EX ADP - COMM'   => 'EX_ADP_COMM',
        'OBM'                => 'OBM',
        '2W'                 => '2W',
        '4W'                 => '4W',
    ];

    public function dashboardCfi(Request $request)
    {
        $request->validate([
            'branch_name' => ['nullable', 'string', 'max:150'],
            'period'      => ['nullable', 'date_format:Y-m-d'],
        ]);

        $branches      = $this->rows('EXEC BUDGET_REPORT_2_MENU');
        $currentBranch = (string) $request->input('branch_name', 'NATIONAL');
        $currentPeriod = (string) $request->input('period', Carbon::now('Asia/Jakarta')->format('Y-m-d'));

        // Type diambil dari daftar branch di server, bukan dari input browser
        $match = collect($branches)->firstWhere('NAMA', $currentBranch);

        if ($match === null) {
            $currentBranch = 'NATIONAL';
            $currentType   = 'NATIONAL';
        } else {
            $currentType = (string) ($match['Type'] ?? '');
        }

        $dash = $this->rows(
            'EXEC BUDGET_REPORT_DASHBOARD_CFI_INFO ?, ?, ?',
            [$currentBranch, $currentType, $currentPeriod]
        )[0] ?? [];

        $iframeUrl = null;
        if ($request->filled('branch_name')) {
            $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
            $iframeUrl = $prefix . '/BI_REPORT_DEPLOY_new/FinnanceAccounting/DashboardCFI.aspx?' . http_build_query([
                'Month' => $currentPeriod,
                'Type'  => $currentType,
                'Name'  => $currentBranch,
            ]);
        }
        return view('module.budget.dashboard-cfi', [
            'branches'      => $branches,
            'currentBranch' => $currentBranch,
            'currentPeriod' => $currentPeriod,
            'dash'          => $dash,
            'rows'          => self::DASHBOARD_CFI_ROWS,
            'iframeUrl'     => $iframeUrl,
            'failed'        => $this->failed,
        ]);
    }
    public function monitoringGrowthNasional(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $now    = Carbon::now('Asia/Jakarta');
        $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
        $date   = (string) $request->input('date', $now->copy()->subDay()->format('Y-m-d'));

        return view('module.budget.monitoring-growth-nasional', [
            'date'      => $date,
            'maxDate'   => $now->format('Y-m-d'),
            'iframeUrl' => $prefix . '/BI_REPORT_DEPLOY_New/FinnanceAccounting/MonitoringGrowthBudgetActualNasional.aspx?'
                        . http_build_query(['MONTH' => $date]),
        ]);
    }
    public function monitoringGrowthArea(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'area' => ['nullable', 'string', 'max:100'],
        ]);

        $now  = Carbon::now('Asia/Jakarta');
        $date = (string) $request->input('date', $now->copy()->subDay()->format('Y-m-d'));
        $area = (string) $request->input('area', '');

        $areas = $this->rows('EXEC SP_LOV_GET_Area_filter_v4 ?, ?', [session('USER_ID_BI'), '%']);
        if (!collect($areas)->contains(fn ($a) => (string) $a['AreaVal'] === $area)) {
            $area = '';
        }
        $iframeUrl = null;
        if ($area !== '') {
            $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
            $iframeUrl = $prefix . '/BI_REPORT_DEPLOY_New/FinnanceAccounting/MonitoringGrowthBudgetActualArea.aspx?'
                    . http_build_query(['MONTH' => $date, 'AREA' => $area]);
        }

        return view('module.budget.monitoring-growth-area', [
            'areas'     => $areas,
            'date'      => $date,
            'area'      => $area,
            'maxDate'   => $now->format('Y-m-d'),
            'iframeUrl' => $iframeUrl,
            'failed'    => $this->failed,
        ]);
    }
    public function monitoringGrowthBranch(Request $request)
    {
        $request->validate([
            'date'   => ['nullable', 'date_format:Y-m-d'],
            'branch' => ['nullable', 'string', 'max:100'],
        ]);

        $now     = Carbon::now('Asia/Jakarta');
        $date    = (string) $request->input('date', $now->copy()->subDay()->format('Y-m-d'));
        $branches = $this->userBranches();
        $branch = (string) $request->input('branch', $branches[0]['ParameterValue'] ?? '');
        if (!collect($branches)->contains(fn ($b) => (string) $b['ParameterValue'] === $branch)) {
            $branch = '';
        }

        // Iframe hanya tampil setelah Search ditekan
        $iframeUrl = null;
        if ($request->filled('date') && $branch !== '') {
            $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
            $iframeUrl = $prefix . '/BI_REPORT_DEPLOY_New/FinnanceAccounting/MonitoringGrowthBudgetActualBranch.aspx?'
                    . http_build_query(['MONTH' => $date, 'CABANG' => $branch]);
        }

        return view('module.budget.monitoring-growth-branch', [
            'branches'  => $branches,
            'date'      => $date,
            'branch'    => $branch,
            'maxDate'   => $now->format('Y-m-d'),
            'iframeUrl' => $iframeUrl,
            'failed'    => $this->failed,
        ]);
    }
    public function branchNonAlloc2W4W(Request $request)
    {
        return $this->branchDatePage(
            $request,
            'report-budget-branch-non-alloc-2w-4w',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/RptBudgetBranchNonAlloc2W4W.aspx'
        );
    }
    public function budgetActualMonthly2W4W(Request $request)
    {
        return $this->branchDatePage(
            $request,
            'report-budget-actual-monthly-2w-4w',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetMonthly2W4W.aspx'
        );
    }
    public function budgetNonAllocYearly2W4W(Request $request)
    {
        return $this->branchDatePage(
            $request,
            'report-budget-nonalloc-yearly-2w-4w',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/RptBudgetBranchNonAllocYear2W4W.aspx'
        );
    }
    public function budgetActualYearly2W4W(Request $request)
    {
        return $this->branchDatePage(
            $request,
            'report-budget-actual-yearly-2w-4w',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetYearly2W4W.aspx'
        );
    }
    public function budgetActualMonthly(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budget-actual-monthly',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetMonthly.aspx'
        );
    }

    public function budgetActualYearly(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budget-actual-yearly',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetYearly.aspx',
            defaultYesterday: true
        );
    }
    public function budgetBranchNonAlloc(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budget-branch-non-alloc',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/RptBudgetBranchNonAlloc.aspx',
            defaultYesterday: true
        );
    }
    public function budgetBranchNonAllocYearly(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budget-branch-non-alloc-yearly',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/RptBudgetBranchNonAllocYear.aspx',
            defaultYesterday: true
        );
    }
    public function budgetHoActualMonthly(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budgetho-actual-monthly',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetMonthlyHO.aspx',
            defaultYesterday: true,
            loadCostCenters: fn () => $this->hoCostCenters()
        );
    }
    public function budgetHoActualYearly(Request $request)
    {
        return $this->costCenterDatePage(
            $request,
            'report-budgetho-actual-yearly',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/ReportBudgetYearlyHO.aspx',
            defaultYesterday: true,
            loadCostCenters: fn () => $this->hoCostCenters()
        );
    }
    public function budgetActualControlMonthlyAllBranch(Request $request)
    {
        return $this->datePage(
            $request,
            'report-budget-actual-control-monthly-allbranch',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/report-budget-actual-control-monthly-allbranch.aspx'
        );
    }

    public function budgetActualControlYearlyAllBranch(Request $request)
    {
        return $this->datePage(
            $request,
            'report-budget-actual-control-yearly-allbranch',
            '/BI_REPORT_DEPLOY/FinnanceAccounting/report-budget-actual-control-yearly-allbranch.aspx'
        );
    }
    // Laporan budget berikutnya: tambahkan method di atas baris ini

    //Code Helper
    private function rows(string $sql, array $bindings = []): array
    {
        try {
            return array_map(fn ($r) => (array) $r, DB::select('SET NOCOUNT ON; ' . $sql, $bindings));
        } catch (\Throwable $e) {
            report($e);
            $this->failed = true;
            return [];
        }
    }
    private function firstAreaName(): ?string
    {
        $areas = $this->rows('EXEC SP_LOV_GET_Area_filter ?, ?', [session('USER_ID_BI'), '%']);

        return $areas[0]['AreaName'] ?? null;
    }
    private function userBranches(): array
    {
        $areaName = $this->firstAreaName();

        return $areaName !== null
            ? $this->rows('EXEC SP_FILTER_BRANCH_SCORE_CARD_V2 ?, ?, ?', [session('GROUP_ID'), session('USER_ID_BI'), $areaName])
            : [];
    }
    // helper untuk budget aktual
    
    private function costCenterDatePage(
        Request $request,
        string $view,
        string $aspxPath,
        bool $defaultYesterday = false,
        ?\Closure $loadCostCenters = null
    ) {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'cost' => ['nullable', 'string', 'max:100'],
        ]);

        $now         = Carbon::now('Asia/Jakarta');
        $defaultDate = $defaultYesterday ? $now->copy()->subDay() : $now;
        $date        = (string) $request->input('date', $defaultDate->format('Y-m-d'));
        $costCenters = $loadCostCenters ? $loadCostCenters() : $this->userCostCenters();
        $first       = (string) ($costCenters[0]['ParameterValue'] ?? '');

        // Cost center harus ada di daftar, kalau tidak pakai yang pertama
        $cost = (string) $request->input('cost', $first);
        if (!collect($costCenters)->contains(fn ($c) => (string) $c['ParameterValue'] === $cost)) {
            $cost = $first;
        }

        $iframeUrl = null;
        if ($cost !== '') {
            $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
            $iframeUrl = $prefix . $aspxPath . '?' . http_build_query(['date' => $date, 'Product' => $cost]);
        }

        return view("module.budget.$view", [
            'costCenters' => $costCenters,
            'date'        => $date,
            'cost'        => $cost,
            'maxDate'     => $now->format('Y-m-d'),
            'iframeUrl'   => $iframeUrl,
            'failed'      => $this->failed,
        ]);
    }
    private function datePage(Request $request, string $view, string $aspxPath)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $now    = Carbon::now('Asia/Jakarta');
        $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
        $date   = (string) $request->input('date', $now->copy()->subDay()->format('Y-m-d'));

        return view("module.budget.$view", [
            'date'      => $date,
            'maxDate'   => $now->format('Y-m-d'),
            'iframeUrl' => $prefix . $aspxPath . '?' . http_build_query(['date' => $date]),
        ]);
    }
    private function hoCostCenters(): array
    {
        return $this->rows('EXEC SP_COSTCENTER_DEFAULT_REPORT_BUDGET_HO');
    }
    private function userCostCenters(): array
    {
        $areaName = $this->firstAreaName();

        return $areaName !== null
            ? $this->rows('EXEC SP_COSTCENTER_DEFAULT_REPORT_BUDGET_V1 ?, ?, ?', [session('GROUP_ID'), session('USER_ID_BI'), $areaName])
            : [];
    }
    private function branchDatePage(Request $request, string $view, string $aspxPath)
    {
        $request->validate([
            'date'   => ['nullable', 'date_format:Y-m-d'],
            'branch' => ['nullable', 'string', 'max:100'],
        ]);

        $now      = Carbon::now('Asia/Jakarta');
        $date     = (string) $request->input('date', $now->copy()->subDay()->format('Y-m-d'));
        $branches = $this->userBranches();
        $first    = (string) ($branches[0]['ParameterValue'] ?? '');

        // Branch harus ada di daftar user ini, kalau tidak pakai branch pertama
        $branch = (string) $request->input('branch', $first);
        if (!collect($branches)->contains(fn ($b) => (string) $b['ParameterValue'] === $branch)) {
            $branch = $first;
        }

        $iframeUrl = null;
        if ($branch !== '') {
            $prefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
            $iframeUrl = $prefix . $aspxPath . '?' . http_build_query(['date' => $date, 'branch' => $branch]);
        }
        return view("module.budget.$view", [
            'branches'  => $branches,
            'date'      => $date,
            'branch'    => $branch,
            'maxDate'   => $now->format('Y-m-d'),
            'iframeUrl' => $iframeUrl,
            'failed'    => $this->failed,
        ]);
    }
}