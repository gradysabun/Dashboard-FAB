@extends('layouts.app')

@section('content')

<style>
    .report-card { border-radius: 10px; overflow: hidden; }
    .report-title { color: #003f88; font-weight: 700; border-left: 4px solid #003f88; }
    .report-filter { background: #f8fafc; border: 1px solid #e5eaf1; border-radius: 8px; padding: 15px; }
</style>

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-file-excel me-2"></i>Sales Detail
        </h6>
    </div>

    <div class="card-body p-3">

        <form method="POST" action="{{ route('report.sales.sales-detail.export') }}" id="exportForm" class="report-filter">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}" required>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-success" id="btnDownload">
                        <i class="fa-solid fa-file-arrow-down me-1"></i>Download Excel
                    </button>
                </div>
            </div>
        </form>

        <div id="message" class="mt-3"></div>
    </div>
</div>

<script>
    document.getElementById('exportForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        const btn = document.getElementById('btnDownload');
        const msg = document.getElementById('message');
        const label = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan file...';
        msg.innerHTML = '';

        try {
            const res = await fetch(this.action, {
                method: 'POST',
                body: new FormData(this),
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) {
                let text = 'Gagal membuat file. Silakan hubungi IT.';
                try { text = (await res.json()).message || text; } catch (_) {}
                throw new Error(text);
            }

            const cd = res.headers.get('Content-Disposition') || '';
            const m = cd.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);

            const a = document.createElement('a');
            a.href = URL.createObjectURL(await res.blob());
            a.download = m ? decodeURIComponent(m[1]) : 'Sales_Detail.zip';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 10000);
        } catch (err) {
            const box = document.createElement('div');
            box.className = 'alert alert-danger mb-0';
            box.textContent = err.message;
            msg.appendChild(box);
        } finally {
            btn.disabled = false;
            btn.innerHTML = label;
        }
    });
</script>

@endsection