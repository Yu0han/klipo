<?php

namespace App\Services;

interface MediaDownloader
{
    /**
     * Ambil info video: title, uploader, duration, thumbnail, platform.
     *
     * @return array{title: string, uploader: ?string, duration: ?int, thumbnail: ?string, platform: string, resolutions: list<int>}
     */
    public function info(string $url): array;

    /**
     * Unduh video sebagai mp4 atau mp3. $resolution = tinggi maksimum (mis. 720), null = terbaik
     * (maks 1080p). Mengembalikan path absolut file hasil.
     */
    public function download(string $url, string $format, ?int $resolution = null): string;
}
