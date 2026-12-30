<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class ReportAccountingModel
{
    public function ledgerBranches(): array
    {
        return DB::select('SET NOCOUNT ON; EXEC SP_LEDGER_GET_BRANCH');
    }
    public function businessUnits(): array
    {
        return DB::select('SET NOCOUNT ON; EXEC SP_SFIBI_UNITBUSSINESS_ACC');
    }
    public function branchesForUnit(string $unitbisnis): array
    {
        if ($unitbisnis === '') {
            return [(object) ['ParameterValue' => '%', 'ParameterLabel' => 'ALL']];
        }

        return DB::select('SET NOCOUNT ON; EXEC SP_SFIBI_BRANCH_ACC ?', [$unitbisnis]);
    }
}