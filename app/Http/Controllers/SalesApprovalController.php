<?php

namespace App\Http\Controllers;

use App\Models\SalesMarketingModel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalesApprovalController extends Controller
{
    private const REPORTS = [
        'area' => [
            'view' => 'module.SalesMarketing.sales-apv-by-area',
            'report' => 'report-daily-approval-by-area.aspx',
            'branchLabel' => null,
        ],
        'branch' => [
            'view' => 'module.SalesMarketing.sales-apv-by-branch',
            'report' => 'report-daily-approval-by-branch.aspx',
            'branchLabel' => 'branch',
        ],
        'product' => [
            'view' => 'module.SalesMarketing.sales-apv-by-product',
            'report' => 'report-daily-approval-by-product.aspx',
            'branchLabel' => 'Branch',
        ],
    ];

    public function salesApvByArea(Request $request, SalesMarketingModel $model): View
    {
        return $this->showSummary($request, $model, 'area');
    }

    public function salesApvByAreaOptions(Request $request, SalesMarketingModel $model): JsonResponse
    {
        return $this->summaryOptions($request, $model, 'area');
    }

    public function salesApvByBranch(Request $request, SalesMarketingModel $model): View
    {
        return $this->showSummary($request, $model, 'branch');
    }

    public function salesApvByBranchOptions(Request $request, SalesMarketingModel $model): JsonResponse
    {
        return $this->summaryOptions($request, $model, 'branch');
    }

    public function salesApvByProduct(Request $request, SalesMarketingModel $model): View
    {
        return $this->showSummary($request, $model, 'product');
    }

    public function salesApvByProductOptions(Request $request, SalesMarketingModel $model): JsonResponse
    {
        return $this->summaryOptions($request, $model, 'product');
    }

    private function showSummary(Request $request, SalesMarketingModel $model, string $reportType): View
    {
        $configuration = self::REPORTS[$reportType];
        $userId = (string) session('USER_ID_BI');
        $units = $model->approvalSummaryUnits($userId, (string) session('GROUP_ID'));
        $unitValues = array_map(
            static fn (object $unit): string => (string) $unit->PortFolio,
            $units
        );
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'unit_business' => ['nullable', 'string', Rule::in($unitValues)],
        ]);

        $selectedUnit = (string) ($validated['unit_business'] ?? $unitValues[0] ?? '');
        $areas = $selectedUnit === '' ? [] : $model->approvalSummaryAreas($userId, $selectedUnit);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['nullable', 'string', Rule::in($areaValues)],
        ]);
        $selectedArea = (string) ($validatedArea['area'] ?? $areaValues[0] ?? '');
        $branches = $configuration['branchLabel'] === null
            ? []
            : $this->branchesFor($model, $reportType, $userId, $selectedUnit, $selectedArea);
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->BranchName,
            $branches
        );
        $validatedBranch = $configuration['branchLabel'] === null
            ? []
            : $request->validate([
                'branch' => ['nullable', 'string', Rule::in($branchValues)],
            ]);
        $selectedBranch = (string) ($validatedBranch['branch'] ?? $branchValues[0] ?? '');
        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d');
        $iframeUrl = null;

        if ($selectedUnit !== '' && $selectedArea !== ''
            && ($configuration['branchLabel'] === null || $selectedBranch !== '')) {
            $parameters = [
                'date' => $date,
                'area' => $selectedArea,
                'unit_business' => $selectedUnit,
            ];

            if ($configuration['branchLabel'] !== null) {
                $parameters['branch'] = $selectedBranch;
            }

            $reportPrefix = rtrim(
                (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
                '/'
            );
            $iframeUrl = $reportPrefix.'/BI_REPORT_DEPLOY/SalesMarketing/'.$configuration['report'].'?'
                .http_build_query($parameters);
        }

        return view($configuration['view'], [
            'areas' => $areas,
            'branches' => $branches,
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'selectedArea' => $selectedArea,
            'selectedBranch' => $selectedBranch,
            'selectedUnit' => $selectedUnit,
            'units' => $units,
        ]);
    }

    private function summaryOptions(Request $request, SalesMarketingModel $model, string $reportType): JsonResponse
    {
        $configuration = self::REPORTS[$reportType];
        $userId = (string) session('USER_ID_BI');
        $units = $model->approvalSummaryUnits($userId, (string) session('GROUP_ID'));
        $unitValues = array_map(
            static fn (object $unit): string => (string) $unit->PortFolio,
            $units
        );
        $validatedUnit = $request->validate([
            'unit_business' => ['required', 'string', Rule::in($unitValues)],
        ]);
        $areas = $model->approvalSummaryAreas($userId, $validatedUnit['unit_business']);
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $validatedArea = $request->validate([
            'area' => ['nullable', 'string', Rule::in($areaValues)],
        ]);
        $selectedArea = (string) ($validatedArea['area'] ?? $areaValues[0] ?? '');
        $response = [
            'areas' => $this->areaOptions($areas),
        ];

        if ($configuration['branchLabel'] !== null) {
            $branches = $selectedArea === ''
                ? []
                : $this->branchesFor(
                    $model,
                    $reportType,
                    $userId,
                    $validatedUnit['unit_business'],
                    $selectedArea
                );
            $response['branches'] = $this->branchOptions($branches, $configuration['branchLabel']);
            $response['selectedArea'] = $selectedArea;
        }

        return response()->json($response);
    }

    private function branchesFor(
        SalesMarketingModel $model,
        string $reportType,
        string $userId,
        string $unit,
        string $area
    ): array {
        return match ($reportType) {
            'branch' => $model->approvalSummaryBranches($userId, $unit, $area),
            'product' => $model->approvalSummaryProductBranches($userId, $unit, $area),
        };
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
