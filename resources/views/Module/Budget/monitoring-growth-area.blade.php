@extends('layouts.app')

@section('content')

<style>
    .report-card { border-radius: 10px; overflow: hidden; }
    .report-title { color: #003f88; font-weight: 700; border-left: 4px solid #003f88; }
    .report-filter { background: #f8fafc; border: 1px solid #e5eaf1; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
    .report-frame { display: block; width: 100%; border: 1px solid #e5eaf1; border-radius: 8px; height: calc(100vh - 320px); min-height: 450px; }
    .report-frame.full { height: calc(100vh - 190px); }
</style>

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-line me-2"></i>Monitoring Growth Budget Actual Area
        </h6>
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleFilter">
            <i class="fa-solid fa-filter me-1"></i><span id="toggleText">Hide Filter</span>
        </button>
    </div>

    <div class="card-body p-3">

        @if ($failed)
            <div class="alert alert-warning">Daftar area gagal dimuat. Silakan coba lagi atau hubungi IT.</div>
        @endif

        <form method="GET" action="{{ route('report.budget.monitoring-growth-area') }}" id="filterForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold">Area</label>
                    <select name="area" class="form-select" required>
                        <option value="">-- PILIH AREA --</option>
                        @foreach ($areas as $a)
                            <option value="{{ $a['AreaVal'] }}" @selected($area === (string) $a['AreaVal'])>{{ $a['AreaName'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.budget.monitoring-growth-area') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" id="reportFrame" title="Monitoring Growth Budget Actual Area"></iframe>
        @else
            <div class="alert alert-info text-center mb-0">
                Silakan pilih <b>Date</b> dan <b>Area</b>, lalu klik <b>Search</b>.
            </div>
        @endif
    </div>
</div>

<script>
    document.getElementById('toggleFilter').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const hidden = form.classList.toggle('d-none');
        const frame = document.getElementById('reportFrame');

        if (frame) frame.classList.toggle('full', hidden);
        document.getElementById('toggleText').textContent = hidden ? 'Show Filter' : 'Hide Filter';
    });
</script>

@endsection