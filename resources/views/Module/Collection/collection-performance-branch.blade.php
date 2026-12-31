@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-line me-2"></i>Collection Performance by Branch
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.collection.performance-branch') }}" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-2 col-md-6">
                    <label for="collectionPerformanceDate" class="form-label fw-semibold">Date</label>
                    <input
                        type="date"
                        id="collectionPerformanceDate"
                        name="date"
                        class="form-control"
                        value="{{ $date }}"
                        max="{{ $maxDate }}"
                        required
                    >
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionPerformanceArea" class="form-label fw-semibold">Area</label>
                    <select id="collectionPerformanceArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionPerformanceBranch" class="form-label fw-semibold">Branch</label>
                    <select id="collectionPerformanceBranch" name="branch" class="form-select" required @disabled(count($branches) === 0)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->BranchName }}" @selected($selectedBranch === (string) $branch->BranchName)>
                                {{ $branch->branch }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionPerformanceStatus" class="form-label fw-semibold">Status</label>
                    <select id="collectionPerformanceStatus" name="status" class="form-select" required @disabled(count($statuses) === 0)>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->ParameterValue }}" @selected($selectedStatus === (string) $status->ParameterValue)>
                                {{ $status->ParameterLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionPerformanceStatusOd" class="form-label fw-semibold">Status OD</label>
                    <select id="collectionPerformanceStatusOd" name="statusOD" class="form-select" required>
                        @foreach (['OD1', 'OD2'] as $statusOd)
                            <option value="{{ $statusOd }}" @selected($selectedStatusOd === $statusOd)>{{ $statusOd }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.collection.performance-branch') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="collectionPerformanceMessage" aria-live="polite">
            @if (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available.</div>
            @elseif (count($branches) === 0)
                <div class="alert alert-info text-center">No branches are available for this area.</div>
            @elseif (count($statuses) === 0)
                <div class="alert alert-info text-center">No statuses are available.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" title="Collection Performance by Branch"></iframe>
        @endif
    </div>
</div>

<script>
    const collectionPerformanceArea = document.getElementById('collectionPerformanceArea');
    const collectionPerformanceBranch = document.getElementById('collectionPerformanceBranch');
    const collectionPerformanceMessage = document.getElementById('collectionPerformanceMessage');
    const collectionPerformanceOptionsUrl = @json(route('report.collection.performance-branch.options'));

    collectionPerformanceArea.addEventListener('change', async function () {
        collectionPerformanceBranch.replaceChildren();
        collectionPerformanceBranch.disabled = true;
        collectionPerformanceMessage.replaceChildren();

        try {
            const query = new URLSearchParams({ area: this.value });
            const response = await fetch(`${collectionPerformanceOptionsUrl}?${query.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Unable to load branches for this area.');
            }

            const result = await response.json();
            result.branches.forEach(function (branch) {
                collectionPerformanceBranch.add(new Option(branch.label, branch.value));
            });

            collectionPerformanceBranch.disabled = result.branches.length === 0;

            if (result.branches.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = 'No branches are available for this area.';
                collectionPerformanceMessage.appendChild(alert);
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            collectionPerformanceMessage.appendChild(alert);
        }
    });
</script>

@endsection
