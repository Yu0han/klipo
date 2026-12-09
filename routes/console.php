<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('klipo:cleanup', function () {
    $disk = Storage::disk('local');
    $limit = now()->subMinutes(config('klipo.cleanup_after'))->getTimestamp();
    $removed = 0;

    foreach ($disk->directories(config('klipo.temp_dir')) as $dir) {
        if (filemtime($disk->path($dir)) < $limit) {
            $disk->deleteDirectory($dir);
            $removed++;
        }
    }

    $this->info("Menghapus {$removed} folder sementara.");
})->purpose('Hapus file unduhan sementara yang sudah lama');

Schedule::command('klipo:cleanup')->everyTenMinutes();
