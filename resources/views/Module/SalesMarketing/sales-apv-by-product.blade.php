@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-column me-2"></i>Sales Approval by Product
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.salesmarketing.apv-by-product') }}" id="salesApvByProductForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="salesApvProductDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="salesApvProductDate" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="productUnitBusiness" class="form-label fw-semibold">Business Unit</label>
                    <select id="productUnitBusiness" name="unit_business" class="form-select" required @disabled(count($units) === 0)>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->PortFolio }}" @selected($selectedUnit === (string) $unit->PortFolio)>
                                {{ $unit->Unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="salesApvProductArea" class="form-label fw-semibold">Area</label>
                    <select id="salesApvProductArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label for="salesApvProductBranch" class="form-label fw-semibold">Branch</label>
                    <select id="salesApvProductBranch" name="branch" class="form-select" required @disabled(count($branches) === 0)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->BranchName }}" @selected($selectedBranch === (string) $branch->BranchName)>
                                {{ $branch->Branch }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.salesmarketing.apv-by-product') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="salesApvByProductMessage" aria-live="polite">
            @if (count($units) === 0)
                <div class="alert alert-info text-center">No business units are available for your account.</div>
            @elseif (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available for this business unit.</div>
            @elseif (count($branches) === 0)
                <div class="alert alert-info text-center">No branches are available for this area.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" id="salesApvByProductFrame" title="Sales Approval by Product"></iframe>
        @endif
    </div>
</div>

<script>
    const productUnitBusinessSelect = document.getElementById('productUnitBusiness');
    const salesApvProductAreaSelect = document.getElementById('salesApvProductArea');
    const salesApvProductBranchSelect = document.getElementById('salesApvProductBranch');
    const salesApvByProductMessage = document.getElementById('salesApvByProductMessage');
    const salesApvByProductOptionsUrl = @json(route('report.salesmarketing.apv-by-product.options'));

    async function updateProductFilters(area = '') {
        salesApvProductAreaSelect.replaceChildren();
        salesApvProductBranchSelect.replaceChildren();
        salesApvProductAreaSelect.disabled = true;
        salesApvProductBranchSelect.disabled = true;
        salesApvByProductMessage.replaceChildren();

        try {
            const query = new URLSearchParams({ unit_business: productUnitBusinessSelect.value });

            if (area !== '') {
                query.set('area', area);
            }

            const response = await fetch(`${salesApvByProductOptionsUrl}?${query.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                throw new Error('Unable to load area and branch options.');
            }

            const result = await response.json();

            result.areas.forEach(function (item) {
                salesApvProductAreaSelect.add(new Option(item.label, item.value, false, item.value === result.selectedArea));
            });

            result.branches.forEach(function (item) {
                salesApvProductBranchSelect.add(new Option(item.label, item.value));
            });

            salesApvProductAreaSelect.disabled = result.areas.length === 0;
            salesApvProductBranchSelect.disabled = result.branches.length === 0;

            if (result.areas.length === 0 || result.branches.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = result.areas.length === 0
                    ? 'No areas are available for this business unit.'
                    : 'No branches are available for this area.';
                salesApvByProductMessage.appendChild(alert);
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            salesApvByProductMessage.appendChild(alert);
        }
    }

    productUnitBusinessSelect.addEventListener('change', function () {
        updateProductFilters();
    });

    salesApvProductAreaSelect.addEventListener('change', function () {
        updateProductFilters(this.value);
    });
</script>

@endsection
