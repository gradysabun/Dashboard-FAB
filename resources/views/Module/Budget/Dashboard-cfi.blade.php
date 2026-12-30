@extends('layouts.app')

@section('content')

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
            <div class="sfi-cell sfi-header center sfi-grid-span-2">ACCOUNT SUMMARY</div>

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
                <iframe src="{{ $iframeUrl }}" class="sfi-frame" title="Dashboard CFI"></iframe>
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
                <div class="sfi-empty-title">
                    Sedang Memuat Laporan...
                </div>
            </div>`;
    });
</script>

@endsection