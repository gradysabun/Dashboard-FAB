<?php

namespace Tests\Feature;

use App\Models\CollectionReportModel;
use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class CollectionPerformanceBranchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_collection_performance_report(): void
    {
        $response = $this->get('/report/collection-performance-branch');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_collection_performance_report(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('collectionPerformanceAreas')
                ->once()
                ->with('user-123')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('collectionPerformanceBranches')
                ->once()
                ->with('user-123', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
            $mock->shouldReceive('collectionPerformanceStatuses')
                ->once()
                ->andReturn([(object) ['ParameterValue' => 'ACTIVE', 'ParameterLabel' => 'Active']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/collection-performance-branch');

        $response->assertOk()
            ->assertSee('Collection Performance by Branch')
            ->assertViewHas('date', '2026-12-29')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/Collection/PerformancePIC/SFIBI_Performance_PIC_FR.aspx?date=2026-12-29&status=ACTIVE&area=AREA-1&branch=BRANCH-1&OD=OD1'
            );
    }

    public function test_selected_filters_are_forwarded_to_the_report(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('collectionPerformanceAreas')
                ->once()
                ->with('user-123')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('collectionPerformanceBranches')
                ->once()
                ->with('user-123', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
            $mock->shouldReceive('collectionPerformanceStatuses')
                ->once()
                ->andReturn([
                    (object) ['ParameterValue' => 'ACTIVE', 'ParameterLabel' => 'Active'],
                    (object) ['ParameterValue' => 'CLOSED', 'ParameterLabel' => 'Closed'],
                ]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test',
        ])->get(
            '/report/collection-performance-branch?date=2026-12-28&area=AREA-1&branch=BRANCH-1&status=CLOSED&statusOD=OD2'
        );

        $response->assertOk()
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/Collection/PerformancePIC/SFIBI_Performance_PIC_FR.aspx?date=2026-12-28&status=CLOSED&area=AREA-1&branch=BRANCH-1&OD=OD2'
            );
    }

    public function test_branch_options_return_branches_for_the_selected_area(): void
    {
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('collectionPerformanceAreas')
                ->once()
                ->with('user-123')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('collectionPerformanceBranches')
                ->once()
                ->with('user-123', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
        ])->getJson('/report/collection-performance-branch/options?area=AREA-1');

        $response->assertOk()
            ->assertExactJson([
                'branches' => [
                    ['value' => 'BRANCH-1', 'label' => 'Branch One'],
                ],
                'selectedArea' => 'AREA-1',
            ]);
    }

    public function test_branch_outside_the_selected_area_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));
        $this->mock(CollectionReportModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('collectionPerformanceAreas')
                ->once()
                ->with('user-123')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('collectionPerformanceBranches')
                ->once()
                ->with('user-123', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
            $mock->shouldReceive('collectionPerformanceStatuses')
                ->once()
                ->andReturn([(object) ['ParameterValue' => 'ACTIVE', 'ParameterLabel' => 'Active']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
        ])->getJson(
            '/report/collection-performance-branch?area=AREA-1&branch=BRANCH-OTHER&status=ACTIVE'
        );

        $response->assertUnprocessable()
            ->assertInvalid(['branch']);
    }
}
