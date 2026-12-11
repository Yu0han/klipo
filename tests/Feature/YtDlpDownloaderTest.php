<?php

namespace Tests\Feature;

use App\Exceptions\DownloadFailed;
use App\Services\YtDlpDownloader;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class YtDlpDownloaderTest extends TestCase
{
    private function expectFailure(string $stderr, string $expected, int $exitCode = 1): void
    {
        Process::fake(['*' => Process::result(errorOutput: $stderr, exitCode: $exitCode)]);

        try {
            (new YtDlpDownloader)->info('https://www.tiktok.com/@a/video/1');
            $this->fail('Seharusnya gagal');
        } catch (DownloadFailed $e) {
            $this->assertStringContainsString($expected, $e->getMessage());
        }
    }

    public function test_outdated_extractor_asks_to_update_yt_dlp(): void
    {
        $this->expectFailure('ERROR: [TikTok] 123: Unable to extract webpage video data; please report this issue', 'yt-dlp perlu diperbarui');
    }

    public function test_windows_missing_command_is_explained(): void
    {
        $this->expectFailure("'yt-dlp' is not recognized as an internal or external command", 'yt-dlp tidak ditemukan');
    }

    public function test_blocked_ip_is_explained(): void
    {
        $this->expectFailure('ERROR: [TikTok] 123: Your IP address is blocked from accessing this post', 'membatasi koneksi');
    }

    public function test_missing_binary_gives_clear_message(): void
    {
        config(['klipo.yt_dlp_path' => '/tidak/ada/yt-dlp']);

        $this->expectException(DownloadFailed::class);
        $this->expectExceptionMessage('yt-dlp tidak ditemukan');

        (new YtDlpDownloader)->info('https://youtu.be/abc');
    }

    public function test_debug_mode_returns_the_raw_error_line(): void
    {
        config(['app.debug' => true]);
        Process::fake(['*' => Process::result(errorOutput: "WARNING: x\nERROR: [youtube] abc: Sign in to confirm you're not a bot", exitCode: 1)]);

        $this->postJson('/api/info', ['url' => 'https://youtu.be/abc'])
            ->assertStatus(422)
            ->assertJson(['detail' => "ERROR: [youtube] abc: Sign in to confirm you're not a bot"]);
    }

    public function test_it_lists_available_resolutions(): void
    {
        $formats = [
            ['height' => 1080, 'vcodec' => 'avc1'],
            ['height' => 1072, 'vcodec' => 'vp9'],
            ['height' => 720, 'vcodec' => 'avc1'],
            ['height' => 360, 'vcodec' => 'avc1'],
            ['height' => null, 'vcodec' => 'none'],
            ['height' => 90, 'vcodec' => 'avc1'],
        ];

        $this->assertSame([1080, 720, 360], YtDlpDownloader::resolutions($formats));
    }

    public function test_download_asks_yt_dlp_for_the_chosen_resolution(): void
    {
        Process::fake(['*' => Process::result(exitCode: 1, errorOutput: 'ERROR: stop')]);

        try {
            (new YtDlpDownloader)->download('https://youtu.be/abc', 'mp4', 480);
        } catch (DownloadFailed) {
        }

        Process::assertRan(fn ($process) => in_array('res:480,vcodec:h264,acodec:m4a', $process->command, true));
    }

    public function test_download_retries_once_after_http_403(): void
    {
        Process::fake(['*' => Process::sequence()
            ->push(Process::result(errorOutput: 'ERROR: unable to download video data: HTTP Error 403: Forbidden', exitCode: 1))
            ->push(Process::result(errorOutput: 'ERROR: unable to download video data: HTTP Error 403: Forbidden', exitCode: 1))]);

        try {
            (new YtDlpDownloader)->download('https://youtu.be/abc', 'mp3');
            $this->fail('Seharusnya gagal');
        } catch (DownloadFailed $e) {
            $this->assertStringContainsString('Coba sekali lagi', $e->getMessage());
        }

        Process::assertRanTimes(fn () => true, 2);
    }

    public function test_yt_dlp_gets_its_own_temp_folder(): void
    {
        Process::fake(['*' => Process::result(output: '{"title":"Halo","duration":10}')]);

        (new YtDlpDownloader)->info('https://youtu.be/abc');

        Process::assertRan(fn ($process) => isset($process->environment['TEMP'])
            && is_dir($process->environment['TEMP'])
            && in_array('--no-cache-dir', $process->command, true));
    }
}
