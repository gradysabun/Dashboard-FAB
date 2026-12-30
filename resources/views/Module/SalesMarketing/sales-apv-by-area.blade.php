@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-chart-column me-2"></i>Sales Approval by Area
        </h6>
    </div>

    <div class="card-body p-3">
        <form method="GET" action="{{ route('report.salesmarketing.apv-by-area') }}" id="salesApvByAreaForm" class="report-filter">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="salesApvDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="salesApvDate" name="date" class="form-control" value="{{ $date }}" max="{{ $maxDate }}" required>
                </div>

                <div class="col-lg-4 col-md-6">
                    <label for="unitBusiness" class="form-label fw-semibold">Business Unit</label>
                    <select id="unitBusiness" name="unit_business" class="form-select" required>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->PortFolio }}" @selected($selectedUnit === (string) $unit->PortFolio)>
                                {{ $unit->Unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="salesApvArea" class="form-label fw-semibold">Area</label>
                    <select id="salesApvArea" name="area" class="form-select" required @disabled(count($areas) === 0)>
                        @foreach ($areas as $area)
                            <option value="{{ $area->AreaName }}" @selected($selectedArea === (string) $area->AreaName)>
                                {{ $area->area }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-magnifying-glass me-1"></i>Search
                    </button>
                    <a href="{{ route('report.salesmarketing.apv-by-area') }}" class="btn btn-light border">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </div>
        </form>

        <div id="salesApvByAreaMessage" aria-live="polite">
            @if (count($units) === 0)
                <div class="alert alert-info text-center">No business units are available for your account.</div>
            @elseif (count($areas) === 0)
                <div class="alert alert-info text-center">No areas are available for this business unit.</div>
            @endif
        </div>

        @if ($iframeUrl)
            <iframe src="{{ $iframeUrl }}" class="report-frame" id="salesApvByAreaFrame" title="Sales Approval by Area"></iframe>
        @endif
    </div>
</div>

<script>
    const unitBusinessSelect = document.getElementById('unitBusiness');
    const salesApvAreaSelect = document.getElementById('salesApvArea');
    const salesApvByAreaMessage = document.getElementById('salesApvByAreaMessage');

    unitBusinessSelect.addEventListener('change', async function () {
        salesApvAreaSelect.replaceChildren();
        salesApvAreaSelect.disabled = true;
        salesApvByAreaMessage.replaceChildren();

        try {
            const response = await fetch(
                `{{ route('report.salesmarketing.apv-by-area.areas') }}?unit_business=${encodeURIComponent(this.value)}`,
                { headers: { 'Accept': 'application/json' } }
            );

            if (!response.ok) {
                throw new Error('Unable to load areas for this business unit.');
            }

            const result = await response.json();

            result.areas.forEach(function (area) {
                salesApvAreaSelect.add(new Option(area.label, area.value));
            });

            if (result.areas.length === 0) {
                const alert = document.createElement('div');
                alert.className = 'alert alert-info text-center';
                alert.textContent = 'No areas are available for this business unit.';
                salesApvByAreaMessage.appendChild(alert);
            } else {
                salesApvAreaSelect.disabled = false;
            }
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger';
            alert.textContent = error.message;
            salesApvByAreaMessage.appendChild(alert);
        }
    });
</script>

@endsection
