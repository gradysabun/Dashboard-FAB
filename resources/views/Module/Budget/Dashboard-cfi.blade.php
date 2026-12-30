@extends('layouts.app')

@section('content')

<style>
    .sfi-dashboard {
        --bg-sidebar-gradient: linear-gradient(180deg, #034b9d 0%, #4a3465 50%, #90253e 100%);
        --glass-bg: rgba(0, 0, 0, 0.25);
        --glass-border: rgba(255, 255, 255, 0.15);
        --text-main: #ffffff;
        --text-muted: rgba(255, 255, 255, 0.7);
        --accent: #ffd700;

        display: flex;
        height: calc(100vh - 60px);
        min-height: 600px;
        background-color: #f4f7f6;
        border-radius: 10px;
        overflow: hidden;
    }

    .sfi-dashboard * { box-sizing: border-box; margin: 0; padding: 0; }

    /* Sidebar & form */
    .sfi-sidebar {
        width: 360px;
        flex-shrink: 0;
        background: var(--bg-sidebar-gradient);
        color: var(--text-main);
        padding: 25px 20px;
        display: flex;
        flex-direction: column;
        gap: 20px;
        overflow-y: auto;
    }

    .sfi-form { display: flex; flex-direction: column; gap: 20px; }
    .sfi-filter { display: flex; flex-direction: column; gap: 8px; }

    .sfi-filter label {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        letter-spacing: 1px;
        text-transform: uppercase;
    }

    .sfi-filter select, .sfi-filter input {
        background-color: rgba(255, 255, 255, 0.1);
        color: var(--text-main);
        border: 1px solid var(--glass-border);
        padding: 12px;
        border-radius: 8px;
        font-size: 13px;
        outline: none;
    }

    .sfi-filter select option { background-color: #4a3465; color: #fff; }
    .sfi-filter select:focus, .sfi-filter input:focus { border-color: #ffffff; }
    .sfi-filter input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer; }

    .sfi-btn {
        background: rgba(255, 255, 255, 0.95);
        color: #90253e;
        border: 1px solid rgba(255, 255, 255, 0.8);
        padding: 14px;
        border-radius: 8px;
        font-weight: 800;
        font-size: 13px;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
    }

    .sfi-btn:hover { transform: translateY(-2px); background: #fff; color: #4a3465; }

    /* Tabel grid */
    .sfi-grid {
        display: grid;
        gap: 1px;
        background-color: var(--glass-border);
        border: 1px solid var(--glass-border);
        border-radius: 8px;
        overflow: hidden;
        font-size: 12px;
    }

    .grid-3-col { grid-template-columns: 1fr 65px 85px; }
    .grid-2-col { grid-template-columns: 1fr 1fr; }

    .sfi-cell { background-color: var(--glass-bg); padding: 10px 12px; display: flex; align-items: center; }

    .sfi-header {
        background-color: rgba(0, 0, 0, 0.4);
        font-weight: bold;
        color: var(--text-muted);
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
    }

    .sfi-cell.center { justify-content: center; text-align: center; }
    .sfi-cell.right { justify-content: flex-end; text-align: right; }
    .text-big { font-size: 16px; font-weight: bold; }
    .highlight { color: var(--accent); font-weight: 600; }

    .sfi-note { color: var(--text-muted); font-size: 11px; margin-top: auto; text-align: center; }

    /* Area kanan */
    .sfi-content { flex: 1; padding: 20px; min-width: 0; }

    .sfi-card {
        background-color: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        text-align: center;
        font-size: 20px;
        font-weight: 600;
        color: #334155;
        width: 100%;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        overflow: hidden;
    }

    .sfi-card .icon { display: block; font-size: 48px; margin-bottom: 20px; }
</style>

@php
    // Format angka: kosong atau 0 jadi "-"
    $fmt = function (string $key, bool $decimal = false) use ($dash) {
        $v = (float) ($dash[$key] ?? 0);
        return $v == 0 ? '-' : number_format($v, $decimal ? 2 : 0);
    };
@endphp

<div class="sfi-dashboard">

    {{-- KIRI: SIDEBAR --}}
    <div class="sfi-sidebar">

        <form method="GET" action="{{ route('report.budget.dashboard-cfi') }}" id="frmFilter" class="sfi-form">
            <div class="sfi-filter">
                <label for="branch_name">Branch Name</label>
                <select name="branch_name" id="branch_name">
                    @foreach ($branches as $b)
                        <option value="{{ $b['NAMA'] }}" @selected($currentBranch === $b['NAMA'])>{{ $b['NAMA'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sfi-filter">
                <label for="period">Period</label>
                <input type="date" name="period" id="period" value="{{ $currentPeriod }}">
            </div>

            <button type="submit" class="sfi-btn">TAMPILKAN DATA</button>
        </form>

        @if ($failed)
            <div class="sfi-note highlight">Sebagian data gagal dimuat. Hubungi IT.</div>
        @endif

        <div class="sfi-grid grid-3-col">
            <div class="sfi-cell sfi-header">PPD</div>
            <div class="sfi-cell sfi-header center">MTD</div>
            <div class="sfi-cell sfi-header center">YTD</div>

            @foreach ($rows as $label => $key)
                <div class="sfi-cell">{{ $label }}</div>
                <div class="sfi-cell right highlight">{{ $fmt($key . '_MTD') }}</div>
                <div class="sfi-cell right highlight">{{ $fmt($key . '_YTD') }}</div>
            @endforeach
        </div>

        {{-- ACCOUNT SUMMARY --}}
        <div class="sfi-grid grid-2-col">
            <div class="sfi-cell sfi-header center" style="grid-column: span 2;">ACCOUNT SUMMARY</div>

            <div class="sfi-cell sfi-header center">AR ACCOUNT</div>
            <div class="sfi-cell sfi-header center">AR AMOUNT</div>

            <div class="sfi-cell center text-big highlight">{{ $fmt('AR_Account') }}</div>
            <div class="sfi-cell center text-big highlight">{{ $fmt('AR_Nett', true) }}</div>
        </div>

        <div class="sfi-note">* In Million IDR</div>
    </div>

    {{-- KANAN: KONTEN --}}
    <div class="sfi-content">
        <div class="sfi-card" id="mainContentArea">
            @if ($iframeUrl)
                <iframe src="{{ $iframeUrl }}" width="100%" height="100%" style="border:none;" title="Dashboard CFI"></iframe>
            @else
                <div>
                    <span class="icon">📊</span>
                    Silakan pilih data di menu samping, lalu klik TAMPILKAN DATA.
                </div>
            @endif
        </div>
    </div>

</div>

<script>
    // Tampilkan loading di area kanan saat form dikirim
    document.getElementById('frmFilter').addEventListener('submit', function () {
        document.getElementById('mainContentArea').innerHTML = `
            <div>
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <div style="font-size:15px; color:#64748b; text-transform:uppercase; letter-spacing:1px;">
                    Sedang Memuat Laporan...
                </div>
            </div>`;
    });
</script>

@endsection