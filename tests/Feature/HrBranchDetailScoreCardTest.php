<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class HrBranchDetailScoreCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_branch_detail_score_card(): void
    {
        $response = $this->get('/report/report-score-card-branch-detail');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_default_date_and_first_branch(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->authenticateUser();
        $this->mockBranchOptions([
            (object) ['ParameterValue' => 'BR-001', 'ParameterLabel' => 'Branch One'],
            (object) ['ParameterValue' => 'BR-002', 'ParameterLabel' => 'Branch Two'],
        ]);

        $response = $this->withSession([
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/report-score-card-branch-detail');

        $response->assertOk()
            ->assertSee('Branch Score Card - Detail')
            ->assertSee('Branch One')
            ->assertViewHas('date', '2026-12-30')
            ->assertViewHas('branch', 'BR-001')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportBranchScoreCard.aspx?date=2026-12-30&branch=BR-001'
            );
    }

    public function test_selected_date_and_branch_are_used_in_report_url(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->authenticateUser();
        $this->mockBranchOptions([
            (object) ['ParameterValue' => 'BR-001', 'ParameterLabel' => 'Branch One'],
            (object) ['ParameterValue' => 'BR-002', 'ParameterLabel' => 'Branch Two'],
        ]);

        $response = $this->withSession([
            'ReportPrefix1' => 'https://reports.example.test',
        ])->get('/report/report-score-card-branch-detail?date=2026-12-28&branch=BR-002');

        $response->assertOk()
            ->assertViewHas('date', '2026-12-28')
            ->assertViewHas('branch', 'BR-002')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportBranchScoreCard.aspx?date=2026-12-28&branch=BR-002'
            );
    }

    public function test_branch_not_available_to_user_is_rejected(): void
    {
        $this->authenticateUser(false);
        $this->mockBranchOptions([
            (object) ['ParameterValue' => 'BR-001', 'ParameterLabel' => 'Branch One'],
        ]);

        $response = $this->getJson('/report/report-score-card-branch-detail?branch=BR-999');

        $response->assertUnprocessable()
            ->assertInvalid(['branch']);
    }

    public function test_no_available_branches_displays_empty_state(): void
    {
        $this->authenticateUser();
        $this->mockBranchOptions([]);

        $response = $this->get('/report/report-score-card-branch-detail');

        $response->assertOk()
            ->assertSee('No branch is available for your account.')
            ->assertViewHas('iframeUrl', null);
    }

    public function test_future_report_date_is_rejected_before_loading_branches(): void
    {
        $this->authenticateUser(false);

        $response = $this->getJson('/report/report-score-card-branch-detail?date=2999-01-01');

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

    private function mockBranchOptions(array $branches): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with(
                'SET NOCOUNT ON; EXEC SP_LOV_GET_Area_filter ?, ?',
                ['user-123', '%']
            )
            ->andReturn([(object) ['AreaName' => 'North Area']]);

        DB::shouldReceive('select')
            ->once()
            ->with(
                'SET NOCOUNT ON; EXEC SP_FILTER_BRANCH_SCORE_CARD_V2 ?, ?, ?',
                ['group-9', 'user-123', 'North Area']
            )
            ->andReturn($branches);
    }
}
