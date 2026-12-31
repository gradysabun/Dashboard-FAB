@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-column me-2"></i>Area Score Card
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.hr.area-score-card') }}" class="report-filter mb-3">
            <div class="row g-3 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label for="areaScoreCardDate" class="form-label fw-semibold">Date</label>
                    <input
                        type="date"
                        id="areaScoreCardDate"
                        name="date"
                        class="form-control"
                        value="{{ $date }}"
                        max="{{ $maxDate }}"
                        required
                    >
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.hr.area-score-card') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="report-frame-zoom-container">
            <iframe
                src="{{ $iframeUrl }}"
                class="report-frame report-frame--zoomed"
                title="Area Score Card"
            ></iframe>
        </div>
    </div>
</div>

@endsection
