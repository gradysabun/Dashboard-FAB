<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class CollectionReportModel
{
    public function dailyWorkOrderPortfolios(string $userId, string $groupId): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_UnitBusiness_filter_V3 ?, ?',
            [$userId, $groupId]
        );
    }

    public function dailyWorkOrderAreas(string $userId, string $portfolio): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter_20 ?, ?',
            [$userId, $portfolio]
        );
    }

    public function dailyWorkOrderBranches(string $userId, string $portfolio, string $area): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Branch_filter_2020 ?, ?, ?',
            [$userId, $portfolio, $area]
        );
    }
}
