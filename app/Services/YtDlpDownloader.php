<?php

namespace App\Services;

use App\Exceptions\DownloadFailed;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class YtDlpDownloader implements MediaDownloader
{
    public function info(string $url): array
    {
        $result = Process::timeout(60)->run([
            ...$this->baseCommand(),
            '--dump-single-json',
            '--skip-download',
            $url,
        ]);

        if ($result->failed()) {
            throw DownloadFailed::fromOutput($result->errorOutput());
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
        ];
    }

    public function download(string $url, string $format): string
    {
        $dir = Storage::disk('local')->path(config('klipo.temp_dir').'/'.Str::uuid());
        @mkdir($dir, 0775, true);

        $formatArgs = $format === 'mp3'
            ? ['-x', '--audio-format', 'mp3', '--audio-quality', '0']
            : ['-f', 'bv*[ext=mp4]+ba[ext=m4a]/b[ext=mp4]/bv*+ba/b', '--merge-output-format', 'mp4'];

        $result = Process::timeout(config('klipo.timeout'))->run([
            ...$this->baseCommand(),
            ...$formatArgs,
            '--match-filter', 'duration <= '.config('klipo.max_duration'),
            '-o', $dir.'/%(title).80B.%(ext)s',
            $url,
        ]);

        $files = glob($dir.'/*.'.$format) ?: [];

        if ($result->failed() || $files === []) {
            throw DownloadFailed::fromOutput($result->errorOutput());
        }

        return $files[0];
    }

    /**
     * @return list<string>
     */
    private function baseCommand(): array
    {
        $command = [config('klipo.yt_dlp_path'), '--no-playlist', '--no-warnings', '--restrict-filenames'];

        if ($ffmpeg = config('klipo.ffmpeg_path')) {
            array_push($command, '--ffmpeg-location', $ffmpeg);
        }

        return $command;
    }
}
