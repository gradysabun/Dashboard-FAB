@extends('layouts.app')

@section('content')

<style>
    .report-card { border-radius: 10px; overflow: hidden; }
    .report-title { color: #003f88; font-weight: 700; border-left: 4px solid #003f88; }

    .report-table { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 11px; min-width: 1600px; color: #000; }
    .report-table th, .report-table td { border-right: 1px solid #d4d4d4; border-bottom: 1px solid #d4d4d4; padding: 5px 8px; text-align: right; white-space: nowrap; }
    .report-table thead tr:first-child th { border-top: 1px solid #d4d4d4; }

    /* Kolom pertama (deskripsi) dikunci: sel pojok header + anak pertama tiap baris tbody */
    .report-table thead tr:first-child th:first-child,
    .report-table tbody tr > :first-child {
        position: sticky; left: 0; z-index: 1; border-left: 1px solid #d4d4d4;
    }

    .report-table th.header-blue { background: #366092; color: #fff; text-align: center; }
    .report-table th.header-black { background: #000; color: #fff; text-align: center; }
    .report-table th.header-dark-grey { background: #595959; color: #fff; text-align: center; }
    .report-table tr.row-section-header td { background: #f2f2f2; font-weight: bold; text-align: left; }
    .report-table td.row-title { text-align: left; background: #fff; }
    .report-table tr.row-total td { background: #e6e6e6; font-weight: bold; }
    .report-table tbody tr.spacer-row td { border: none; background: transparent; height: 15px; }
    .report-table tbody tr.spacer-row td:first-child { position: static; }
</style>

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-file-contract me-2"></i>Laporan CFI &amp; Contract
        </h6>
    </div>

    <div class="card-body p-3">

        @if ($failed)
            <div class="alert alert-warning">Sebagian data gagal dimuat. Silakan coba lagi atau hubungi IT.</div>
        @endif

        <form method="GET" action="{{ route('report.cfi') }}" class="row g-3 align-items-end mb-3 pb-3 border-bottom">
            <div class="col-lg-3 col-md-6">
                <label class="form-label fw-semibold">Periode Laporan</label>
                <select name="period" id="monthSelect" class="form-select" required>
                    <option value="">-- Pilih Bulan --</option>
                    @foreach ($periods as $p)
                        <option value="{{ $p['value'] }}" @selected($selectedEOM === $p['value'])>{{ $p['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="branchSelect" class="form-label fw-semibold">Branch ID</label>
                <select name="branch_id" id="branchSelect" class="form-select">
                    <option value="" @selected($selectedBranch === '')>ALL_BRANCH</option>

                    @foreach ($branches as $b)
                        <option value="{{ $b }}" @selected($selectedBranch === $b )>{{ $b }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>Tampilkan Laporan
                </button>
            </div>

            @if ($selectedEOM !== '')
                <div class="col-auto ms-lg-auto">
                    <button type="button" class="btn btn-success" onclick="exportSummary()">
                        <i class="fa-solid fa-file-excel me-1"></i>Export Summary
                    </button>
                    <button type="button" class="btn btn-outline-success" id="btnExportDetail" onclick="exportDetail()">
                        <i class="fa-solid fa-file-excel me-1"></i>Export Detail (CFI &amp; ETM)
                    </button>
                </div>
            @endif
        </form>

        {{-- Dua download detail (CFI + ETM) lewat iframe tersembunyi --}}
        <form method="POST" action="{{ route('report.cfi.export-detail') }}" id="exportFormCfi" class="d-none">
            @csrf
            <input type="hidden" name="period">
            <input type="hidden" name="branch_id">
        </form>

        <form method="POST" action="{{ route('report.cfi.export-etm-detail') }}" id="exportFormEtm" class="d-none">
            @csrf
            <input type="hidden" name="period">
            <input type="hidden" name="branch_id">
        </form>

        @if ($selectedEOM !== '')
            <div class="table-responsive">
                <table id="fullDashboardTable" class="report-table"></table>
            </div>
        @else
            <div class="alert alert-info text-center mb-0">
                Silakan pilih <b>Periode Laporan</b> di atas, lalu klik tombol <b>Tampilkan Laporan</b>.
            </div>
        @endif

    </div>
</div>

<script>
    const rawDataCFI       = {{ \Illuminate\Support\Js::from($rawDataCFI) }};
    const rawDataCFIAmount = {{ \Illuminate\Support\Js::from($rawDataCFIAmount) }};
    const rawDataETM       = {{ \Illuminate\Support\Js::from($rawDataETM) }};
    const rawDataETMAmount = {{ \Illuminate\Support\Js::from($rawDataETMAmount) }};
    const selectedEOM      = {{ \Illuminate\Support\Js::from($selectedEOM) }};

    document.addEventListener("DOMContentLoaded", function () {
        if (selectedEOM) {
            renderFullDashboard(rawDataCFI, rawDataCFIAmount, rawDataETM, rawDataETMAmount, selectedEOM);
        }
    });

    function generateDynamicPeriods(eomDateString) {
        const monthShortEn = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        const monthLongId  = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

        let year, month;

        if (eomDateString) {
            const parts = eomDateString.split('-');
            year = parseInt(parts[0], 10);
            month = parseInt(parts[1], 10) - 1;
        } else {
            const today = new Date();
            year = today.getFullYear();
            month = today.getMonth();
        }

        const dateInput = new Date(year, month, 1);
        const dateMinus1Month = new Date(year, month - 1, 1);
        const dateMinus1Year = new Date(year - 1, month, 1);

        function buildPeriodObj(d) {
            const m = d.getMonth();
            const y = d.getFullYear();
            const yShort = String(y).slice(-2);
            return {
                label: `${monthShortEn[m]}-${yShort}`,
                spMatchLong: `${monthLongId[m]} ${y}`,
                spMatchShort: `${monthShortEn[m]}-${yShort}`
            };
        }

        return [buildPeriodObj(dateMinus1Year), buildPeriodObj(dateMinus1Month), buildPeriodObj(dateInput)];
    }

    function renderFullDashboard(rawDataCFI, rawDataCFIAmount, rawDataETM, rawDataETMAmount, selectedEOM) {
        const table = document.getElementById('fullDashboardTable');
        if (!table) return;

        table.innerHTML = '';

        const periodObjects = generateDynamicPeriods(selectedEOM);

        const categories = [
            { label: 'NMC', keys: ['NMC'] },
            { label: 'UMC', keys: ['UMC'] },
            { label: 'Commercial Regular', keys: ['4W_NEW_CAR_COMMERCIAL', '4W NEW CAR COMMERCIAL'] },
            { label: 'Passenger Regular', keys: ['4W_NEW_CAR_PASSENGGER', '4W NEW CAR PASSENGGER'] },
            { label: 'USED CAR', keys: ['4W USED CAR REGULER', '4W_USED_CAR_REGULER'] },
            { label: 'EX ADP', keys: ['4W USED CAR EX ADP', '4W_USED_CAR_EX_ADP'] },
            { label: 'OBM', keys: ['OBM'] },
            { label: 'Total', keys: ['TOTAL'] }
        ];

        const dashboardSections = [
            {
                sectionHeader: "No. of Contract",
                spSource: "cfi",
                rows: [
                    { title: "Beginning Active Contract", spDesc: "Beginning Active Contract" },
                    { title: "New Contract in current period", spDesc: "New Contract in current period" },
                    { title: "Early Termination", spDesc: "Early Termination" },
                    { title: "Matured Contract (Normal Completion)", spDesc: "Matured Contract (Normal Completion)" },
                    { title: "Inventory/reposses", spDesc: "Inventory/reposses" },
                    { title: "Write-Off", spDesc: "Write-Off" },
                    { title: "Ending Active Contract", spDesc: "Ending Active Contract", isTotal: true }
                ]
            },
            {
                sectionHeader: "Consumer Finance Income(in IDR Mio)",
                spSource: "cfi_amount",
                rows: [
                    { title: "Beginning Active Contract", spDesc: "Beginning Active Contract", isDecimal: true },
                    { title: "New Contract in current period", spDesc: "New Contract in current period", isDecimal: true },
                    { title: "Early Termination", spDesc: "Early Termination", isDecimal: true },
                    { title: "Matured Contract (Normal Completion)", spDesc: "Matured Contract (Normal Completion)", isDecimal: true },
                    { title: "Inventory/reposses", spDesc: "Inventory/reposses", isDecimal: true },
                    { title: "Write-Off", spDesc: "Write-Off", isDecimal: true },
                    { title: "Total CFI", spDesc: "Total CFI", isTotal: true, isCalculatedTotal: true, isDecimal: true }
                ]
            },
            {
                isTenorBlockHeader: true,
                sectionHeader: "No. of Contract",
                spSource: "etm",
                rows: [
                    { title: "06. 61 - 72 (6 Tahun)", spDesc: "06. 61 - 72 (6 Tahun)" },
                    { title: "05. 49 - 60 (5 Tahun)", spDesc: "05. 49 - 60 (5 Tahun)" },
                    { title: "04. 37 - 48 (4 Tahun)", spDesc: "04. 37 - 48 (4 Tahun)" },
                    { title: "03. 25 - 36 (3 Tahun)", spDesc: "03. 25 - 36 (3 Tahun)" },
                    { title: "02. 13 - 24 (2 Tahun)", spDesc: "02. 13 - 24 (2 Tahun)" },
                    { title: "01. 1 - 12 (1 Tahun)", spDesc: "01. 1 - 12 (1 Tahun)" },
                    { title: "Total", spDesc: "Tenor Total", isTotal: true, isCalculatedTotal: true }
                ]
            },
            {
                sectionHeader: "Early Termination - TAC Reversal (in IDR Million)",
                spSource: "etm_amount",
                rows: [
                    { title: "06. 61 - 72 (6 Tahun)", spDesc: "06. 61 - 72 (6 Tahun)", isDecimal: true },
                    { title: "05. 49 - 60 (5 Tahun)", spDesc: "05. 49 - 60 (5 Tahun)", isDecimal: true },
                    { title: "04. 37 - 48 (4 Tahun)", spDesc: "04. 37 - 48 (4 Tahun)", isDecimal: true },
                    { title: "03. 25 - 36 (3 Tahun)", spDesc: "03. 25 - 36 (3 Tahun)", isDecimal: true },
                    { title: "02. 13 - 24 (2 Tahun)", spDesc: "02. 13 - 24 (2 Tahun)", isDecimal: true },
                    { title: "01. 1 - 12 (1 Tahun)", spDesc: "01. 1 - 12 (1 Tahun)", isDecimal: true },
                    { title: "Total", spDesc: "TAC Total", isTotal: true, isCalculatedTotal: true, isDecimal: true }
                ]
            }
        ];

        const thead = document.createElement('thead');
        const tbody = document.createElement('tbody');

        // 1. Header atas (periode bulan)
        const trHead1 = document.createElement('tr');
        const thCorner = document.createElement('th');
        thCorner.rowSpan = 2;
        thCorner.style.backgroundColor = '#ffffff';
        thCorner.style.border = 'none';
        trHead1.appendChild(thCorner);

        periodObjects.forEach((pObj, idx) => {
            const th = document.createElement('th');
            th.colSpan = categories.length;
            th.className = (idx === 0) ? 'header-blue' : 'header-black';
            th.textContent = pObj.label;
            trHead1.appendChild(th);
        });
        thead.appendChild(trHead1);

        // 2. Header sub-kategori produk
        const trHead2 = document.createElement('tr');
        periodObjects.forEach((pObj, idx) => {
            categories.forEach(cat => {
                const th = document.createElement('th');
                th.className = (idx === 0) ? 'header-blue' : 'header-black';
                th.textContent = cat.label;
                trHead2.appendChild(th);
            });
        });
        thead.appendChild(trHead2);
        table.appendChild(thead);

        // 3. Isi tabel / sections
        dashboardSections.forEach((section, sIdx) => {

            if (sIdx === 2) {
                const trSpacer = document.createElement('tr');
                trSpacer.className = 'spacer-row';
                const tdSpacer = document.createElement('td');
                tdSpacer.colSpan = (periodObjects.length * categories.length) + 1;
                trSpacer.appendChild(tdSpacer);
                tbody.appendChild(trSpacer);
            }

            if (section.isTenorBlockHeader) {
                const trTenorHead = document.createElement('tr');
                const thTenor = document.createElement('th');
                thTenor.className = 'header-dark-grey';
                thTenor.textContent = 'Based on the remaining tenor';
                trTenorHead.appendChild(thTenor);

                periodObjects.forEach((pObj, idx) => {
                    const thGroup = document.createElement('th');
                    thGroup.colSpan = categories.length;
                    thGroup.className = (idx === 0) ? 'header-blue' : 'header-black';
                    thGroup.textContent = pObj.label;
                    trTenorHead.appendChild(thGroup);
                });
                tbody.appendChild(trTenorHead);

                const trTenorSub = document.createElement('tr');
                const tdSubEmpty = document.createElement('td');
                tdSubEmpty.style.backgroundColor = '#ffffff';
                tdSubEmpty.style.border = 'none';
                trTenorSub.appendChild(tdSubEmpty);

                periodObjects.forEach((pObj, idx) => {
                    categories.forEach(cat => {
                        const th = document.createElement('th');
                        th.className = (idx === 0) ? 'header-blue' : 'header-black';
                        th.textContent = cat.label;
                        trTenorSub.appendChild(th);
                    });
                });
                tbody.appendChild(trTenorSub);
            }

            const trSection = document.createElement('tr');
            trSection.className = 'row-section-header';
            const tdSecTitle = document.createElement('td');
            tdSecTitle.textContent = section.sectionHeader;
            trSection.appendChild(tdSecTitle);

            const totalCols = periodObjects.length * categories.length;
            for (let c = 0; c < totalCols; c++) {
                trSection.appendChild(document.createElement('td'));
            }
            tbody.appendChild(trSection);

            let currentSourceData = null;
            if (section.spSource === 'cfi') {
                currentSourceData = rawDataCFI;
            } else if (section.spSource === 'cfi_amount') {
                currentSourceData = rawDataCFIAmount;
            } else if (section.spSource === 'etm') {
                currentSourceData = rawDataETM;
            } else if (section.spSource === 'etm_amount') {
                currentSourceData = rawDataETMAmount;
            }

            const columnSums = {};

            section.rows.forEach(rowDef => {
                const tr = document.createElement('tr');
                if (rowDef.isTotal) tr.className = 'row-total';

                const tdTitle = document.createElement('td');
                tdTitle.className = 'row-title';
                tdTitle.textContent = rowDef.title;
                tr.appendChild(tdTitle);

                periodObjects.forEach((pObj, pIdx) => {
                    let matchRow = null;

                    if (currentSourceData) {
                        matchRow = currentSourceData.find(d => {
                            const rawDesc = d.NO_CONTRACT_DESC || d.DESCRIPTION || '';
                            if (!rawDesc || !d.PERIOD) return false;

                            const cleanRawDesc = rawDesc.trim()
                                .replace(/^TAC\s+/i, '')
                                .replace(/\s*\(CFI\)$/i, '')
                                .replace(/cfi in previous period/i, 'beginning active contract')
                                .replace(/repossess/i, 'reposses')
                                .toLowerCase();

                            const cleanTargetDesc = rowDef.spDesc.trim()
                                .replace(/^TAC\s+/i, '')
                                .replace(/\s*\(CFI\)$/i, '')
                                .replace(/cfi in previous period/i, 'beginning active contract')
                                .replace(/repossess/i, 'reposses')
                                .toLowerCase();

                            const descMatch = (cleanRawDesc === cleanTargetDesc);
                            const periodMatch =
                                d.PERIOD.trim().toLowerCase() === pObj.spMatchLong.toLowerCase() ||
                                d.PERIOD.trim().toLowerCase() === pObj.spMatchShort.toLowerCase() ||
                                d.PERIOD.trim().toLowerCase() === pObj.label.toLowerCase();

                            return descMatch && periodMatch;
                        });
                    }

                    categories.forEach((cat, cIdx) => {
                        const cellKey = `${pIdx}_${cIdx}`;
                        if (!columnSums[cellKey]) columnSums[cellKey] = 0;

                        const td = document.createElement('td');
                        let val = null;

                        if (matchRow) {
                            for (let k of cat.keys) {
                                if (matchRow[k] !== undefined && matchRow[k] !== null) {
                                    val = parseFloat(matchRow[k]);
                                    break;
                                }
                            }
                        }

                        if (val === null && rowDef.isCalculatedTotal) {
                            val = columnSums[cellKey];
                        } else if (val !== null && !isNaN(val) && !rowDef.isCalculatedTotal) {
                            columnSums[cellKey] += val;
                        }

                        td.textContent = formatValue(val, rowDef.isDecimal);
                        tr.appendChild(td);
                    });
                });

                tbody.appendChild(tr);
            });
        });

        table.appendChild(tbody);
    }

    function formatValue(val, isDecimal = false) {
        if (val === null || val === undefined || isNaN(val)) {
            return '-';
        }

        const absVal = Math.abs(val);
        const formatted = isDecimal
            ? absVal.toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
            : absVal.toLocaleString('en-US');

        return val < 0 ? `(${formatted})` : formatted;
    }

    // Export detail: kedua SP jalan paralel, download dipicu bersamaan setelah keduanya selesai
    async function exportDetail() {
        const period = document.getElementById('monthSelect').value;
        const branch = document.getElementById('branchSelect').value;
        const btn = document.getElementById('btnExportDetail');
        const label = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan 2 file...';

        try {
            const results = await Promise.allSettled(
                ['exportFormCfi', 'exportFormEtm'].map(id => fetchExport(id, period, branch))
            );

            results.filter(r => r.status === 'fulfilled')
                .forEach(r => saveBlob(r.value.blob, r.value.name));

            if (results.some(r => r.status === 'rejected')) {
                alert('Sebagian file gagal dibuat. Cek storage/logs/laravel.log.');
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = label;
        }
    }

    async function fetchExport(formId, period, branch) {
        const form = document.getElementById(formId);
        form.querySelector('[name=period]').value = period;
        form.querySelector('[name=branch_id]').value = branch;

        const res = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const cd = res.headers.get('Content-Disposition') || '';
        const m = cd.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);

        return { blob: await res.blob(), name: m ? decodeURIComponent(m[1]) : 'detail.xlsx' };
    }

    function saveBlob(blob, name) {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(a.href), 10000);
    }

    // Export summary: tabel kecil, tetap dari HTML dashboard
    function exportSummary() {
        let filename = 'LAPORAN_CFI_SUMMARY';

        if (selectedEOM) {
            const monthNamesUpper = ["JANUARI", "FEBRUARI", "MARET", "APRIL", "MEI", "JUNI", "JULI", "AGUSTUS", "SEPTEMBER", "OKTOBER", "NOVEMBER", "DESEMBER"];
            const parts = selectedEOM.split('-');
            const monthIdx = parseInt(parts[1], 10) - 1;
            if (parts.length >= 2 && monthIdx >= 0 && monthIdx < 12) {
                filename = `LAPORAN_CFI_${monthNamesUpper[monthIdx]}_${parts[0]}_SUMMARY`;
            }
        }

        const table = document.getElementById('fullDashboardTable');
        if (!table) return;

        const htmlSummary = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head>
                <meta charset="UTF-8">
                <style>
                    table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11px; }
                    th, td { border: 1px solid #d4d4d4; padding: 4px 8px; text-align: right; }
                    .header-blue { background-color: #366092; color: #ffffff; text-align: center; font-weight: bold; }
                    .header-black { background-color: #000000; color: #ffffff; text-align: center; font-weight: bold; }
                    .header-dark-grey { background-color: #595959; color: #ffffff; text-align: center; font-weight: bold; }
                    .row-section-header td { background-color: #f2f2f2; font-weight: bold; text-align: left; }
                    .row-title { text-align: left !important; }
                    .row-total td { background-color: #e6e6e6; font-weight: bold; }
                </style>
            </head>
            <body>${table.outerHTML}</body>
            </html>`;

        const blob = new Blob(['\ufeff' + htmlSummary], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
</script>

@endsection