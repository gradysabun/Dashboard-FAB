<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrReportController extends Controller
{
    public function areaScoreCard(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$now->format('Y-m-d')],
        ]);
        $date = $validated['date'] ?? $now->copy()->subDay()->format('Y-m-d');
        $reportPrefix = rtrim(
            (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
            '/'
        );
        $iframeUrl = $reportPrefix
            .'/BI_REPORT_DEPLOY/HR/ReportAreaScoreCard.aspx?'
            .http_build_query([
                'date' => $date,
                'area' => "'ALL'",
            ]);

        return view('module.HR.report-score-card-area', [
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => $now->format('Y-m-d'),
        ]);
    }

    public function branchDetailScoreCard(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$now->format('Y-m-d')],
            'branch' => ['nullable', 'string', 'max:100'],
        ]);

        $userId = (string) session('USER_ID_BI');
        $groupId = (string) session('GROUP_ID');
        $areas = DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter ?, ?',
            [$userId, '%']
        );
        $areaName = $areas[0]->AreaName ?? null;
        $branches = $areaName !== null
            ? DB::select(
                'SET NOCOUNT ON; EXEC SP_FILTER_BRANCH_SCORE_CARD_V2 ?, ?, ?',
                [$groupId, $userId, $areaName]
            )
            : [];
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->ParameterValue,
            $branches
        );
        $selectedBranch = $validated['branch'] ?? null;

        if ($selectedBranch !== null) {
            $request->validate([
                'branch' => [Rule::in($branchValues)],
            ]);
        } else {
            $selectedBranch = $branchValues[0] ?? null;
        }

        $date = $validated['date'] ?? $now->copy()->subDay()->format('Y-m-d');
        $reportPrefix = rtrim(
            (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
            '/'
        );
        $iframeUrl = $selectedBranch !== null
            ? $reportPrefix
                .'/BI_REPORT_DEPLOY/HR/ReportBranchScoreCard.aspx?'
                .http_build_query([
                    'date' => $date,
                    'branch' => $selectedBranch,
                ])
            : null;

        return view('module.HR.report-score-card-branch-detail', [
            'branches' => $branches,
            'date' => $date,
            'branch' => $selectedBranch,
            'iframeUrl' => $iframeUrl,
            'maxDate' => $now->format('Y-m-d'),
        ]);
    }

    public function branchNationalScoreCard(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$now->format('Y-m-d')],
            'area' => ['nullable', 'string', 'max:100'],
            'branch' => ['nullable', 'string', 'max:100'],
        ]);

        $userId = (string) session('USER_ID_BI');
        $groupId = (string) session('GROUP_ID');
        $areas = DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter_scorecard_TEST ?, ?',
            [$userId, '%']
        );
        $areaValues = array_map(
            static fn (object $area): string => (string) $area->AreaName,
            $areas
        );
        $selectedArea = $validated['area'] ?? null;

        if ($selectedArea !== null) {
            $request->validate([
                'area' => [Rule::in($areaValues)],
            ]);
        } else {
            $selectedArea = $areaValues[0] ?? null;
        }

        $branches = $selectedArea !== null
            ? DB::select(
                'SET NOCOUNT ON; EXEC SP_LOV_GET_Branch_filter_Scorecard_AREA ?, ?, ?',
                [$groupId, $userId, $selectedArea]
            )
            : [];
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->ParameterValue,
            $branches
        );
        $selectedBranch = $validated['branch'] ?? null;

        if ($selectedBranch !== null) {
            $request->validate([
                'branch' => [Rule::in($branchValues)],
            ]);
        } else {
            $selectedBranch = $branchValues[0] ?? null;
        }

        $date = $validated['date'] ?? $now->copy()->subDay()->format('Y-m-d');
        $reportPrefix = rtrim(
            (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
            '/'
        );
        $iframeUrl = $selectedArea !== null && $selectedBranch !== null
            ? $reportPrefix
                .'/BI_REPORT_DEPLOY/HR/ReportBranchScoreCardHO.aspx?'
                .http_build_query([
                    'date' => $date,
                    'area' => $selectedArea,
                    'branch' => $selectedBranch,
                ])
            : null;

        return view('module.HR.report-score-card-branch-national', [
            'areas' => $areas,
            'area' => $selectedArea,
            'branches' => $branches,
            'branch' => $selectedBranch,
            'date' => $date,
            'iframeUrl' => $iframeUrl,
            'maxDate' => $now->format('Y-m-d'),
        ]);
    }
}
