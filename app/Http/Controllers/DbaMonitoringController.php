<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DbaMonitoringController extends Controller
{
    public function monitoringOlpEomEom(): View
    {
        $reportPrefix = rtrim(
            (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
            '/'
        );

        return view('module.DBA.monitoring-olp-eom-eom', [
            'iframeUrl' => $reportPrefix.'/BI_REPORT_DEPLOY/DBA/monitoring-olp-eom.aspx',
        ]);
    }

    public function monitoringEodOlp(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $date = $validated['date'] ?? Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $reportPrefix = rtrim(
            (string) session('ReportPrefix1', 'https://sufiportal.sfi.co.id/'),
            '/'
        );

        return view('module.DBA.monitoring-eod-olp', [
            'activeTab' => $request->filled('date') ? 'olp' : 'eod',
            'date' => $date,
            'eodUrl' => $reportPrefix.'/BI_REPORT_DEPLOY/DBA/monitoring-eod.aspx',
            'maxDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'olpUrl' => $reportPrefix.'/BI_REPORT_DEPLOY/DBA/monitoring-olp.aspx?'.http_build_query(['date' => $date]),
        ]);
    }
}
