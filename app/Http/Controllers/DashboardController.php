<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dateSales'   => ['nullable', 'date_format:Y-m-d'],
            'salesDate'   => ['nullable', 'date_format:Y-m-d'],
            'paymentDate' => ['nullable', 'date_format:Y-m-d'],
            'viewSales'   => ['nullable', 'in:Unit,Amount'],
        ]);

        $today = Carbon::now('Asia/Jakarta')->format('Y-m-d');

        $dateSales   = $request->input('dateSales', $today);
        $datebefore  = Carbon::parse($dateSales)->subDay()->format('Y-m-d');
        $salesDate   = $request->input('salesDate', $today);
        $salesView   = $request->input('viewSales', 'Unit');
        $paymentDate = $request->input('paymentDate', $today);
        $reportPrefix = session('ReportPrefix1', 'https://sufiportal.sfi.co.id/');

        return view('module.dashboard', compact(
            'dateSales', 'datebefore', 'salesDate', 'salesView', 'paymentDate', 'reportPrefix'
        ));
    }
}