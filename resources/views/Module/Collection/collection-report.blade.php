@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-clipboard-list me-2"></i>{{ $reportTitle }}
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route($reportRoute) }}" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="collectionReportDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="collectionReportDate" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionReportPortfolio" class="form-label fw-semibold">{{ $portfolioLabel }}</label>
                    <select id="collectionReportPortfolio" name="unit_business" class="form-select" required>
                        @foreach ($portfolios as $value => $label)
                            <option value="{{ $value }}" @selected($selectedPortfolio === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionReportArea" class="form-label fw-semibold">Area</label>
                    <select id="collectionReportArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="collectionReportBranch" class="form-label fw-semibold">Branch</label>
                    <select id="collectionReportBranch" name="branch" class="form-select" required @disabled(count($branches) === 0)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->BranchName }}" @selected($selectedBranch === (string) $branch->BranchName)>
                                {{ $branch->{$branchLabel} }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if (count($viewTypes) > 0)
                    <div class="col-lg-1 col-md-6">
                        <label for="collectionReportView" class="form-label fw-semibold">View by</label>
                        <select id="collectionReportView" name="view" class="form-select">
                            @foreach ($viewTypes as $viewType)
                                <option value="{{ $viewType }}" @selected($reportView === $viewType)>{{ $viewType }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route($reportRoute) }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="collectionReportMessage" aria-live="polite">
            @if (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available for this portfolio.</div>
            @elseif (count($branches) === 0)
                <div class="alert alert-info text-center">No branches are available for this area.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" title="{{ $reportTitle }}"></iframe>
        @endif
    </div>
</div>

<script>
    const collectionPortfolioSelect = document.getElementById('collectionReportPortfolio');
    const collectionAreaSelect = document.getElementById('collectionReportArea');
    const collectionBranchSelect = document.getElementById('collectionReportBranch');
    const collectionReportMessage = document.getElementById('collectionReportMessage');
    const collectionOptionsUrl = @json(route($optionsRoute));

    async function updateCollectionFilters(area = '') {
        collectionAreaSelect.replaceChildren();
        collectionBranchSelect.replaceChildren();
        collectionAreaSelect.disabled = true;
        collectionBranchSelect.disabled = true;
        collectionReportMessage.replaceChildren();

        try {
            const query = new URLSearchParams({ unit_business: collectionPortfolioSelect.value });

            if (area !== '') {
                query.set('area', area);
            }

            const response = await fetch(`${collectionOptionsUrl}?${query.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Unable to load area and branch options.');
            }

            const result = await response.json();

            result.areas.forEach(function (item) {
                collectionAreaSelect.add(new Option(item.label, item.value, false, item.value === result.selectedArea));
            });

            result.branches.forEach(function (item) {
                collectionBranchSelect.add(new Option(item.label, item.value));
            });

            collectionAreaSelect.disabled = result.areas.length === 0;
            collectionBranchSelect.disabled = result.branches.length === 0;

            if (result.areas.length === 0 || result.branches.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = result.areas.length === 0
                    ? 'No areas are available for this portfolio.'
                    : 'No branches are available for this area.';
                collectionReportMessage.appendChild(alert);
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            collectionReportMessage.appendChild(alert);
        }
    }

    collectionPortfolioSelect.addEventListener('change', function () {
        updateCollectionFilters();
    });

    collectionAreaSelect.addEventListener('change', function () {
        updateCollectionFilters(this.value);
    });
</script>

@endsection
