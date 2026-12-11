<?php

use App\Services\YtDlpDownloader;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('klipo:cleanup', function () {
    $disk = Storage::disk('local');
    $limit = now()->subMinutes(config('klipo.cleanup_after'))->getTimestamp();
    $removed = 0;

    foreach ($disk->directories(config('klipo.temp_dir')) as $dir) {
        if (basename($dir) === '_runtime') {
            continue;
        }
        if (filemtime($disk->path($dir)) < $limit) {
            $disk->deleteDirectory($dir);
            $removed++;
        }
    }

    $this->info("Menghapus {$removed} folder sementara.");
})->purpose('Hapus file unduhan sementara yang sudah lama');

Schedule::command('klipo:cleanup')->everyTenMinutes();

Artisan::command('klipo:check', function () {
    // Pakai lokasi yang sama dengan yang diberikan ke yt-dlp.
    $ffmpegDir = YtDlpDownloader::ffmpegLocation();
    $ffmpeg = $ffmpegDir && is_dir($ffmpegDir) ? rtrim($ffmpegDir, '\\/').DIRECTORY_SEPARATOR.'ffmpeg' : ($ffmpegDir ?: 'ffmpeg');

    $checks = [
        'yt-dlp' => [config('klipo.yt_dlp_path'), '--version'],
        'ffmpeg' => [$ffmpeg, '-version'],
    ];
    $ok = true;

    foreach ($checks as $name => $command) {
        try {
            $result = Process::timeout(20)->env(YtDlpDownloader::environment())->run($command);
            $version = strtok(trim($result->output()), "\n");
            $result->successful()
                ? $this->info("✓ {$name}: {$version}")
                : $this->error("✗ {$name} gagal dijalankan: ".trim($result->errorOutput()));
            $ok = $ok && $result->successful();
        } catch (Throwable $e) {
            $this->error("✗ {$name} tidak ditemukan ({$command[0]}). Pasang dulu atau isi path-nya di .env.");
            $ok = false;
        }
    }

    $this->line('  Lokasi ffmpeg untuk yt-dlp: '.($ffmpegDir ?? '(tidak ditemukan)'));
    $this->line($ok ? 'Semua siap. Coba unduh lagi.' : 'Perbaiki yang bertanda ✗, lalu jalankan perintah ini lagi.');

    return $ok ? 0 : 1;
})->purpose('Cek apakah yt-dlp dan ffmpeg siap dipakai');
