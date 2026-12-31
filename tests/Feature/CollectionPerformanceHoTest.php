<?php

namespace Tests\Feature;

use App\Models\CollectionReportModel;
use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class CollectionPerformanceHoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_collection_performance_ho_report(): void
    {
        $response = $this->get('/report/collection-performance-ho');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_collection_performance_ho_report(): void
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
        ])->get('/report/collection-performance-ho');

        $response->assertOk()
            ->assertSee('Collection Performance HO')
            ->assertViewHas('date', '2026-12-29')
            ->assertViewHas('reportRoute', 'report.collection.performance-ho')
            ->assertViewHas('optionsRoute', 'report.collection.performance-ho.options')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/Collection/PerformancePIC/SFIBI_Performance_PIC_HO.aspx?date=2026-12-29&status=ACTIVE&area=AREA-1&branch=BRANCH-1&OD=OD1'
            );
    }

    public function test_ho_branch_options_return_branches_for_the_selected_area(): void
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
        ])->getJson('/report/collection-performance-ho/options?area=AREA-1');

        $response->assertOk()
            ->assertExactJson([
                'branches' => [
                    ['value' => 'BRANCH-1', 'label' => 'Branch One'],
                ],
                'selectedArea' => 'AREA-1',
            ]);
    }
}
