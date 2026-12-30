<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use App\Models\SalesMarketingModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class SalesApvByBranchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_sales_approval_by_branch_page(): void
    {
        $response = $this->get('/report/sales-apv-by-branch');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_sees_default_filters_and_branch_report(): void
    {
        $this->travelTo(Carbon::parse('2026-12-30 15:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });
        $this->mock(SalesMarketingModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('approvalSummaryUnits')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PortFolio' => 'PF-1', 'Unit' => 'Unit One']]);
            $mock->shouldReceive('approvalSummaryAreas')
                ->once()
                ->with('user-123', 'PF-1')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('approvalSummaryBranches')
                ->once()
                ->with('user-123', 'PF-1', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/sales-apv-by-branch');

        $response->assertOk()
            ->assertSee('Sales Approval by Branch')
            ->assertViewHas('date', '2026-12-29')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/SalesMarketing/report-daily-approval-by-branch.aspx?date=2026-12-29&area=AREA-1&unit_business=PF-1&branch=BRANCH-1'
            );
    }

    public function test_options_endpoint_returns_areas_and_branches_for_selected_area(): void
    {
        $this->mock(SalesMarketingModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('approvalSummaryUnits')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PortFolio' => 'PF-1', 'Unit' => 'Unit One']]);
            $mock->shouldReceive('approvalSummaryAreas')
                ->once()
                ->with('user-123', 'PF-1')
                ->andReturn([
                    (object) ['AreaName' => 'AREA-1', 'area' => 'Area One'],
                    (object) ['AreaName' => 'AREA-2', 'area' => 'Area Two'],
                ]);
            $mock->shouldReceive('approvalSummaryBranches')
                ->once()
                ->with('user-123', 'PF-1', 'AREA-2')
                ->andReturn([(object) ['BranchName' => 'BRANCH-2', 'branch' => 'Branch Two']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-branch/options?unit_business=PF-1&area=AREA-2');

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
        $this->mock(SalesMarketingModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('approvalSummaryUnits')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PortFolio' => 'PF-1', 'Unit' => 'Unit One']]);
            $mock->shouldReceive('approvalSummaryAreas')
                ->once()
                ->with('user-123', 'PF-1')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldReceive('approvalSummaryBranches')
                ->once()
                ->with('user-123', 'PF-1', 'AREA-1')
                ->andReturn([(object) ['BranchName' => 'BRANCH-1', 'branch' => 'Branch One']]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-branch?unit_business=PF-1&area=AREA-1&branch=BRANCH-OTHER');

        $response->assertUnprocessable()
            ->assertInvalid(['branch']);
    }

    public function test_area_outside_the_selected_business_unit_is_rejected(): void
    {
        $this->mock(SalesMarketingModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('approvalSummaryUnits')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PortFolio' => 'PF-1', 'Unit' => 'Unit One']]);
            $mock->shouldReceive('approvalSummaryAreas')
                ->once()
                ->with('user-123', 'PF-1')
                ->andReturn([(object) ['AreaName' => 'AREA-1', 'area' => 'Area One']]);
            $mock->shouldNotReceive('approvalSummaryBranches');
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-branch/options?unit_business=PF-1&area=AREA-OTHER');

        $response->assertUnprocessable()
            ->assertInvalid(['area']);
    }
}
