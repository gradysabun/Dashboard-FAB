<?php

namespace Tests\Feature;

use App\Models\CollectionReportModel;
use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class NpfDetailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_npf_detail(): void
    {
        $response = $this->get('/report/npf-detail');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_npf_detail_for_all_mc(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));

        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('areas')
                ->once()
                ->with('user-123', 'ALL MC', 'npf-detail')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('branches')
                ->once()
                ->with('user-123', 'ALL MC', 'AREA-1', 'npf-detail')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'Branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/npf-detail?unit_business=ALL%20MC');

        $response->assertOk()
            ->assertSee('NPF Performance Detail')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/Collection/CollectionSummary/NpfPerformanceDetail.aspx?date=2026-12-29&Product=ALL+MC&area=AREA-1&branch=BRANCH-1'
            );
    }

    public function test_npf_detail_options_accept_all_mc(): void
    {
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('areas')
                ->once()
                ->with('user-123', 'ALL MC', 'npf-detail')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('branches')
                ->once()
                ->with('user-123', 'ALL MC', 'AREA-1', 'npf-detail')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'Branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
        ])->getJson('/report/npf-detail/options?unit_business=ALL%20MC&area=AREA-1');

        $response->assertOk()
            ->assertExactJson([
                'areas' => [
                    ['value' => 'AREA-1', 'label' => 'Area One'],
                ],
                'branches' => [
                    ['value' => 'BRANCH-1', 'label' => 'Branch One'],
                ],
                'selectedArea' => 'AREA-1',
            ]);
    }
}
