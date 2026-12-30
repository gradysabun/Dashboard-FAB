@extends('layouts.app')

@section('content')

<style>
    .dashboard-title {
        color: #003f88;
        font-size: 22px;
        font-weight: 700;
    }

    .dashboard-subtitle {
        color: #6c757d;
        font-size: 13px;
    }

    .dashboard-card {
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
        overflow: hidden;
        height: 100%;
    }

    .dashboard-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #e5eaf1;
        border-left: 4px solid #003f88;
    }

    .dashboard-card-header h6 {
        color: #003f88;
        font-weight: 700;
        margin: 0;
    }

    .dashboard-card-body {
        padding: 18px;
    }

    .dashboard-filter {
        background: #f8fafc;
        border: 1px solid #e5eaf1;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
    }

    .btn-search {
        background: #003f88;
        border-color: #003f88;
        color: #fff;
        font-weight: 600;
    }

    .btn-search:hover {
        background: #00509d;
        border-color: #00509d;
        color: #fff;
    }

    .dashboard-frame {
        display: block;
        width: 100%;
        border: 0;
        background: #fff;
    }

    .frame-national {
        height: 750px;
    }

    .frame-sales,
    .frame-payment {
        height: 530px;
    }

    .dashboard-date {
        font-size: 12px;
        color: #6c757d;
    }

    @media (max-width: 767px) {
        .dashboard-title {
            font-size: 18px;
        }

        .frame-national {
            height: 650px;
        }

        .frame-sales,
        .frame-payment {
            height: 500px;
        }
    }
</style>

@php
    $prefix = rtrim($reportPrefix, '/');

    $salesDisplayDate   = date('d F Y', strtotime($salesDate));
    $paymentDisplayDate = date('d F Y', strtotime($paymentDate));

    $salesUrl = $prefix . '/BI_REPORT_DEPLOY/Dashboard/dashboard-sales.aspx?date='
              . urlencode($salesDate) . '&view=' . urlencode($salesView);

    $paymentUrl = $prefix . '/BI_REPORT_DEPLOY/Operation/PaymentReport_GroupByProduct_HomePage.aspx?date='
                . urlencode($paymentDate);

    $nationalUrl = $prefix . '/BI_REPORT_DEPLOY_New/FinnanceAccounting/MonitoringPerformanceNasionalDashboard.aspx?MONTH='
                 . urlencode($datebefore);
@endphp

<div class="container-fluid">

    {{-- PAGE HEADER --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h4 class="dashboard-title mb-1">
                <i class="fa-solid fa-chart-line me-2"></i>
                Sufi Portal
            </h4>
            <div class="dashboard-subtitle">
                Finance & Accounting | Performance Monitoring
            </div>
        </div>

        <span class="badge bg-light text-primary border p-2 mt-2">
            <i class="fa-regular fa-calendar me-1"></i>
            {{ date('d F Y') }}
        </span>
    </div>

    {{-- 1 & 2. SALES AND PAYMENT --}}
    <div class="row">

        {{-- BOOKING SALES & APPROVAL --}}
        <div class="col-lg-6 mb-4">

            <div class="dashboard-card">

                <div class="dashboard-card-header">
                    <h6>
                        <i class="fa-solid fa-chart-column me-2"></i>
                        Booking Sales & Approval Dashboard
                    </h6>
                    <small class="text-muted">
                        Sales Summary
                    </small>
                </div>

                <div class="dashboard-card-body">

                    <form method="POST" action="{{ route('dashboard') }}">
                        @csrf
                        <input type="hidden" name="dateSales" value="{{ $dateSales }}">
                        <input type="hidden" name="paymentDate" value="{{ $paymentDate }}">

                        <div class="dashboard-filter">

                            <div class="row">

                                <div class="col-md-5 mb-2">
                                    <label class="form-label fw-semibold">
                                        Report Date
                                    </label>

                                    <input
                                        type="date"
                                        name="salesDate"
                                        class="form-control"
                                        value="{{ $salesDate }}"
                                    >
                                </div>

                                <div class="col-md-5 mb-2">
                                    <label class="form-label fw-semibold">
                                        View Type
                                    </label>

                                    <select name="viewSales" class="form-select">
                                        <option value="Unit" {{ $salesView == 'Unit' ? 'selected' : '' }}>
                                            Unit
                                        </option>
                                        <option value="Amount" {{ $salesView == 'Amount' ? 'selected' : '' }}>
                                            Amount
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2 d-flex align-items-end mb-2">
                                    <button
                                        type="submit"
                                        name="submitSales"
                                        class="btn btn-search w-100">
                                        <i class="fa-solid fa-search"></i>
                                    </button>
                                </div>

                            </div>

                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="dashboard-date">
                            Date: {{ $salesDisplayDate }}
                            <i>(Real Time)</i>
                        </span>

                        <a href="{{ $salesUrl }}" target="_blank" rel="noopener">
                            <small>Detail <i class="fa-solid fa-arrow-up-right-from-square"></i></small>
                        </a>
                    </div>

                    <iframe
                        src="{{ $salesUrl }}"
                        class="dashboard-frame frame-sales"
                        title="Booking Sales and Approval Dashboard"
                        loading="lazy">
                    </iframe>

                </div>
            </div>

        </div>


        {{-- PAYMENT DASHBOARD --}}
        <div class="col-lg-6 mb-4">

            <div class="dashboard-card">

                <div class="dashboard-card-header">
                    <h6>
                        <i class="fa-solid fa-money-bill-transfer me-2"></i>
                        Payment Dashboard
                    </h6>
                    <small class="text-muted">
                        Payment Summary by Product
                    </small>
                </div>

                <div class="dashboard-card-body">

                    <form method="POST" action="{{ route('dashboard') }}">
                        @csrf
                        <input type="hidden" name="dateSales" value="{{ $dateSales }}">
                        <input type="hidden" name="salesDate" value="{{ $salesDate }}">
                        <input type="hidden" name="viewSales" value="{{ $salesView }}">

                        <div class="dashboard-filter">

                            <div class="row align-items-end">

                                <div class="col-md-9 mb-2">
                                    <label class="form-label fw-semibold">
                                        Report Date
                                    </label>

                                    <input
                                        type="date"
                                        name="paymentDate"
                                        class="form-control"
                                        value="{{ $paymentDate }}"
                                    >
                                </div>

                                <div class="col-md-3 mb-2">
                                    <button
                                        type="submit"
                                        name="submitPaymentReport"
                                        class="btn btn-search w-100">
                                        <i class="fa-solid fa-search"></i>
                                    </button>
                                </div>

                            </div>

                        </div>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="dashboard-date">
                            Date: {{ $paymentDisplayDate }}
                        </span>

                        <a href="{{ $paymentUrl }}" target="_blank" rel="noopener">
                            <small>Detail <i class="fa-solid fa-arrow-up-right-from-square"></i></small>
                        </a>
                    </div>

                    <iframe
                        src="{{ $paymentUrl }}"
                        class="dashboard-frame frame-payment"
                        title="Payment Dashboard"
                        loading="lazy">
                    </iframe>

                </div>
            </div>

        </div>

    </div>
    {{-- 3. NATIONAL PERFORMANCE --}}
    <div class="dashboard-card mb-4">

        <div class="dashboard-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h6>
                    <i class="fa-solid fa-chart-line me-2"></i>
                    Monitoring Performance Nasional
                </h6>
                <small class="text-muted">
                    National Performance Monitoring
                </small>
            </div>

            <span class="badge bg-light text-success border mt-2 mt-md-0">
                <i class="fa-solid fa-circle-check me-1"></i>
                Report View
            </span>
        </div>

        <div class="dashboard-card-body">

            <form method="POST" action="{{ route('dashboard') }}">
                @csrf
                <input type="hidden" name="salesDate" value="{{ $salesDate }}">
                <input type="hidden" name="viewSales" value="{{ $salesView }}">
                <input type="hidden" name="paymentDate" value="{{ $paymentDate }}">

                <div class="row align-items-end mb-3">
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-semibold text-secondary">
                            Report Date
                        </label>

                        <input
                            type="date"
                            name="dateSales"
                            class="form-control"
                            value="{{ $dateSales }}"
                        >
                    </div>

                    <div class="col-md-2">
                        <button
                            type="submit"
                            name="submitPayment"
                            class="btn btn-search w-100">
                            <i class="fa-solid fa-magnifying-glass me-1"></i>
                            Search
                        </button>
                    </div>
                </div>
            </form>

            <iframe
                src="{{ $nationalUrl }}"
                class="dashboard-frame frame-national"
                title="Monitoring Performance Nasional"
                loading="lazy">
            </iframe>

        </div>
    </div>
</div>

@endsection