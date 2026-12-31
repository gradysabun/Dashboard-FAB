@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-database me-2"></i>DBA Monitoring
        </h6>
    </div>

    <div class="card-body p-3">
        <div class="nav nav-tabs" role="tablist" aria-label="DBA monitoring reports">
            <button
                type="button"
                id="monitoringEodTab"
                class="nav-link {{ $activeTab === 'eod' ? 'active' : '' }}"
                role="tab"
                aria-controls="monitoringEodPanel"
                aria-selected="{{ $activeTab === 'eod' ? 'true' : 'false' }}"
                data-monitoring-tab="eod"
            >
                Monitoring EOD
            </button>
            <button
                type="button"
                id="monitoringOlpTab"
                class="nav-link {{ $activeTab === 'olp' ? 'active' : '' }}"
                role="tab"
                aria-controls="monitoringOlpPanel"
                aria-selected="{{ $activeTab === 'olp' ? 'true' : 'false' }}"
                data-monitoring-tab="olp"
            >
                Monitoring OLP
            </button>
        </div>

        <div class="tab-content pt-3">
            <section
                id="monitoringEodPanel"
                class="tab-pane fade {{ $activeTab === 'eod' ? 'show active' : '' }}"
                role="tabpanel"
                aria-labelledby="monitoringEodTab"
                @if ($activeTab !== 'eod') hidden @endif
            >
                <div class="d-flex justify-content-end mb-3">
                    <button type="button" class="btn btn-light border" data-refresh-frame="monitoringEodFrame">
                        <i class="fa-solid fa-rotate me-1"></i>Refresh
                    </button>
                </div>
                <iframe
                    id="monitoringEodFrame"
                    src="{{ $eodUrl }}"
                    class="report-frame"
                    title="Monitoring EOD"
                ></iframe>
            </section>

            <section
                id="monitoringOlpPanel"
                class="tab-pane fade {{ $activeTab === 'olp' ? 'show active' : '' }}"
                role="tabpanel"
                aria-labelledby="monitoringOlpTab"
                @if ($activeTab !== 'olp') hidden @endif
            >
                <form method="GET" action="{{ route('report.dba.monitoring-eod-olp') }}" class="report-filter mb-3">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4 col-lg-3">
                            <label for="monitoringOlpDate" class="form-label fw-semibold">Date</label>
                            <input
                                type="date"
                                id="monitoringOlpDate"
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
                        </div>
                        <div class="col-auto">
                            <button type="button" class="btn btn-light border" data-refresh-frame="monitoringOlpFrame">
                                <i class="fa-solid fa-rotate me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </form>
                <iframe
                    id="monitoringOlpFrame"
                    src="{{ $olpUrl }}"
                    class="report-frame"
                    title="Monitoring OLP"
                ></iframe>
            </section>
        </div>
    </div>
</div>

<script>
    const monitoringTabs = document.querySelectorAll('[data-monitoring-tab]');
    const monitoringPanels = {
        eod: document.getElementById('monitoringEodPanel'),
        olp: document.getElementById('monitoringOlpPanel')
    };

    monitoringTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const selectedTab = this.dataset.monitoringTab;

            monitoringTabs.forEach(function (item) {
                const isSelected = item.dataset.monitoringTab === selectedTab;
                item.classList.toggle('active', isSelected);
                item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });

            Object.keys(monitoringPanels).forEach(function (tabName) {
                const isSelected = tabName === selectedTab;
                monitoringPanels[tabName].hidden = !isSelected;
                monitoringPanels[tabName].classList.toggle('show', isSelected);
                monitoringPanels[tabName].classList.toggle('active', isSelected);
            });
        });
    });

    document.querySelectorAll('[data-refresh-frame]').forEach(function (button) {
        button.addEventListener('click', function () {
            const frame = document.getElementById(this.dataset.refreshFrame);
            frame.src = frame.getAttribute('src');
        });
    });
</script>

@endsection
