<?php

namespace App\Http\Controllers;

use App\Models\CollectionReportModel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CollectionReportController extends Controller
{
    private const PERFORMANCE_REPORTS = [
        'branch' => [
            'title' => 'Collection Performance by Branch',
            'route' => 'report.collection.performance-branch',
            'optionsRoute' => 'report.collection.performance-branch.options',
            'reportPath' => '/BI_REPORT_DEPLOY/Collection/PerformancePIC/SFIBI_Performance_PIC_FR.aspx',
        ],
        'ho' => [
            'title' => 'Collection Performance HO',
            'route' => 'report.collection.performance-ho',
            'optionsRoute' => 'report.collection.performance-ho.options',
            'reportPath' => '/BI_REPORT_DEPLOY/Collection/PerformancePIC/SFIBI_Performance_PIC_HO.aspx',
        ],
    ];

    private const REPORTS = [
        'daily-wo' => [
            'title' => 'Daily Work Order by Branch',
            'route' => 'report.collection.daily-wo',
            'optionsRoute' => 'report.collection.daily-wo.options',
            'portfolioLabel' => 'Portfolio',
            'portfolios' => ['%' => 'ALL', '4W' => '4W', '2W' => '2W'],
            'reportPath' => '/BI_REPORT_DEPLOY/Collection/daily-wo-by-branch.aspx',
            'portfolioParameter' => null,
            'branchLabel' => 'branch',
            'viewTypes' => ['Unit', 'Amount'],
        ],
        'npf-summary' => [
            'title' => 'NPF Performance Summary',
            'route' => 'report.collection.npf-summary',
            'optionsRoute' => 'report.collection.npf-summary.options',
            'portfolioLabel' => 'Business Unit',
            'portfolios' => ['%' => 'ALL', 'NMC' => 'NMC', 'UMC' => 'UMC', 'New Car' => 'NEW CAR'],
            'reportPath' => '/BI_REPORT_DEPLOY/Collection/CollectionSummary/NpfPerformanceSummary.aspx',
            'portfolioParameter' => 'Product',
            'branchLabel' => 'Branch',
            'viewTypes' => [],
        ],
        'npf-detail' => [
            'title' => 'NPF Performance Detail',
            'route' => 'report.collection.npf-detail',
            'optionsRoute' => 'report.collection.npf-detail.options',
            'portfolioLabel' => 'Unit Business',
            'portfolios' => [
                '%' => 'ALL',
                'NMC' => 'NMC',
                'UMC' => 'UMC',
                'New Car' => 'NEW CAR',
                'ALL MC' => 'ALL MC',
            ],
            'reportPath' => '/BI_REPORT_DEPLOY/Collection/CollectionSummary/NpfPerformanceDetail.aspx',
            'portfolioParameter' => 'Product',
            'branchLabel' => 'Branch',
            'viewTypes' => [],
        ],
    ];

    public function dailyWo(Request $request, CollectionReportModel $model): View
    {
        return $this->showReport($request, $model, 'daily-wo');
    }

    public function dailyWoOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        return $this->reportOptions($request, $model, 'daily-wo');
    }

    public function npfSummary(Request $request, CollectionReportModel $model): View
    {
        return $this->showReport($request, $model, 'npf-summary');
    }

    public function npfSummaryOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        return $this->reportOptions($request, $model, 'npf-summary');
    }

    public function npfDetail(Request $request, CollectionReportModel $model): View
    {
        return $this->showReport($request, $model, 'npf-detail');
    }

    public function npfDetailOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        return $this->reportOptions($request, $model, 'npf-detail');
    }

    public function collectionPerformanceBranch(Request $request, CollectionReportModel $model): View
    {
        return $this->showCollectionPerformance($request, $model, 'branch');
    }

    public function collectionPerformanceHo(Request $request, CollectionReportModel $model): View
    {
        return $this->showCollectionPerformance($request, $model, 'ho');
    }

    public function collectionPerformanceBranchOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        return $this->collectionPerformanceOptions($request, $model);
    }

    public function collectionPerformanceHoOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        return $this->collectionPerformanceOptions($request, $model);
    }

    private function showCollectionPerformance(
        Request $request,
        CollectionReportModel $model,
        string $reportType
    ): View {
        $configuration = self::PERFORMANCE_REPORTS[$reportType];
        $userId = (string) session('USER_ID_BI');
        $areas = $model->collectionPerformanceAreas($userId);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['nullable', 'string', Rule::in($areaValues)],
        ]);
        $selectedArea = (string) ($validatedArea['area'] ?? $areaValues[0] ?? '');
        $branches = $selectedArea === ''
            ? []
            : $model->collectionPerformanceBranches($userId, $selectedArea);
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->BranchName,
            $branches
        );
        $statuses = $model->collectionPerformanceStatuses();
        $statusValues = array_map(
            static fn (object $status): string => (string) $status->ParameterValue,
            $statuses
        );
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'branch' => ['nullable', 'string', Rule::in($branchValues)],
            'status' => ['nullable', 'string', Rule::in($statusValues)],
            'statusOD' => ['nullable', Rule::in(['OD1', 'OD2'])],
        ]);
        $selectedBranch = (string) ($validated['branch'] ?? $branchValues[0] ?? '');
        $selectedStatus = (string) ($validated['status'] ?? $statusValues[0] ?? '');
        $selectedStatusOd = (string) ($validated['statusOD'] ?? 'OD1');
        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');
        $iframeUrl = null;

        if ($selectedArea !== '' && $selectedBranch !== '' && $selectedStatus !== '') {
            $reportPrefix = rtrim(
                (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
                '/'
            );
            $parameters = [
                'date' => $date,
                'status' => $selectedStatus,
                'area' => $selectedArea,
                'branch' => $selectedBranch,
                'OD' => $selectedStatusOd,
            ];
            $iframeUrl = $reportPrefix
                .$configuration['reportPath'].'?'
                .http_build_query($parameters);
        }

        return view('module.Collection.collection-performance-branch', [
            'areas' => $areas,
            'branches' => $branches,
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'optionsRoute' => $configuration['optionsRoute'],
            'reportRoute' => $configuration['route'],
            'reportTitle' => $configuration['title'],
            'selectedArea' => $selectedArea,
            'selectedBranch' => $selectedBranch,
            'selectedStatus' => $selectedStatus,
            'selectedStatusOd' => $selectedStatusOd,
            'statuses' => $statuses,
        ]);
    }

    private function collectionPerformanceOptions(Request $request, CollectionReportModel $model): JsonResponse
    {
        $userId = (string) session('USER_ID_BI');
        $areas = $model->collectionPerformanceAreas($userId);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['required', 'string', Rule::in($areaValues)],
        ]);
        $area = $validatedArea['area'];
        $branches = $model->collectionPerformanceBranches($userId, $area);

        return response()->json([
            'branches' => $this->branchOptions($branches, 'branch'),
            'selectedArea' => $area,
        ]);
    }

    private function showReport(Request $request, CollectionReportModel $model, string $reportType): View
    {
        $configuration = self::REPORTS[$reportType];
        $userId = (string) session('USER_ID_BI');
        $defaultPortfolio = '%';

        if ($reportType === 'daily-wo') {
            $portfolioRows = $model->dailyWorkOrderPortfolios($userId, (string) session('GROUP_ID'));
            $defaultPortfolio = (string) ($portfolioRows[0]->PROD ?? '%');
        }

        if (! array_key_exists($defaultPortfolio, $configuration['portfolios'])) {
            $defaultPortfolio = '%';
        }

        $rules = [
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'unit_business' => ['nullable', 'string', Rule::in(array_keys($configuration['portfolios']))],
        ];

        if ($configuration['viewTypes'] !== []) {
            $rules['view'] = ['nullable', Rule::in($configuration['viewTypes'])];
        }

        $validated = $request->validate($rules);
        $selectedPortfolio = (string) ($validated['unit_business'] ?? $defaultPortfolio);
        $areas = $model->areas($userId, $selectedPortfolio, $reportType);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['nullable', 'string', Rule::in($areaValues)],
        ]);
        $selectedArea = (string) ($validatedArea['area'] ?? $areaValues[0] ?? '');
        $branches = $selectedArea === ''
            ? []
            : $model->branches($userId, $selectedPortfolio, $selectedArea, $reportType);
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->BranchName,
            $branches
        );
        $validatedBranch = $request->validate([
            'branch' => ['nullable', 'string', Rule::in($branchValues)],
        ]);
        $selectedBranch = (string) ($validatedBranch['branch'] ?? $branchValues[0] ?? '');
        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');
        $reportView = $validated['view'] ?? ($configuration['viewTypes'][0] ?? '');
        $iframeUrl = null;

        if ($selectedArea !== '' && $selectedBranch !== '') {
            $parameters = ['date' => $date];

            if ($configuration['portfolioParameter'] !== null) {
                $parameters[$configuration['portfolioParameter']] = $selectedPortfolio;
            }

            $parameters['area'] = $selectedArea;
            $parameters['branch'] = $selectedBranch;

            if ($reportView !== '') {
                $parameters['view'] = $reportView;
            }

            $reportPrefix = rtrim(
                (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
                '/'
            );
            $iframeUrl = $reportPrefix.$configuration['reportPath'].'?'.http_build_query($parameters);
        }

        return view('module.Collection.collection-report', [
            'areas' => $areas,
            'branches' => $branches,
            'branchLabel' => $configuration['branchLabel'],
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'optionsRoute' => $configuration['optionsRoute'],
            'portfolioLabel' => $configuration['portfolioLabel'],
            'portfolios' => $configuration['portfolios'],
            'reportTitle' => $configuration['title'],
            'reportRoute' => $configuration['route'],
            'reportView' => $reportView,
            'selectedArea' => $selectedArea,
            'selectedBranch' => $selectedBranch,
            'selectedPortfolio' => $selectedPortfolio,
            'viewTypes' => $configuration['viewTypes'],
        ]);
    }

    private function reportOptions(
        Request $request,
        CollectionReportModel $model,
        string $reportType
    ): JsonResponse {
        $configuration = self::REPORTS[$reportType];
        $validatedPortfolio = $request->validate([
            'unit_business' => ['required', 'string', Rule::in(array_keys($configuration['portfolios']))],
        ]);
        $userId = (string) session('USER_ID_BI');
        $portfolio = $validatedPortfolio['unit_business'];
        $areas = $model->areas($userId, $portfolio, $reportType);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['nullable', 'string', Rule::in($areaValues)],
        ]);
        $selectedArea = (string) ($validatedArea['area'] ?? $areaValues[0] ?? '');
        $branches = $selectedArea === ''
            ? []
            : $model->branches($userId, $portfolio, $selectedArea, $reportType);

        return response()->json([
            'areas' => $this->areaOptions($areas),
            'branches' => $this->branchOptions($branches, $configuration['branchLabel']),
            'selectedArea' => $selectedArea,
        ]);
    }

    private function areaOptions(array $areas): array
    {
        return array_map(
            static fn (object $area): array => [
                'value' => (string) $area->AreaName,
                'label' => (string) $area->area,
            ],
            $areas
        );
    }

    private function branchOptions(array $branches, string $labelProperty): array
    {
        return array_map(
            static fn (object $branch): array => [
                'value' => (string) $branch->BranchName,
                'label' => (string) $branch->{$labelProperty},
            ],
            $branches
        );
    }
}
