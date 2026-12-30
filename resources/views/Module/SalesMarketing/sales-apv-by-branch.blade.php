@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-column me-2"></i>Sales Approval by Branch
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.salesmarketing.apv-by-branch') }}" id="salesApvByBranchForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="salesApvBranchDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="salesApvBranchDate" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="branchUnitBusiness" class="form-label fw-semibold">Business Unit</label>
                    <select id="branchUnitBusiness" name="unit_business" class="form-select" required @disabled(count($units) === 0)>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->PortFolio }}" @selected($selectedUnit === (string) $unit->PortFolio)>
                                {{ $unit->Unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="salesApvBranchArea" class="form-label fw-semibold">Area</label>
                    <select id="salesApvBranchArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="salesApvBranch" class="form-label fw-semibold">Branch</label>
                    <select id="salesApvBranch" name="branch" class="form-select" required @disabled(count($branches) === 0)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->BranchName }}" @selected($selectedBranch === (string) $branch->BranchName)>
                                {{ $branch->branch }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.salesmarketing.apv-by-branch') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="salesApvByBranchMessage" aria-live="polite">
            @if (count($units) === 0)
                <div class="alert alert-info text-center">No business units are available for your account.</div>
            @elseif (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available for this business unit.</div>
            @elseif (count($branches) === 0)
                <div class="alert alert-info text-center">No branches are available for this area.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" id="salesApvByBranchFrame" title="Sales Approval by Branch"></iframe>
        @endif
    </div>
</div>

<script>
    const branchUnitBusinessSelect = document.getElementById('branchUnitBusiness');
    const salesApvBranchAreaSelect = document.getElementById('salesApvBranchArea');
    const salesApvBranchSelect = document.getElementById('salesApvBranch');
    const salesApvByBranchMessage = document.getElementById('salesApvByBranchMessage');
    const salesApvByBranchOptionsUrl = @json(route('report.salesmarketing.apv-by-branch.options'));

    async function updateBranchFilters(area = '') {
        salesApvBranchAreaSelect.replaceChildren();
        salesApvBranchSelect.replaceChildren();
        salesApvBranchAreaSelect.disabled = true;
        salesApvBranchSelect.disabled = true;
        salesApvByBranchMessage.replaceChildren();

        try {
            const query = new URLSearchParams({ unit_business: branchUnitBusinessSelect.value });

            if (area !== '') {
                query.set('area', area);
            }

            const response = await fetch(`${salesApvByBranchOptionsUrl}?${query.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Unable to load area and branch options.');
            }

            const result = await response.json();

            result.areas.forEach(function (item) {
                salesApvBranchAreaSelect.add(new Option(item.label, item.value, false, item.value === result.selectedArea));
            });

            result.branches.forEach(function (item) {
                salesApvBranchSelect.add(new Option(item.label, item.value));
            });

            salesApvBranchAreaSelect.disabled = result.areas.length === 0;
            salesApvBranchSelect.disabled = result.branches.length === 0;

            if (result.areas.length === 0 || result.branches.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = result.areas.length === 0
                    ? 'No areas are available for this business unit.'
                    : 'No branches are available for this area.';
                salesApvByBranchMessage.appendChild(alert);
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            salesApvByBranchMessage.appendChild(alert);
        }
    }

    branchUnitBusinessSelect.addEventListener('change', function () {
        updateBranchFilters();
    });

    salesApvBranchAreaSelect.addEventListener('change', function () {
        updateBranchFilters(this.value);
    });
</script>

@endsection
