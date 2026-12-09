<?php

namespace App\Services;

interface MediaDownloader
{
    /**
     * Ambil info video: title, uploader, duration, thumbnail, platform.
     *
     * @return array{title: string, uploader: ?string, duration: ?int, thumbnail: ?string, platform: string}
     */
    public function info(string $url): array;

    /**
     * Unduh video sebagai mp4 atau mp3. Mengembalikan path absolut file hasil.
     */
    public function download(string $url, string $format): string;
}
