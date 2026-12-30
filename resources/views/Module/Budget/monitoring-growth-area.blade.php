@extends('layouts.app')

@section('content')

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
            <div class="alert alert-warning">The area list could not be loaded. Please try again or contact IT.</div>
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
                        <option value="">-- SELECT AREA --</option>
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
                Select a <b>Date</b> and <b>Area</b>, then click <b>Search</b>.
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