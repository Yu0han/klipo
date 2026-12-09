<?php

namespace App\Exceptions;

use RuntimeException;

class DownloadFailed extends RuntimeException
{
    public static function fromOutput(string $output): self
    {
        $message = match (true) {
            str_contains($output, 'Private video'), str_contains($output, 'login required'), str_contains($output, 'Sign in') => 'Video ini privat atau butuh login, jadi tidak bisa diunduh.',
            str_contains($output, 'Unsupported URL') => 'Link ini tidak dikenali. Pastikan itu link video, bukan link profil.',
            str_contains($output, 'not available'), str_contains($output, 'removed') => 'Video tidak tersedia atau sudah dihapus.',
            default => 'Gagal memproses video. Coba lagi sebentar lagi.',
        };

        return new self($message);
    }
}
