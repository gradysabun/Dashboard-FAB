<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class CollectionReportModel
{
    public function collectionPerformanceAreas(string $userId): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter_Coll ?',
            [$userId]
        );
    }

    public function collectionPerformanceBranches(string $userId, string $area): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Branch_filter_coll ?, ?',
            [$userId, $area]
        );
    }

    public function collectionPerformanceStatuses(): array
    {
        return DB::select('SET NOCOUNT ON; EXEC SFIBI_SP_STATUS_COLLECTION');
    }

    public function dailyWorkOrderPortfolios(string $userId, string $groupId): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_UnitBusiness_filter_V3 ?, ?',
            [$userId, $groupId]
        );
    }

    public function areas(string $userId, string $portfolio, string $reportType): array
    {
        $procedure = match ($reportType) {
            'daily-wo' => 'SP_LOV_GET_Area_filter_20',
            'npf-summary', 'npf-detail' => 'SP_LOV_GET_Area_filter_2020',
        };

        return DB::select("SET NOCOUNT ON; EXEC {$procedure} ?, ?", [$userId, $portfolio]);
    }

    public function branches(string $userId, string $portfolio, string $area, string $reportType): array
    {
        $procedure = match ($reportType) {
            'daily-wo' => 'SP_LOV_GET_Branch_filter_2020',
            'npf-summary', 'npf-detail' => 'SP_LOV_GET_BRANCH_2020',
        };

        return DB::select(
            "SET NOCOUNT ON; EXEC {$procedure} ?, ?, ?",
            [$userId, $portfolio, $area]
        );
    }
}
