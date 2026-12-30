@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-building-columns me-2"></i>Report Budget Branch Non Alloc Yearly
        </h6>
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleFilter">
            <i class="fa-solid fa-filter me-1"></i><span id="toggleText">Hide Filter</span>
        </button>
    </div>

    <div class="card-body p-3">

        @if ($failed)
            <div class="alert alert-warning">The cost center list could not be loaded. Please try again or contact IT.</div>
        @endif

        <form method="GET" action="{{ route('report.budget.branch-non-alloc-yearly') }}" id="filterForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-4 col-md-6">
                    <label class="form-label fw-semibold">Cost Center</label>
                    <select name="cost" class="form-select" required>
                        @foreach ($costCenters as $c)
                            <option value="{{ $c['ParameterValue'] }}" @selected($cost === (string) $c['ParameterValue'])>{{ $c['ParameterLabel'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.budget.branch-non-alloc-yearly') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($iframeUrl)
            {{-- Iframe sengaja 200% lebar; kontainer ini yang di-scroll ke samping --}}
            <div class="table-responsive border rounded">
                <iframe src="{{ $iframeUrl }}" class="report-frame" scrolling="no" title="Report Budget Branch Non Alloc Yearly"></iframe>
            </div>
        @else
            <div class="alert alert-info text-center mb-0">
                No cost center is available for this user.
            </div>
        @endif
    </div>
</div>

<script>
    document.getElementById('toggleFilter').addEventListener('click', function () {
        const hidden = document.getElementById('filterForm').classList.toggle('d-none');
        document.getElementById('toggleText').textContent = hidden ? 'Show Filter' : 'Hide Filter';
    });
</script>

@endsection