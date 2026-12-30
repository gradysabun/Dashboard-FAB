@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-clipboard-list me-2"></i>Daily Work Order by Branch
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.collection.daily-wo') }}" id="dailyWoForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="dailyWoDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="dailyWoDate" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="dailyWoPortfolio" class="form-label fw-semibold">Portfolio</label>
                    <select id="dailyWoPortfolio" name="unit_business" class="form-select" required>
                        @foreach ($portfolios as $value => $label)
                            <option value="{{ $value }}" @selected($selectedPortfolio === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="dailyWoArea" class="form-label fw-semibold">Area</label>
                    <select id="dailyWoArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="dailyWoBranch" class="form-label fw-semibold">Branch</label>
                    <select id="dailyWoBranch" name="branch" class="form-select" required @disabled(count($branches) === 0)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->BranchName }}" @selected($selectedBranch === (string) $branch->BranchName)>
                                {{ $branch->branch }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-1 col-md-6">
                    <label for="dailyWoView" class="form-label fw-semibold">View by</label>
                    <select id="dailyWoView" name="view" class="form-select">
                        <option value="Unit" @selected($reportView === 'Unit')>Unit</option>
                        <option value="Amount" @selected($reportView === 'Amount')>Amount</option>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.collection.daily-wo') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="dailyWoMessage" aria-live="polite">
            @if (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available for this portfolio.</div>
            @elseif (count($branches) === 0)
                <div class="alert alert-info text-center">No branches are available for this area.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" id="dailyWoFrame" title="Daily Work Order by Branch"></iframe>
        @endif
    </div>
</div>

<script>
    const dailyWoPortfolioSelect = document.getElementById('dailyWoPortfolio');
    const dailyWoAreaSelect = document.getElementById('dailyWoArea');
    const dailyWoBranchSelect = document.getElementById('dailyWoBranch');
    const dailyWoMessage = document.getElementById('dailyWoMessage');
    const dailyWoOptionsUrl = @json(route('report.collection.daily-wo.options'));

    async function updateDailyWoFilters(area = '') {
        dailyWoAreaSelect.replaceChildren();
        dailyWoBranchSelect.replaceChildren();
        dailyWoAreaSelect.disabled = true;
        dailyWoBranchSelect.disabled = true;
        dailyWoMessage.replaceChildren();

        try {
            const query = new URLSearchParams({ unit_business: dailyWoPortfolioSelect.value });

            if (area !== '') {
                query.set('area', area);
            }

            const response = await fetch(`${dailyWoOptionsUrl}?${query.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Unable to load area and branch options.');
            }

            const result = await response.json();

            result.areas.forEach(function (item) {
                dailyWoAreaSelect.add(new Option(item.label, item.value, false, item.value === result.selectedArea));
            });

            result.branches.forEach(function (item) {
                dailyWoBranchSelect.add(new Option(item.label, item.value));
            });

            dailyWoAreaSelect.disabled = result.areas.length === 0;
            dailyWoBranchSelect.disabled = result.branches.length === 0;

            if (result.areas.length === 0 || result.branches.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = result.areas.length === 0
                    ? 'No areas are available for this portfolio.'
                    : 'No branches are available for this area.';
                dailyWoMessage.appendChild(alert);
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            dailyWoMessage.appendChild(alert);
        }
    }

    dailyWoPortfolioSelect.addEventListener('change', function () {
        updateDailyWoFilters();
    });

    dailyWoAreaSelect.addEventListener('change', function () {
        updateDailyWoFilters(this.value);
    });
</script>

@endsection
