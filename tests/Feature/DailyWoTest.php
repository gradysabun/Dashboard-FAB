<?php

namespace Tests\Feature;

use App\Models\CollectionReportModel;
use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class DailyWoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_daily_work_order_report(): void
    {
        $response = $this->get('/report/daily-wo');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_default_filters_and_work_order_report(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('dailyWorkOrderPortfolios')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PROD' => '4W']]);
            $mock->shouldReceive('areas')
                ->once()
                ->with('user-123', '4W', 'daily-wo')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('branches')
                ->once()
                ->with('user-123', '4W', 'AREA-1', 'daily-wo')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/daily-wo');

        $response->assertOk()
            ->assertSee('Daily Work Order by Branch')
            ->assertViewHas('date', '2026-12-29')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/Collection/daily-wo-by-branch.aspx?date=2026-12-29&area=AREA-1&branch=BRANCH-1&view=Unit'
            );
    }

    public function test_options_endpoint_returns_areas_and_branches_for_selected_portfolio(): void
    {
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('areas')
                ->once()
                ->with('user-123', '2W', 'daily-wo')
                ->andReturn([
                    (object) ['AreaName' => 'AREA-1', 'area' => 'Area One'],
                    (object) ['AreaName' => 'AREA-2', 'area' => 'Area Two'],
                ]);
            $mock->shouldReceive('branches')
                ->once()
                ->with('user-123', '2W', 'AREA-2', 'daily-wo')
                ->andReturn([(object) ['BranchName' => 'BRANCH-2', 'branch' => 'Branch Two']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
        ])->getJson('/report/daily-wo/options?unit_business=2W&area=AREA-2');

        $response->assertOk()
            ->assertExactJson([
                'areas' => [
                    ['value' => 'AREA-1', 'label' => 'Area One'],
                    ['value' => 'AREA-2', 'label' => 'Area Two'],
                ],
                'branches' => [
                    ['value' => 'BRANCH-2', 'label' => 'Branch Two'],
                ],
                'selectedArea' => 'AREA-2',
            ]);
    }

    public function test_branch_outside_the_selected_area_is_rejected(): void
    {
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('dailyWorkOrderPortfolios')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PROD' => '4W']]);
            $mock->shouldReceive('areas')
                ->once()
                ->with('user-123', '4W', 'daily-wo')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('branches')
                ->once()
                ->with('user-123', '4W', 'AREA-1', 'daily-wo')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/daily-wo?unit_business=4W&area=AREA-1&branch=BRANCH-OTHER');

        $response->assertUnprocessable()
            ->assertInvalid(['branch']);
    }
}
