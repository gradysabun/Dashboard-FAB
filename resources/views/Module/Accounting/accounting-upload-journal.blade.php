@extends('layouts.app')

@section('content')

<style>
    .report-card { border-radius: 10px; overflow: hidden; }
    .report-title { color: #003f88; font-weight: 700; border-left: 4px solid #003f88; }
    .report-frame { width: 100%; border: 0; height: calc(100vh - 200px); min-height: 500px; }
</style>

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-file-arrow-up me-2"></i>Upload Journal
        </h6>
    </div>

    <div class="card-body p-2">
        <iframe
            src="{{ $reportPrefix }}/BI_REPORT_DEPLOY/FinnanceAccounting/UploadJournal.aspx"
            class="report-frame"
            title="Upload Journal">
        </iframe>
    </div>
</div>

@endsection