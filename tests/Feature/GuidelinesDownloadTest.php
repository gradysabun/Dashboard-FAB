<?php

namespace Tests\Feature;

use App\Models\MenuModel;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class GuidelinesDownloadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_is_redirected_from_guidelines_download(): void
    {
        $response = $this->get('/report/guidelines-download');

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_sees_files_from_public_file_directory(): void
    {
        $this->authenticateUser();
        $path = tempnam(public_path('file'), 'guidelines-test-');
        file_put_contents($path, str_repeat('x', 1536));
        $filename = basename($path);

        try {
            $response = $this->get('/report/guidelines-download');

            $response->assertOk()
                ->assertSee('Guidelines Download')
                ->assertSee($filename)
                ->assertSee('1.5 KB')
                ->assertSee('href="'.route('report.user-manual.guidelines-download.download', [
                    'filename' => $filename,
                ]).'"', false);
        } finally {
            unlink($path);
        }
    }

    public function test_download_route_returns_the_selected_file(): void
    {
        $this->authenticateUser(false);
        $path = tempnam(public_path('file'), 'guidelines-download-test-');
        file_put_contents($path, 'guidelines');
        $filename = basename($path);

        try {
            $response = $this->get(route('report.user-manual.guidelines-download.download', [
                'filename' => $filename,
            ]));

            $response->assertDownload($filename);
        } finally {
            unlink($path);
        }
    }

    public function test_download_route_returns_not_found_for_missing_file(): void
    {
        $this->authenticateUser(false);

        $response = $this->get('/report/guidelines-download/not-present.pdf');

        $response->assertNotFound();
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
}
