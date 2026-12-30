<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DownloadExcelPicDealerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_pic_dealer_page(): void
    {
        $response = $this->get('/report/download-excel-pic-dealer');

        $response->assertRedirect('/');
    }

    public function test_export_requires_a_branch(): void
    {
        $response = $this->withSession(['logged_in' => true])
            ->postJson('/report/download-excel-pic-dealer', []);

        $response->assertUnprocessable()
            ->assertInvalid(['branch' => 'The branch field is required.']);
    }
}
