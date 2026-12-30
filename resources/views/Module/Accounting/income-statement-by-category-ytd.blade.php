@extends('layouts.app')

@section('content')

<style>
    .report-card { border-radius: 10px; overflow: hidden; }
    .report-title { color: #003f88; font-weight: 700; border-left: 4px solid #003f88; }
    .report-filter { background: #f8fafc; border: 1px solid #e5eaf1; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
    .report-frame { display: block; width: 100%; border: 1px solid #e5eaf1; border-radius: 8px; height: calc(100vh - 380px); min-height: 450px; }
    .report-frame.full { height: calc(100vh - 190px); }
</style>

@php
    $reportUrl = $reportPrefix . '/BI_REPORT_DEPLOY/FinnanceAccounting/income-statement-by-category-ytd.aspx?' . http_build_query([
        'ReportDate' => $ReportDate,
        'Level'      => $Level,
        'unitbisnis' => $unitbisnis,
        'BranchID'   => $BranchID,
    ]);
@endphp

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-layer-group me-2"></i>Income Statement By Category YTD
        </h6>
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleFilter">
            <i class="fa-solid fa-filter me-1"></i><span id="toggleText">Hide Filter</span>
        </button>
    </div>

    <div class="card-body p-3">

        <form method="GET" action="{{ route('report.accounting.income-statement-by-category-ytd') }}" id="filterForm" class="report-filter">
            <div class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="ReportDate" class="form-control" value="{{ $ReportDate }}" max="{{ $maxDate }}">
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">View Level</label>
                    <select name="Level" class="form-select">
                        <option value="1" @selected($Level == '1')>1-COA Category</option>
                        <option value="2" @selected($Level == '2')>2-COA Group Header</option>
                        <option value="3" @selected($Level == '3')>3-COA Group</option>
                        <option value="4" @selected($Level == '4')>4-COA Sub Group</option>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Unit Bisnis</label>
                    <select name="unitbisnis" id="unitbisnis" class="form-select">
                        @foreach ($units as $u)
                            <option value="{{ $u->ParameterValue }}" @selected($unitbisnis == $u->ParameterValue)>{{ $u->ParameterLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Branch</label>
                    <select name="BranchID" id="BranchID" class="form-select">
                        @foreach ($branches as $b)
                            <option value="{{ $b->ParameterValue }}" @selected($BranchID == $b->ParameterValue)>{{ $b->ParameterLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="text-end mt-3">
                <a href="{{ route('report.accounting.income-statement-by-category-ytd') }}" class="btn btn-light border">
                    <i class="fa-solid fa-rotate-left me-1"></i>Reset
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                </button>
            </div>
        </form>

        <iframe src="{{ $reportUrl }}" class="report-frame" id="reportFrame" title="Income Statement By Category YTD"></iframe>
    </div>
</div>

<script>
    const unit = document.getElementById('unitbisnis');
    const branch = document.getElementById('BranchID');

    // Unit Bisnis berubah -> isi ulang Branch (endpoint dari halaman by-category)
    unit.addEventListener('change', async function () {
        branch.innerHTML = '';

        try {
            const res = await fetch(`{{ route('report.accounting.income-statement-by-category.branches') }}?unitbisnis=${encodeURIComponent(unit.value)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const rows = await res.json();

            if (unit.value !== '') {
                branch.add(new Option('--SILAHKAN PILIH--', '%'));
            }
            rows.forEach(r => branch.add(new Option(r.ParameterLabel, r.ParameterValue)));
        } catch (e) {
            branch.add(new Option('Gagal memuat branch', ''));
        }
    });

    // Hide / Show filter
    document.getElementById('toggleFilter').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const hidden = form.classList.toggle('d-none');

        document.getElementById('reportFrame').classList.toggle('full', hidden);
        document.getElementById('toggleText').textContent = hidden ? 'Show Filter' : 'Hide Filter';
    });
</script>

@endsection