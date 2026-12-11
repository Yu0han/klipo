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
    // KLIPO_FFMPEG_PATH boleh berisi folder atau file ffmpeg langsung.
    $ffmpeg = config('klipo.ffmpeg_path') ?: 'ffmpeg';
    if (is_dir($ffmpeg)) {
        $ffmpeg = rtrim($ffmpeg, '\\/').DIRECTORY_SEPARATOR.'ffmpeg';
    }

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

    $this->line($ok ? 'Semua siap. Coba unduh lagi.' : 'Perbaiki yang bertanda ✗, lalu jalankan perintah ini lagi.');

    return $ok ? 0 : 1;
})->purpose('Cek apakah yt-dlp dan ffmpeg siap dipakai');
