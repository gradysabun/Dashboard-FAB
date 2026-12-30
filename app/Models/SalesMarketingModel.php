<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class SalesMarketingModel
{
    public function approvalSummaryUnits(string $userId, string $groupId): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_Filter_UnitBussiness_Summary_Approval ?, ?',
            [$userId, $groupId]
        );
    }

    public function approvalSummaryAreas(string $userId, string $portfolio): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter ?, ?',
            [$userId, $portfolio]
        );
    }

    public function approvalSummaryBranches(string $userId, string $portfolio, string $area): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_Branch_filter_2020 ?, ?, ?',
            [$userId, $portfolio, $area]
        );
    }

    public function approvalSummaryProductBranches(string $userId, string $portfolio, string $area): array
    {
        return DB::select(
            'SET NOCOUNT ON; EXEC SP_LOV_GET_BRANCH_va ?, ?, ?',
            [$userId, $portfolio, $area]
        );
    }
}
