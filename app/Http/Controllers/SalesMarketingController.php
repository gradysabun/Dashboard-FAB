<?php

namespace App\Http\Controllers;

use App\Models\ReportAccountingModel;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SalesMarketingController extends Controller
{
    // Excel regional Indonesia memakai ';'. Ganti ',' kalau Excel kamu berbahasa Inggris.
    private const CSV_DELIMITER = ';';

    public function downloadExcelSalesDetail()
    {
        return view('module.SalesMarketing.download-excel-sales-detail', [
            'date' => Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d'),
        ]);
    }

    public function downloadExcelSalesDetailCompare(): View
    {
        return view('module.SalesMarketing.download-excel-sales-detail-compare', [
            'date' => Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d'),
        ]);
    }

    public function downloadExcelApproval()
    {
        return view('module.SalesMarketing.download-excel-approval', [
            'date' => Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d'),
        ]);
    }

    public function downloadExcelPoPending(): View
    {
        return view('module.SalesMarketing.download-excel-po-pending', [
            'date' => Carbon::now('Asia/Jakarta')->subDay()->format('Y-m-d'),
        ]);
    }

    public function downloadExcelPicDealer(ReportAccountingModel $reportAccountingModel): View
    {
        $branches = $reportAccountingModel->ledgerBranches();

        return view('module.SalesMarketing.download-excel-pic-dealer', [
            'branches' => $branches,
            'selectedBranch' => (string) ($branches[0]->VALUE ?? ''),
        ]);
    }

    public function exportPicDealer(Request $request, ReportAccountingModel $reportAccountingModel): BinaryFileResponse
    {
        $validated = $request->validate([
            'branch' => ['required', 'string'],
        ]);

        $branches = $reportAccountingModel->ledgerBranches();
        $branchValues = array_map(
            static fn (object $branch): string => (string) $branch->VALUE,
            $branches
        );
        $validated = validator($validated, [
            'branch' => [Rule::in($branchValues)],
        ])->validate();

        abort_unless(class_exists(\ZipArchive::class), 500, 'The PHP zip extension is not enabled.');

        set_time_limit(900);

        $name = 'Dealer_PIC_List_'.Carbon::now('Asia/Jakarta')->format('d-m-Y_His').'.xlsx';
        $xlsx = new SimpleXlsxWriter;
        $xlsxPath = null;
        $downloadReady = false;

        try {
            $sheet = $xlsx->addSheet('sheet1');
            $hasRows = false;

            foreach ($this->picDealerRows($validated['branch']) as $row) {
                if (! $hasRows) {
                    $xlsx->addRow(array_keys($row), true, $sheet);
                    $hasRows = true;
                }

                $xlsx->addRow(array_values($row), false, $sheet);
            }

            if (! $hasRows) {
                $xlsx->addRow(['No data found'], false, $sheet);
            }

            $xlsxPath = $xlsx->save();
            $response = response()->download(
                $xlsxPath,
                $name,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )->deleteFileAfterSend(true);

            $downloadReady = true;

            return $response;
        } finally {
            $xlsx->discard();

            if (! $downloadReady && $xlsxPath !== null && is_file($xlsxPath)) {
                unlink($xlsxPath);
            }
        }
    }

    public function exportPoPending(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        abort_unless(class_exists(\ZipArchive::class), 500, 'The PHP zip extension is not enabled.');

        set_time_limit(900);

        $name = 'PO_Pending_'.Carbon::now('Asia/Jakarta')->format('d-m-Y_His').'.xlsx';
        $xlsx = new SimpleXlsxWriter;
        $xlsxPath = null;
        $downloadReady = false;

        try {
            $sheet = $xlsx->addSheet('sheet1');
            $hasRows = false;

            foreach ($this->poPendingRows($validated['date']) as $row) {
                if (! $hasRows) {
                    $xlsx->addRow(array_keys($row), true, $sheet);
                    $hasRows = true;
                }

                $xlsx->addRow(array_values($row), false, $sheet);
            }

            if (! $hasRows) {
                $xlsx->addRow(['No data found'], false, $sheet);
            }

            $xlsxPath = $xlsx->save();
            $response = response()->download(
                $xlsxPath,
                $name,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )->deleteFileAfterSend(true);

            $downloadReady = true;

            return $response;
        } finally {
            $xlsx->discard();

            if (! $downloadReady && $xlsxPath !== null && is_file($xlsxPath)) {
                unlink($xlsxPath);
            }
        }
    }

    public function exportApproval(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        abort_unless(class_exists(\ZipArchive::class), 500, 'Ekstensi PHP zip belum aktif.');

        set_time_limit(900);

        $name = 'Approval_' . Carbon::now('Asia/Jakarta')->format('d-m-Y_His') . '.xlsx';
        $xlsx = new SimpleXlsxWriter();
        $xlsxPath = null;
        $downloadReady = false;

        try {
            $sheet = $xlsx->addSheet('sheet1');
            $hasRows = false;

            foreach ($this->approvalRows($validated['date']) as $row) {
                if (!$hasRows) {
                    $xlsx->addRow(array_keys($row), true, $sheet);
                    $hasRows = true;
                }

                $xlsx->addRow(array_values($row), false, $sheet);
            }

            if (!$hasRows) {
                $xlsx->addRow(['Data Tidak Ditemukan'], false, $sheet);
            }

            $xlsxPath = $xlsx->save();
            $response = response()->download(
                $xlsxPath,
                $name,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )->deleteFileAfterSend(true);

            $downloadReady = true;

            return $response;
        } finally {
            $xlsx->discard();

            if (!$downloadReady && $xlsxPath !== null && is_file($xlsxPath)) {
                unlink($xlsxPath);
            }
        }
    }

    public function exportSalesDetail(Request $request)
    {
        $request->validate([
            'date'   => ['required', 'date_format:Y-m-d'],
            'format' => ['nullable', 'in:csv,xlsx'],
        ]);

        $date = $request->input('date');
        $user = (string) session('GROUP_ID');   // dibaca di sini, sebelum stream dimulai
        $name = 'Sales_Detail_' . Carbon::now('Asia/Jakarta')->format('d-m-Y_His');

        return $request->input('format', 'csv') === 'xlsx'
            ? $this->xlsxResponse($date, $user, $name)
            : $this->csvResponse($date, $user, $name);
    }

    public function exportSalesDetailCompare(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        abort_unless(class_exists(\ZipArchive::class), 500, 'The PHP zip extension is not enabled.');

        set_time_limit(900);

        $user = (string) session('GROUP_ID');
        $name = 'Sales_Detail_Compare_'.Carbon::now('Asia/Jakarta')->format('d-m-Y_His').'.xlsx';
        $xlsx = new SimpleXlsxWriter;
        $xlsxPath = null;
        $downloadReady = false;

        try {
            $sheet = $xlsx->addSheet('sheet1');
            $hasRows = false;

            foreach ($this->salesDetailCompareRows($validated['date'], $user) as $row) {
                if (! $hasRows) {
                    $xlsx->addRow(array_keys($row), true, $sheet);
                    $hasRows = true;
                }

                $xlsx->addRow(array_values($row), false, $sheet);
            }

            if (! $hasRows) {
                $xlsx->addRow(['No data found'], false, $sheet);
            }

            $xlsxPath = $xlsx->save();
            $response = response()->download(
                $xlsxPath,
                $name,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )->deleteFileAfterSend(true);

            $downloadReady = true;

            return $response;
        } finally {
            $xlsx->discard();

            if (! $downloadReady && $xlsxPath !== null && is_file($xlsxPath)) {
                unlink($xlsxPath);
            }
        }
    }

    /** CSV dikirim bertahap: baris ditulis ke browser begitu dibaca dari SQL Server. */
    private function csvResponse(string $date, string $user, string $name)
    {
        return response()->streamDownload(function () use ($date, $user) {
            set_time_limit(900);

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM supaya Excel membaca UTF-8
            $this->flushOutput();           // download langsung muncul di browser

            $count = 0;

            try {
                foreach ($this->salesDetailRows($date, $user) as $row) {
                    if ($count === 0) {
                        fputcsv($out, array_keys($row), self::CSV_DELIMITER, '"', '');
                    }

                    fputcsv($out, array_values($row), self::CSV_DELIMITER, '"', '');

                    if (++$count % 2000 === 0) {
                        $this->flushOutput();
                    }
                }

                if ($count === 0) {
                    fputcsv($out, ['Data Tidak Ditemukan'], self::CSV_DELIMITER, '"', '');
                }
            } catch (\Throwable $e) {
                report($e);
                fputcsv($out, ['GAGAL: data tidak lengkap, hubungi IT'], self::CSV_DELIMITER, '"', '');
            }

            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel: dibuat penuh dulu, lalu dikirim (tanpa zip). */
    private function xlsxResponse(string $date, string $user, string $name)
    {
        abort_unless(class_exists(\ZipArchive::class), 500, 'Ekstensi PHP zip belum aktif.');

        set_time_limit(900);

        $xlsx = new SimpleXlsxWriter();

        try {
            $sheet = null;

            foreach ($this->salesDetailRows($date, $user) as $row) {
                if ($sheet === null) {
                    $sheet = $xlsx->addSheet('sheet1');
                    $xlsx->addRow(array_keys($row), true, $sheet);   // header tebal
                }

                $xlsx->addRow(array_values($row), false, $sheet);
            }

            if ($sheet === null) {
                $xlsx->addRow(['Data Tidak Ditemukan'], false, $xlsx->addSheet('sheet1'));
            }
        } catch (\Throwable $e) {
            report($e);
            @unlink($xlsx->save());   // bersihkan file sementara

            return response()->json(['message' => 'Gagal mengambil data.'], 500);
        }

        return response()->download(
            $xlsx->save(),
            $name . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /** Baris dibaca satu per satu (streaming) dari SP, jadi memori tetap kecil. */
    private function salesDetailRows(string $date, string $user): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC SFIBI_DailySales_Collectibility_detail_list_PPD_NPWP_V1 @Report_Dt = ?, @user = ?'
        );

        // Angka tetap bertipe angka (bukan teks)
        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        // Format YYYYMMDD selalu dibaca benar oleh SQL Server, apa pun pengaturan bahasanya
        $stmt->execute([str_replace('-', '', $date), $user]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    private function salesDetailCompareRows(string $date, string $user): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC SFIBI_DailySales_Collectibility_detail_list_PPD_NPWP_Compare_v1 @Report_Dt = ?, @user = ?'
        );

        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        $stmt->execute([str_replace('-', '', $date), $user]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    private function approvalRows(string $date): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC SFIBI_DataApproval_Real @Report_Dt = ?'
        );

        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        $stmt->execute([str_replace('-', '', $date)]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    private function poPendingRows(string $date): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC SP_Daily_POPending_ @report_date = ?'
        );

        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        $stmt->execute([str_replace('-', '', $date)]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    private function picDealerRows(string $branch): \Generator
    {
        $stmt = DB::connection()->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC sp_PIC_Dealer @branch = ?'
        );

        if (defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $stmt->setAttribute(\PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE, true);
        }

        $stmt->execute([$branch]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    private function flushOutput(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }

        flush();
    }
}
