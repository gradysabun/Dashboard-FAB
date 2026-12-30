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
    private const PORTFOLIOS = [
        '%' => 'ALL',
        '4W' => '4W',
        '2W' => '2W',
    ];

    private const VIEW_TYPES = ['Unit', 'Amount'];

    private const REPORT_PATH = '/BI_REPORT_DEPLOY/Collection/daily-wo-by-branch.aspx';

    public function dailyWo(Request $request, CollectionReportModel $collectionReportModel): View
    {
        $userId = (string) session('USER_ID_BI');
        $portfolioRows = $collectionReportModel->dailyWorkOrderPortfolios(
            $userId,
            (string) session('GROUP_ID')
        );
        $defaultPortfolio = (string) ($portfolioRows[0]->PROD ?? '%');

        if (! array_key_exists($defaultPortfolio, self::PORTFOLIOS)) {
            $defaultPortfolio = '%';
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'unit_business' => ['nullable', 'string', Rule::in(array_keys(self::PORTFOLIOS))],
            'view' => ['nullable', Rule::in(self::VIEW_TYPES)],
        ]);
        $selectedPortfolio = (string) ($validated['unit_business'] ?? $defaultPortfolio);
        $areas = $collectionReportModel->dailyWorkOrderAreas($userId, $selectedPortfolio);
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
            : $collectionReportModel->dailyWorkOrderBranches($userId, $selectedPortfolio, $selectedArea);
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->BranchName,
            $branches
        );
        $validatedBranch = $request->validate([
            'branch' => ['nullable', 'string', Rule::in($branchValues)],
        ]);

        $selectedBranch = (string) ($validatedBranch['branch'] ?? $branchValues[0] ?? '');
        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');
        $reportView = $validated['view'] ?? 'Unit';
        $iframeUrl = null;

        if ($selectedArea !== '' && $selectedBranch !== '') {
            $reportPrefix = rtrim(
                (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
                '/'
            );
            $iframeUrl = $reportPrefix.self::REPORT_PATH.'?'.http_build_query([
                'date' => $date,
                'area' => $selectedArea,
                'branch' => $selectedBranch,
                'view' => $reportView,
            ]);
        }

        return view('module.Collection.daily-wo-by-branch', [
            'areas' => $areas,
            'branches' => $branches,
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'portfolios' => self::PORTFOLIOS,
            'reportView' => $reportView,
            'selectedArea' => $selectedArea,
            'selectedBranch' => $selectedBranch,
            'selectedPortfolio' => $selectedPortfolio,
        ]);
    }

    public function dailyWoOptions(Request $request, CollectionReportModel $collectionReportModel): JsonResponse
    {
        $validatedPortfolio = $request->validate([
            'unit_business' => ['required', 'string', Rule::in(array_keys(self::PORTFOLIOS))],
        ]);
        $userId = (string) session('USER_ID_BI');
        $areas = $collectionReportModel->dailyWorkOrderAreas($userId, $validatedPortfolio['unit_business']);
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
            : $collectionReportModel->dailyWorkOrderBranches(
                $userId,
                $validatedPortfolio['unit_business'],
                $selectedArea
            );

        return response()->json([
            'areas' => array_map(
                static fn (object $area): array => [
                    'value' => (string) $area->AreaName,
                    'label' => (string) $area->area,
                ],
                $areas
            ),
            'branches' => array_map(
                static fn (object $branch): array => [
                    'value' => (string) $branch->BranchName,
                    'label' => (string) $branch->branch,
                ],
                $branches
            ),
            'selectedArea' => $selectedArea,
        ]);
    }
}
