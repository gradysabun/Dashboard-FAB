<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class DbaMonitoringTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_dba_monitoring(): void
    {
        $response = $this->get('/report/monitoring-eod-olp');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_both_monitoring_reports(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 09:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/monitoring-eod-olp');

        $response->assertOk()
            ->assertSee('DBA Monitoring')
            ->assertSee('Monitoring EOD')
            ->assertSee('Monitoring OLP')
            ->assertViewHas('activeTab', 'eod')
            ->assertViewHas('eodUrl', 'https://reports.example.test/BI_REPORT_DEPLOY/DBA/monitoring-eod.aspx')
            ->assertViewHas(
                'olpUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/DBA/monitoring-olp.aspx?date=2026-12-31'
            );
    }

    public function test_olp_date_selects_the_olp_tab_and_updates_its_report_url(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 09:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test',
        ])->get('/report/monitoring-eod-olp?date=2026-12-29');

        $response->assertOk()
            ->assertViewHas('activeTab', 'olp')
            ->assertViewHas(
                'olpUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/DBA/monitoring-olp.aspx?date=2026-12-29'
            );
    }

    public function test_future_olp_date_is_rejected(): void
    {
        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/monitoring-eod-olp?date=2999-01-01');

        $response->assertUnprocessable()
            ->assertInvalid(['date']);
    }
}
