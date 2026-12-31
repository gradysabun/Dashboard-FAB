<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class HrBranchNationalScoreCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_branch_national_score_card(): void
    {
        $response = $this->get('/report/report-score-card-branch-national');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_default_date_area_branch_and_report_url(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->authenticateUser();
        $this->mockAreas([
            (object) ['AreaName' => 'North Area', 'area' => 'North'],
            (object) ['AreaName' => 'South Area', 'area' => 'South'],
        ]);
        $this->mockBranches('North Area', [
            (object) ['ParameterValue' => 'BR-001', 'ParameterLabel' => 'Branch One'],
        ]);

        $response = $this->withSession([
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/report-score-card-branch-national');

        $response->assertOk()
            ->assertSee('Branch Score Card - National')
            ->assertSee('North')
            ->assertSee('Branch One')
            ->assertViewHas('date', '2026-12-30')
            ->assertViewHas('area', 'North Area')
            ->assertViewHas('branch', 'BR-001')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportBranchScoreCardHO.aspx?date=2026-12-30&area=North+Area&branch=BR-001'
            );
    }

    public function test_selected_area_branch_and_date_are_used_in_report_url(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->authenticateUser();
        $this->mockAreas([
            (object) ['AreaName' => 'North Area', 'area' => 'North'],
            (object) ['AreaName' => 'South Area', 'area' => 'South'],
        ]);
        $this->mockBranches('South Area', [
            (object) ['ParameterValue' => 'BR-002', 'ParameterLabel' => 'Branch Two'],
        ]);

        $response = $this->withSession([
            'ReportPrefix1' => 'https://reports.example.test',
        ])->get('/report/report-score-card-branch-national?date=2026-12-28&area=South%20Area&branch=BR-002');

        $response->assertOk()
            ->assertViewHas('date', '2026-12-28')
            ->assertViewHas('area', 'South Area')
            ->assertViewHas('branch', 'BR-002')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportBranchScoreCardHO.aspx?date=2026-12-28&area=South+Area&branch=BR-002'
            );
    }

    public function test_area_not_available_to_user_is_rejected(): void
    {
        $this->authenticateUser(false);
        $this->mockAreas([
            (object) ['AreaName' => 'North Area', 'area' => 'North'],
        ]);

        $response = $this->getJson('/report/report-score-card-branch-national?area=Other');

        $response->assertUnprocessable()
            ->assertInvalid(['area']);
    }

    public function test_branch_not_available_for_selected_area_is_rejected(): void
    {
        $this->authenticateUser(false);
        $this->mockAreas([
            (object) ['AreaName' => 'North Area', 'area' => 'North'],
        ]);
        $this->mockBranches('North Area', [
            (object) ['ParameterValue' => 'BR-001', 'ParameterLabel' => 'Branch One'],
        ]);

        $response = $this->getJson('/report/report-score-card-branch-national?area=North%20Area&branch=BR-999');

        $response->assertUnprocessable()
            ->assertInvalid(['branch']);
    }

    public function test_no_available_areas_displays_empty_state(): void
    {
        $this->authenticateUser();
        $this->mockAreas([]);

        $response = $this->get('/report/report-score-card-branch-national');

        $response->assertOk()
            ->assertSee('No areas are available for your account.')
            ->assertViewHas('iframeUrl', null);
    }

    public function test_no_branches_for_selected_area_displays_empty_state(): void
    {
        $this->authenticateUser();
        $this->mockAreas([
            (object) ['AreaName' => 'North Area', 'area' => 'North'],
        ]);
        $this->mockBranches('North Area', []);

        $response = $this->get('/report/report-score-card-branch-national');

        $response->assertOk()
            ->assertSee('No branches are available for the selected area.')
            ->assertViewHas('iframeUrl', null);
    }

    public function test_future_report_date_is_rejected_before_loading_areas(): void
    {
        $this->authenticateUser(false);

        $response = $this->getJson('/report/report-score-card-branch-national?date=2999-01-01');

        $response->assertUnprocessable()
            ->assertInvalid(['date']);
    }

    private function authenticateUser(bool $rendersView = true): void
    {
        $this->mock(MenuModel::class, function (MockInterface $mock) use ($rendersView): void {
            if ($rendersView) {
                $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
            } else {
                $mock->shouldNotReceive('getMenu');
            }
        });

        $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ]);
    }

    private function mockAreas(array $areas): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with(
                'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter_scorecard_TEST ?, ?',
                ['user-123', '%']
            )
            ->andReturn($areas);
    }

    private function mockBranches(string $area, array $branches): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with(
                'SET NOCOUNT ON; EXEC SP_LOV_GET_Branch_filter_Scorecard_AREA ?, ?, ?',
                ['group-9', 'user-123', $area]
            )
            ->andReturn($branches);
    }
}
