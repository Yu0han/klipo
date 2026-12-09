<?php

namespace Tests\Feature;

use App\Exceptions\DownloadFailed;
use App\Services\MediaDownloader;
use Tests\TestCase;

class MediaTest extends TestCase
{
    private function fakeDownloader(?string $file = null, ?string $error = null): void
    {
        $this->app->instance(MediaDownloader::class, new class($file, $error) implements MediaDownloader
        {
            public function __construct(private ?string $file, private ?string $error) {}

            public function info(string $url): array
            {
                if ($this->error) {
                    throw new DownloadFailed($this->error);
                }

                return ['title' => 'Video lucu', 'uploader' => 'kreator', 'duration' => 58, 'thumbnail' => null, 'platform' => 'tiktok'];
            }

            public function download(string $url, string $format): string
            {
                return $this->file;
            }
        });
    }

    public function test_home_page_shows_the_form(): void
    {
        $this->get('/')->assertOk()->assertSee('klipo')->assertSee('Tempel link di sini...', false);
    }

    public function test_info_requires_a_supported_link(): void
    {
        $this->postJson('/api/info', ['url' => 'https://example.com/video'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('url');

        $this->postJson('/api/info', [])->assertJsonValidationErrors('url');
    }

    public function test_info_returns_video_details(): void
    {
        $this->fakeDownloader();

        $this->postJson('/api/info', ['url' => 'https://www.tiktok.com/@kreator/video/123'])
            ->assertOk()
            ->assertJson(['title' => 'Video lucu', 'platform_label' => 'TikTok', 'duration' => 58]);
    }

    public function test_info_shows_friendly_error_when_download_fails(): void
    {
        $this->fakeDownloader(error: 'Video tidak tersedia atau sudah dihapus.');

        $this->postJson('/api/info', ['url' => 'https://youtu.be/abc'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Video tidak tersedia atau sudah dihapus.']);
    }

    public function test_download_sends_the_file_and_deletes_it(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'klipo').'.mp3';
        file_put_contents($file, 'audio');
        $this->fakeDownloader($file);

        $response = $this->post('/api/download', ['url' => 'https://www.instagram.com/reel/xyz/', 'format' => 'mp3']);

        $response->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
        $response->sendContent();
        $this->assertFileDoesNotExist($file);
    }

    public function test_download_rejects_unknown_format(): void
    {
        $this->postJson('/api/download', ['url' => 'https://youtu.be/abc', 'format' => 'avi'])
            ->assertJsonValidationErrors('format');
    }
}
