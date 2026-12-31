@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-line me-2"></i>Branch Score Card - National
        </h6>
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleNationalScoreCardFilter">
            <i class="fa-solid fa-filter me-1"></i><span id="toggleNationalScoreCardFilterText">Hide Filter</span>
        </button>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.hr.score-card-branch-national') }}" id="nationalScoreCardFilter" class="report-filter mb-3">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="nationalScoreCardDate" class="form-label fw-semibold">Date</label>
                    <input
                        type="date"
                        id="nationalScoreCardDate"
                        name="date"
                        class="form-control"
                        value="{{ $date }}"
                        max="{{ $maxDate }}"
                        required
                    >
                </div>
                <div class="col-lg-3 col-md-6">
                    <label for="nationalScoreCardArea" class="form-label fw-semibold">Area</label>
                    <select
                        id="nationalScoreCardArea"
                        name="area"
                        class="form-select"
                        required
                        @disabled(count($areas) === 0)
                    >
                        @foreach ($areas as $areaOption)
                            <option
                                value="{{ $areaOption->AreaName }}"
                                @selected($area === (string) $areaOption->AreaName)
                            >{{ $areaOption->area }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label for="nationalScoreCardBranch" class="form-label fw-semibold">Branch</label>
                    <select
                        id="nationalScoreCardBranch"
                        name="branch"
                        class="form-select"
                        required
                        @disabled(count($branches) === 0)
                    >
                        @foreach ($branches as $branchOption)
                            <option
                                value="{{ $branchOption->ParameterValue }}"
                                @selected($branch === (string) $branchOption->ParameterValue)
                            >{{ $branchOption->ParameterLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary" @disabled(count($areas) === 0 || count($branches) === 0)>
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.hr.score-card-branch-national') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($iframeUrl)
            <iframe
                src="{{ $iframeUrl }}"
                class="report-frame"
                title="Branch Score Card - National"
            ></iframe>
        @elseif (count($areas) === 0)
            <div class="alert alert-info text-center mb-0">
                No areas are available for your account.
            </div>
        @else
            <div class="alert alert-info text-center mb-0">
                No branches are available for the selected area.
            </div>
        @endif
    </div>
</div>

<script>
    document.getElementById('toggleNationalScoreCardFilter').addEventListener('click', function () {
        const filter = document.getElementById('nationalScoreCardFilter');
        const hidden = filter.classList.toggle('d-none');
        const frame = document.querySelector('.report-frame');

        if (frame) {
            frame.classList.toggle('full', hidden);
        }

        document.getElementById('toggleNationalScoreCardFilterText').textContent = hidden ? 'Show Filter' : 'Hide Filter';
    });

    document.getElementById('nationalScoreCardArea').addEventListener('change', function () {
        const branch = document.getElementById('nationalScoreCardBranch');
        branch.disabled = true;
        this.form.requestSubmit();
    });
</script>

@endsection
