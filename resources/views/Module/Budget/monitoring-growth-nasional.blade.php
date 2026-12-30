@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-line me-2"></i>National Budget vs. Actual Growth Monitoring
        </h6>
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleFilter">
            <i class="fa-solid fa-filter me-1"></i><span id="toggleText">Hide Filter</span>
        </button>
    </div>

    <div class="card-body p-3">

        <form method="GET" action="{{ route('report.budget.monitoring-growth-nasional') }}" id="filterForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.budget.monitoring-growth-nasional') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <iframe src="{{ $iframeUrl }}" class="report-frame" id="reportFrame" title="National Budget vs. Actual Growth Monitoring"></iframe>
    </div>
</div>

<script>
    document.getElementById('toggleFilter').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const hidden = form.classList.toggle('d-none');

        document.getElementById('reportFrame').classList.toggle('full', hidden);
        document.getElementById('toggleText').textContent = hidden ? 'Show Filter' : 'Hide Filter';
    });
</script>

@endsection