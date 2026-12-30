<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportAccountingController extends Controller
{
    public function accountingUploadJournal()
    {
        $reportPrefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
        return view('module.accounting.accounting-upload-journal', compact('reportPrefix'));
    }
    public function reportLedgerBalanceSheet()
    {
        $reportPrefix = rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/');
        return view('module.accounting.report-ledger-balance-sheet', compact('reportPrefix'));
    }
    public function balanceSheetMtd(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'BranchID1'  => ['nullable', 'string', 'max:50'],
            'BranchID2'  => ['nullable', 'string', 'max:50'],
        ]);

        $branches = DB::select('SET NOCOUNT ON; EXEC SP_LEDGER_GET_BRANCH');
        $firstBranch = $branches[0]->VALUE ?? '';

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.balance-sheet-mtd', [
            'reportPrefix' => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->copy()->endOfMonth()->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'BranchID1'    => $request->input('BranchID1', $firstBranch),
            'BranchID2'    => $request->input('BranchID2', $firstBranch),
        ]);
    }
    public function balanceSheetV2(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'BranchID1'  => ['nullable', 'string', 'max:50'],
            'BranchID2'  => ['nullable', 'string', 'max:50'],
        ]);

        $branches = DB::select('SET NOCOUNT ON; EXEC SP_LEDGER_GET_BRANCH');
        $firstBranch = $branches[0]->VALUE ?? '';

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.balance-sheet-v2', [
            'reportPrefix' => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'BranchID1'    => $request->input('BranchID1', $firstBranch),
            'BranchID2'    => $request->input('BranchID2', $firstBranch),
        ]);
    }
    public function incomeStatementMtd(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'BranchID1'  => ['nullable', 'string', 'max:50'],
            'BranchID2'  => ['nullable', 'string', 'max:50'],
        ]);

        $branches = DB::select('SET NOCOUNT ON; EXEC SP_LEDGER_GET_BRANCH');
        $firstBranch = $branches[0]->VALUE ?? '';

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.income-statement-mtd', [
            'reportPrefix' => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'BranchID1'    => $request->input('BranchID1', $firstBranch),
            'BranchID2'    => $request->input('BranchID2', $firstBranch),
        ]);
    }
    public function incomeStatement(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'BranchID1'  => ['nullable', 'string', 'max:50'],
            'BranchID2'  => ['nullable', 'string', 'max:50'],
        ]);

        $branches = DB::select('SET NOCOUNT ON; EXEC SP_LEDGER_GET_BRANCH');
        $firstBranch = $branches[0]->VALUE ?? '';

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.income-statement', [
            'reportPrefix' => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'BranchID1'    => $request->input('BranchID1', $firstBranch),
            'BranchID2'    => $request->input('BranchID2', $firstBranch),
        ]);
    }
    public function incomeStatementByCategory(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'unitbisnis' => ['nullable', 'string', 'max:50'],
            'BranchID'   => ['nullable', 'string', 'max:50'],
        ]);

        $units = DB::select('SET NOCOUNT ON; EXEC SP_SFIBI_UNITBUSSINESS_ACC');

        $unitbisnis = $request->has('unitbisnis')
            ? (string) $request->input('unitbisnis')
            : ($units[0]->ParameterValue ?? '');

        $branches = $this->branchesForUnit($unitbisnis);

        $BranchID = $request->has('BranchID')
            ? (string) $request->input('BranchID')
            : ($branches[0]->ParameterValue ?? '');

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.income-statement-by-category', [
            'reportPrefix' => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'units'        => $units,
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'unitbisnis'   => $unitbisnis,
            'BranchID'     => $BranchID,
        ]);
    }
    public function incomeStatementByCategoryYtd(Request $request)
    {
        $request->validate([
            'ReportDate' => ['nullable', 'date_format:Y-m-d'],
            'Level'      => ['nullable', 'in:1,2,3,4'],
            'unitbisnis' => ['nullable', 'string', 'max:50'],
            'BranchID'   => ['nullable', 'string', 'max:50'],
        ]);

        $units = DB::select('SET NOCOUNT ON; EXEC SP_SFIBI_UNITBUSSINESS_ACC');

        $unitbisnis = $request->has('unitbisnis')
            ? (string) $request->input('unitbisnis')
            : ($units[0]->ParameterValue ?? '');

        $branches = $this->branchesForUnit($unitbisnis);

        $BranchID = $request->has('BranchID')
            ? (string) $request->input('BranchID')
            : ($branches[0]->ParameterValue ?? '');

        $now = Carbon::now('Asia/Jakarta');

        return view('module.accounting.income-statement-by-category-ytd', [
            // Sama seperti kode CI: server report-nya langsung ke localhost:55546
            'reportPrefix'   => rtrim(session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'), '/'),
            'units'        => $units,
            'branches'     => $branches,
            'ReportDate'   => $request->input('ReportDate', $now->copy()->subDay()->format('Y-m-d')),
            'maxDate'      => $now->format('Y-m-d'),
            'Level'        => $request->input('Level', '1'),
            'unitbisnis'   => $unitbisnis,
            'BranchID'     => $BranchID,
        ]);
    }
    public function incomeStatementBranches(Request $request)
    {
        $request->validate(['unitbisnis' => ['nullable', 'string', 'max:50']]);
        return response()->json($this->branchesForUnit((string) $request->query('unitbisnis', '')));
    }

    private function branchesForUnit(string $unitbisnis): array
    {
        if ($unitbisnis === '') {
            return [(object) ['ParameterValue' => '%', 'ParameterLabel' => 'ALL']];
        }
        return DB::select('SET NOCOUNT ON; EXEC SP_SFIBI_BRANCH_ACC ?', [$unitbisnis]);
    }
}