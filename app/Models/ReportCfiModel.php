<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class ReportCfiModel
{
    private bool $failed = false;

    /** True kalau ada query yang gagal pada request ini. */
    public function failed(): bool
    {
        return $this->failed;
    }

    public function branches(): array
    {
        $rows = $this->rows(
            "SELECT DISTINCT BRANCH_NAME = zz.BRANCHNAME
             FROM v_SFIBI_SALES_IDBRANCH_IDDCSM_2021_v1 zz WITH (NOLOCK)
             LEFT JOIN V_SFIBI_BRANCH_MASTER_COLLECTION bm WITH (NOLOCK)
                    ON zz.branchID_new = bm.BranchID
             WHERE bm.[New Area_New] IS NOT NULL
             ORDER BY zz.BRANCHNAME"
        );

        return array_values(array_filter(array_column($rows, 'BRANCH_NAME')));
    }

    // public function summary(string $eom): array
    // {
    //     return [
    //         'rawDataCFI'       => $this->rows('EXEC SFIDWH_CFI_UNIT ?', [$eom]),
    //         'rawDataCFIAmount' => $this->rows('EXEC SFIDWH_CFI_AMOUNT ?', [$eom]),
    //         'rawDataETM'       => $this->rows('EXEC SFIDWH_ETM_UNIT ?', [$eom]),
    //         'rawDataETMAmount' => $this->rows('EXEC SFIDWH_ETM_AMOUNT ?', [$eom]),
    //     ];
    // }
    public function summary(string $eom, ?string $branch = null): array
    {
        return [
            'rawDataCFI'       => $this->rowsWithBranch('EXEC SFIDWH_CFI_UNIT', $eom, $branch),
            'rawDataCFIAmount' => $this->rowsWithBranch('EXEC SFIDWH_CFI_AMOUNT', $eom, $branch),
            'rawDataETM'       => $this->rowsWithBranch('EXEC SFIDWH_ETM_UNIT', $eom, $branch),
            'rawDataETMAmount' => $this->rowsWithBranch('EXEC SFIDWH_ETM_AMOUNT', $eom, $branch),
        ];
    }
    private function rowsWithBranch(string $proc, string $eom, ?string $branch): array
    {
        return $branch === null
            ? $this->rows($proc . ' ?, NULL', [$eom])
            : $this->rows($proc . ' ?, ?', [$eom, $branch]);
    }

    public function detailRows(?string $branch, string $eom): \Generator
    {
        return $this->streamWithBranch('EXEC SFIDWH_CFI_UNIT_DETAIL', $eom, $branch);
    }

    public function etmDetailRows(?string $branch, string $eom): \Generator
    {
        return $this->streamWithBranch('EXEC SFIDWH_ETM_UNIT_DETAIL', $eom, $branch);
    }

    private function streamWithBranch(string $proc, string $eom, ?string $branch): \Generator
    {
        return $branch === null
            ? $this->stream($proc . ' ?, NULL', [$eom])
            : $this->stream($proc . ' ?, ?', [$eom, $branch]);
    }
    
    private function stream(string $sql, array $bindings): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare('SET NOCOUNT ON; ' . $sql);
        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        $stmt->execute($bindings);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }
    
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
}