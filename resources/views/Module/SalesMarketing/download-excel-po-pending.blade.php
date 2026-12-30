@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header">
        <h6 class="report-title">
            <i class="fa-solid fa-file-excel me-2"></i>PO Pending
        </h6>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('report.salesmarketing.download-excel-po-pending.export') }}" id="poPendingExportForm" class="report-filter">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label for="poPendingDate" class="form-label fw-semibold">Date</label>
                    <input type="date" id="poPendingDate" name="date" class="form-control" value="{{ $date }}" required>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary" id="poPendingDownloadButton">
                        <i class="fa-solid fa-file-arrow-down me-1"></i>Download Excel
                    </button>
                </div>
            </div>
        </form>

        <div id="poPendingMessage" class="mt-3" aria-live="polite"></div>
    </div>
</div>

<script>
    document.getElementById('poPendingExportForm').addEventListener('submit', async function (event) {
        event.preventDefault();

        const button = document.getElementById('poPendingDownloadButton');
        const message = document.getElementById('poPendingMessage');
        const originalLabel = button.innerHTML;

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Preparing file...';
        message.replaceChildren();

        try {
            const response = await fetch(this.action, {
                method: 'POST',
                body: new FormData(this),
                headers: { 'Accept': 'application/json' }
            });

            if (!response.ok) {
                let errorMessage = 'Could not create the file. Please contact IT.';

                try {
                    errorMessage = (await response.json()).message || errorMessage;
                } catch (_) {
                }

                throw new Error(errorMessage);
            }

            const disposition = response.headers.get('Content-Disposition') || '';
            const filenameMatch = disposition.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
            const blobUrl = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');

            link.href = blobUrl;
            link.download = filenameMatch ? decodeURIComponent(filenameMatch[1]) : 'PO_Pending.xlsx';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 10000);
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger mb-0';
            alert.textContent = error.message;
            message.appendChild(alert);
        } finally {
            button.disabled = false;
            button.innerHTML = originalLabel;
        }
    });
</script>

@endsection
