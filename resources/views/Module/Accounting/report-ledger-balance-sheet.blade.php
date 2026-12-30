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
            <i class="fa-solid fa-scale-balanced me-2"></i>Report Ledger Balance Sheet
        </h6>
    </div>

    <div class="card-body p-2">
        <iframe
            src="{{ $reportPrefix }}/Project_Acct/menu/tb/input.aspx"
            class="report-frame"
            title="Report Ledger Balance Sheet">
        </iframe>
    </div>
</div>

@endsection