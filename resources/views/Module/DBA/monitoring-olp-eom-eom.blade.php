@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-database me-2"></i>Monitoring OLP EOM vs. EOM
        </h6>
    </div>

    <div class="card-body p-3">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn btn-light border" id="refreshOlpEomReport">
                <i class="fa-solid fa-rotate me-1"></i>Refresh
            </button>
        </div>
        <iframe
            id="olpEomReportFrame"
            src="{{ $iframeUrl }}"
            class="report-frame"
            title="Monitoring OLP EOM vs. EOM"
        ></iframe>
    </div>
</div>

<script>
    document.getElementById('refreshOlpEomReport').addEventListener('click', function () {
        const frame = document.getElementById('olpEomReportFrame');
        frame.src = frame.getAttribute('src');
    });
</script>

@endsection
