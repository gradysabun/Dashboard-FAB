<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class DbaMonitoringOlpEomTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_olp_eom_monitoring(): void
    {
        $response = $this->get('/report/monitoring-olp-eom-eom');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_olp_eom_monitoring_report(): void
    {
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/monitoring-olp-eom-eom');

        $response->assertOk()
            ->assertSee('Monitoring OLP EOM vs. EOM')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/DBA/monitoring-olp-eom.aspx'
            );
    }
}
