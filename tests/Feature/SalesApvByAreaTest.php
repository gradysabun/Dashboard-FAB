<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use App\Models\SalesMarketingModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class SalesApvByAreaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_sales_approval_by_area_page(): void
    {
        $response = $this->get('/report/sales-apv-by-area');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_sees_default_filters_and_filtered_report(): void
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
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/sales-apv-by-area');

        $response->assertOk()
            ->assertSee('Sales Approval by Area')
            ->assertViewHas('date', '2026-12-29')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/SalesMarketing/report-daily-approval-by-area.aspx?date=2026-12-29&area=AREA-1&unit_business=PF-1'
            );
    }

    public function test_area_options_are_returned_for_a_valid_business_unit(): void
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
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-area/areas?unit_business=PF-1');

        $response->assertOk()
            ->assertExactJson([
                'areas' => [
                    ['value' => 'AREA-1', 'label' => 'Area One'],
                ],
            ]);
    }

    public function test_business_unit_from_another_scope_is_rejected(): void
    {
        $this->mock(SalesMarketingModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('approvalSummaryUnits')
                ->once()
                ->with('user-123', 'group-9')
                ->andReturn([(object) ['PortFolio' => 'PF-1', 'Unit' => 'Unit One']]);
            $mock->shouldNotReceive('approvalSummaryAreas');
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-area/areas?unit_business=PF-OTHER');

        $response->assertUnprocessable()
            ->assertInvalid(['unit_business']);
    }

    public function test_area_from_another_business_unit_is_rejected(): void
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
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/sales-apv-by-area?unit_business=PF-1&area=AREA-OTHER');

        $response->assertUnprocessable()
            ->assertInvalid(['area']);
    }
}
