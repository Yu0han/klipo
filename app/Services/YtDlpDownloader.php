<?php

namespace App\Services;

use App\Exceptions\DownloadFailed;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

class YtDlpDownloader implements MediaDownloader
{
    public function info(string $url): array
    {
        $result = $this->run([
            ...$this->baseCommand(),
            '--dump-single-json',
            '--skip-download',
            $url,
        ], 60);

        if ($result->failed()) {
            throw DownloadFailed::fromOutput($result->errorOutput() ?: $result->output(), $result->exitCode());
        }

        $data = json_decode($result->output(), true) ?: [];

        $duration = isset($data['duration']) ? (int) $data['duration'] : null;
        if ($duration && $duration > config('klipo.max_duration')) {
            throw new DownloadFailed('Video terlalu panjang. Maksimal '.intdiv(config('klipo.max_duration'), 60).' menit.');
        }

        return [
            'title' => $data['title'] ?? 'Tanpa judul',
            'uploader' => $data['uploader'] ?? $data['channel'] ?? null,
            'duration' => $duration,
            'thumbnail' => $data['thumbnail'] ?? null,
            'platform' => Platform::detect($url) ?? 'lainnya',
            'resolutions' => self::resolutions($data['formats'] ?? []),
        ];
    }

    /**
     * Daftar resolusi (tinggi video) yang tersedia, dari besar ke kecil.
     *
     * @param  array<int, array<string, mixed>>  $formats
     * @return list<int>
     */
    public static function resolutions(array $formats): array
    {
        $heights = [];

        foreach ($formats as $format) {
            $height = (int) ($format['height'] ?? 0);
            $hasVideo = ($format['vcodec'] ?? 'none') !== 'none';

            if ($hasVideo && $height >= 144 && $height <= 4320) {
                $heights[] = self::normalizeHeight($height);
            }
        }

        $heights = array_values(array_unique($heights));
        rsort($heights);

        return $heights;
    }

    /**
     * Bulatkan ke resolusi standar (mis. 1072 jadi 1080) supaya pilihannya rapi.
     */
    private static function normalizeHeight(int $height): int
    {
        foreach ([4320, 2160, 1440, 1080, 720, 480, 360, 240, 144] as $standard) {
            if ($height >= $standard * 0.95) {
                return $standard;
            }
        }

        return $height;
    }

    public function download(string $url, string $format, ?int $resolution = null): string
    {
        $dir = Storage::disk('local')->path(config('klipo.temp_dir').'/'.Str::uuid());
        @mkdir($dir, 0775, true);

        $formatArgs = $format === 'mp3'
            ? ['-x', '--audio-format', 'mp3', '--audio-quality', '0']
            // Utamakan H.264 + AAC supaya bisa diputar di semua perangkat (AV1/VP9 sering tidak bisa).
            : ['-f', 'bv*+ba/b', '-S', 'res:'.($resolution ?? 1080).',vcodec:h264,acodec:m4a', '--merge-output-format', 'mp4'];

        $command = [
            ...$this->baseCommand(),
            ...$formatArgs,
            '--retries', '3', '--fragment-retries', '3',
            '--match-filter', 'duration <= '.config('klipo.max_duration'),
            '-o', $dir.'/%(title).80B.%(ext)s',
            $url,
        ];

        $result = $this->run($command, config('klipo.timeout'));

        // YouTube kadang menolak sementara (HTTP 403). Biasanya berhasil kalau dicoba sekali lagi.
        if ($result->failed() && str_contains($result->errorOutput(), 'HTTP Error 403')) {
            sleep(1);
            $result = $this->run($command, config('klipo.timeout'));
        }

        $files = glob($dir.'/*.'.$format) ?: [];

        if ($result->failed() || $files === []) {
            throw DownloadFailed::fromOutput($result->errorOutput() ?: $result->output(), $result->exitCode());
        }

        return $files[0];
    }

    /**
     * Jalankan yt-dlp. Kalau programnya tidak bisa dijalankan sama sekali, beri pesan yang jelas.
     *
     * @param  list<string>  $command
     */
    private function run(array $command, int $timeout): ProcessResult
    {
        try {
            return Process::timeout($timeout)->env(self::environment())->run($command);
        } catch (ProcessTimedOutException) {
            throw new DownloadFailed('Proses terlalu lama. Coba video yang lebih pendek.');
        } catch (Throwable $e) {
            Log::warning('Klipo: yt-dlp tidak bisa dijalankan', ['error' => $e->getMessage()]);
            throw DownloadFailed::missingYtDlp();
        }
    }

    /**
     * yt-dlp versi .exe (PyInstaller) butuh folder sementara. Di Windows, `php artisan serve`
     * membuang variabel TEMP/TMP, jadi kita sediakan folder sendiri di storage.
     *
     * @return array<string, string>
     */
    public static function environment(): array
    {
        $temp = Storage::disk('local')->path(config('klipo.temp_dir').'/_runtime');
        if (! is_dir($temp)) {
            @mkdir($temp, 0775, true);
        }

        $env = ['TEMP' => $temp, 'TMP' => $temp, 'TMPDIR' => $temp];

        // Tanpa SystemRoot, Python di Windows tidak bisa membuka koneksi jaringan (WinError 10106).
        if (PHP_OS_FAMILY === 'Windows') {
            $root = getenv('SystemRoot') ?: getenv('SYSTEMROOT') ?: getenv('windir') ?: 'C:\\Windows';
            $env += [
                'SystemRoot' => $root,
                'windir' => $root,
                'SystemDrive' => getenv('SystemDrive') ?: substr($root, 0, 2),
                'ComSpec' => getenv('ComSpec') ?: $root.'\\System32\\cmd.exe',
                'PATHEXT' => getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD',
            ];
        }

        return $env;
    }

    /**
     * Lokasi ffmpeg untuk yt-dlp: dari .env, atau dicari otomatis di PATH. Shortcut (misalnya
     * dari winget) diikuti ke file aslinya, karena yt-dlp kadang tidak mengenali shortcut.
     */
    public static function ffmpegLocation(): ?string
    {
        if ($configured = config('klipo.ffmpeg_path')) {
            return $configured;
        }

        $found = (new ExecutableFinder)->find('ffmpeg') ?? self::findFfmpegOnWindows();
        if (! $found) {
            return null;
        }

        $real = realpath($found) ?: $found;

        return dirname($real);
    }

    /**
     * Kalau ffmpeg tidak ada di PATH (sering terjadi di Windows setelah PATH berubah),
     * cari di lokasi pemasangan yang umum: winget, scoop, chocolatey, C:\ffmpeg, C:\tools.
     */
    private static function findFfmpegOnWindows(): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        $home = getenv('USERPROFILE') ?: (getenv('HOMEDRIVE').getenv('HOMEPATH'));
        $local = getenv('LOCALAPPDATA') ?: ($home ? $home.'\\AppData\\Local' : null);

        $patterns = array_filter([
            $local ? $local.'\\Microsoft\\WinGet\\Links\\ffmpeg.exe' : null,
            $local ? $local.'\\Microsoft\\WinGet\\Packages\\*FFmpeg*\\*\\bin\\ffmpeg.exe' : null,
            $home ? $home.'\\scoop\\shims\\ffmpeg.exe' : null,
            'C:\\ProgramData\\chocolatey\\bin\\ffmpeg.exe',
            'C:\\ffmpeg\\bin\\ffmpeg.exe',
            'C:\\tools\\ffmpeg\\bin\\ffmpeg.exe',
            'C:\\tools\\ffmpeg*\\bin\\ffmpeg.exe',
            'C:\\laragon\\bin\\ffmpeg*\\bin\\ffmpeg.exe',
        ]);

        foreach ($patterns as $pattern) {
            if ($matches = glob($pattern)) {
                return $matches[0];
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function baseCommand(): array
    {
        $command = [config('klipo.yt_dlp_path'), '--no-playlist', '--no-warnings', '--restrict-filenames', '--no-cache-dir'];

        if ($ffmpeg = self::ffmpegLocation()) {
            array_push($command, '--ffmpeg-location', $ffmpeg);
        }

        return $command;
    }
}
