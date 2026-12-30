<?php

namespace App\Http\Controllers;

use App\Models\ReportCfiModel;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportCfiController extends Controller
{
    private const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct(private ReportCfiModel $cfi)
    {
    }

    public function index(Request $request)
    {
        $request->validate([
            'period'    => ['nullable', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedEOM    = (string) $request->input('period', '');
        $branch      = $this->branchOrNull($request);  

        $branches = $this->cfi->branches();

        $summary = $selectedEOM !== ''
            ? $this->cfi->summary($selectedEOM, $branch)
            : ['rawDataCFI' => [], 'rawDataCFIAmount' => [], 'rawDataETM' => [], 'rawDataETMAmount' => []];

        return view('module.accounting.report-cfi', $summary + [
            'periods'        => $this->periods(),
            'branches'       => $branches,
            'selectedEOM'    => $selectedEOM,
            'selectedBranch' => $branch ?? '',
            'failed'         => $this->cfi->failed(),
        ]);
    }
    private function branchOrNull(Request $request): ?string
    {
        $branch = (string) $request->input('branch_id', '');

        return in_array($branch, ['', '%'], true) ? null : $branch;
    }
    public function exportDetail(Request $request)
    {
        return $this->downloadDetail(
            $request, 'LAPORAN_CFI',
            fn ($branch, $eom) => $this->cfi->detailRows($branch, $eom),
            'PERIOD'
        );
    }
    public function exportEtmDetail(Request $request)
    {
        return $this->downloadDetail(
            $request, 'LAPORAN_ETM',
            fn ($branch, $eom) => $this->cfi->etmDetailRows($branch, $eom),
            'PERIOD'
        );
    }
    private function downloadDetail(Request $request, string $prefix, \Closure $source, string $splitColumn)
    {
        $request->validate([
            'period'    => ['required', 'date_format:Y-m-d'],
            'branch_id' => ['nullable', 'string', 'max:100'],
        ]);

        abort_unless(class_exists(\ZipArchive::class), 500, 'Ekstensi PHP zip belum aktif.');

        set_time_limit(300);

        $eom = $request->input('period');

        // ALL_BRANCH (nilai '%' atau kosong) dikirim ke SP sebagai NULL
        $branchInput = (string) $request->input('branch_id', '');
        $branch      = in_array($branchInput, ['', '%'], true) ? null : $branchInput;

        $xlsx = new SimpleXlsxWriter();

        $t0 = microtime(true);
        try {
            $rows = $source($branch, $eom);
            $rows = is_array($rows) ? $rows : iterator_to_array($rows, false);
            $t1 = microtime(true);

            $this->writeSplitBySheet($xlsx, $rows, $splitColumn);
            $t2 = microtime(true);
        } catch (\Throwable $e) {
            report($e);
            $xlsx->addRow(['Gagal menjalankan query. Hubungi IT.'], false, $xlsx->addSheet('Error'));
        }

        $path = $xlsx->save();
        $t3 = microtime(true);

        \Log::info(sprintf(
            'CFI export rows=%d fetch=%.1fs write=%.1fs save=%.1fs peak_mem=%dMB',
            isset($rows) ? count($rows) : 0,
            ($t1 ?? $t0) - $t0, ($t2 ?? $t0) - ($t1 ?? $t0), $t3 - ($t2 ?? $t0),
            memory_get_peak_usage(true) / 1048576
        ));

        return response()->download(
            $path,
            $this->detailFilename($prefix, $eom, $branch),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function detailFilename(string $prefix, string $eom, ?string $branch): string
    {
        $date = Carbon::createFromFormat('Y-m-d', $eom);
        $safeBranch = $branch === null
            ? 'ALL_BRANCH'
            : preg_replace('/[^A-Za-z0-9_\-]+/', '_', $branch);

        return sprintf(
            '%s_%s_%d_DETAIL_%s.xlsx',
            $prefix,
            strtoupper(self::MONTHS[$date->month - 1]),
            $date->year,
            $safeBranch
        );
    }

    private function writeSplitBySheet(SimpleXlsxWriter $xlsx, iterable $rows, string $splitColumn): void
    {
        $map = [];
        $headers = null;
        $descKey = null;

        foreach ($rows as $row) {
            if ($headers === null) {
                $headers = array_keys($row);
                foreach ($headers as $k) {
                    if (strcasecmp($k, $splitColumn) === 0) {
                        $descKey = $k;
                        break;
                    }
                }
            }

            $desc = $descKey !== null ? trim((string) $row[$descKey]) : 'Detail';
            if ($desc === '') {
                $desc = 'Tanpa Period';
            }

            if (!isset($map[$desc])) {
                $map[$desc] = $xlsx->addSheet($desc);
                $xlsx->addRow($headers, true, $map[$desc]);
            }
            if (isset($row['AMOUNT']) && is_numeric($row['AMOUNT'])) {
                $row['AMOUNT'] = (float) $row['AMOUNT'];
            }
            $xlsx->addRow(array_values($row), false, $map[$desc]);
        }

        if ($headers === null) {
            $xlsx->addRow(['Data Tidak Ditemukan'], false, $xlsx->addSheet('Data'));
        }
    }
    /** Pilihan periode: akhir bulan lalu mundur sampai 2024. */
    private function periods(): array
    {
        $list = [];
        $d = Carbon::now('Asia/Jakarta')->startOfMonth()->subDay();

        while ($d->year >= 2024) {
            $list[] = [
                'value' => $d->format('Y-m-d'),
                'label' => self::MONTHS[$d->month - 1] . ' ' . $d->year,
            ];
            $d = $d->copy()->startOfMonth()->subDay();
        }

        return $list;
    }
}