@extends('layouts.app')

@section('content')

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