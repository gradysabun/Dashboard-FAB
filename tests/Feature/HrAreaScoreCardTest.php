<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class HrAreaScoreCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_area_score_card(): void
    {
        $response = $this->get('/report/report-score-card-area');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_gets_area_score_card_with_default_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test/',
        ])->get('/report/report-score-card-area');

        $response->assertOk()
            ->assertSee('Area Score Card')
            ->assertViewHas('date', '2026-12-30')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportAreaScoreCard.aspx?date=2026-12-30&area=%27ALL%27'
            );
    }

    public function test_area_score_card_uses_selected_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 10:00:00', 'Asia/Jakarta'));
        $this->mock(MenuModel::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getMenu')->once()->with('group-9')->andReturn([]);
        });

        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
            'ReportPrefix1' => 'https://reports.example.test',
        ])->get('/report/report-score-card-area?date=2026-12-28');

        $response->assertOk()
            ->assertViewHas('date', '2026-12-28')
            ->assertViewHas(
                'iframeUrl',
                'https://reports.example.test/BI_REPORT_DEPLOY/HR/ReportAreaScoreCard.aspx?date=2026-12-28&area=%27ALL%27'
            );
    }

    public function test_future_area_score_card_date_is_rejected(): void
    {
        $response = $this->withSession([
            'logged_in' => true,
            'USER_ID_BI' => 'user-123',
            'GROUP_ID' => 'group-9',
        ])->getJson('/report/report-score-card-area?date=2999-01-01');

        $response->assertUnprocessable()
            ->assertInvalid(['date']);
    }
}
