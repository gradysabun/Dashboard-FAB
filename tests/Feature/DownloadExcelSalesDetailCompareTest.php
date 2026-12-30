<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DownloadExcelSalesDetailCompareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_authenticated_user_can_open_sales_detail_compare_page(): void
    {
        $response = $this->withSession(['logged_in' => true])
            ->get('/report/download-excel-sales-detail-compare');

        $response->assertOk()
            ->assertSee('Sales Detail Compare')
            ->assertSee('Download Excel');
    }

    public function test_guest_is_redirected_from_sales_detail_compare_page(): void
    {
        $response = $this->get('/report/download-excel-sales-detail-compare');

        $response->assertRedirect('/');
    }

    public function test_export_rejects_a_date_not_in_iso_format(): void
    {
        $response = $this->withSession(['logged_in' => true])
            ->postJson('/report/download-excel-sales-detail-compare', [
                'date' => '12/30/2026',
            ]);

        $response->assertUnprocessable()
            ->assertInvalid(['date']);
    }
}
