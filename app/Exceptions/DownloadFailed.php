<?php

namespace App\Exceptions;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class DownloadFailed extends RuntimeException
{
    public const MISSING_YTDLP = 'yt-dlp tidak ditemukan di komputer ini. Pasang yt-dlp atau isi KLIPO_YTDLP_PATH di .env, lalu cek dengan `php artisan klipo:check`.';

    /** Pesan asli dari yt-dlp, ditampilkan hanya saat APP_DEBUG=true. */
    public ?string $detail = null;

    public static function fromOutput(string $output, int|string|null $exitCode = null): self
    {
        $output = trim($output);
        $lower = strtolower($output);

        Log::warning('Klipo: yt-dlp gagal', ['exit_code' => $exitCode, 'output' => $output]);

        $message = match (true) {
            in_array($exitCode, [127, 9009], true),
            $output === '' && $exitCode === 1,
            str_contains($lower, 'is not recognized'),
            str_contains($lower, 'command not found'),
            str_contains($lower, 'no such file or directory') => self::MISSING_YTDLP,
            str_contains($lower, 'ffmpeg') && (str_contains($lower, 'not found') || str_contains($lower, 'not installed')) => 'ffmpeg belum terpasang atau tidak ditemukan. Cek dengan `php artisan klipo:check`.',
            str_contains($lower, 'private video'), str_contains($lower, 'login required'), str_contains($lower, 'sign in'), str_contains($lower, 'log in') => 'Video ini privat atau butuh login, jadi tidak bisa diunduh.',
            str_contains($lower, 'unsupported url') => 'Link ini tidak dikenali. Pastikan itu link video, bukan link profil.',
            str_contains($lower, 'ip address is blocked'), str_contains($lower, 'http error 429') => 'Platform sedang membatasi koneksi dari jaringanmu. Coba lagi nanti atau pakai jaringan lain.',
            str_contains($lower, 'http error 403') => 'Platform sedang menolak unduhan sementara. Coba sekali lagi. Kalau terus gagal, perbarui yt-dlp dengan `pip install -U yt-dlp`.',
            str_contains($lower, 'unable to extract'), str_contains($lower, 'please report this issue') => 'yt-dlp perlu diperbarui. Jalankan `yt-dlp -U` (atau `pip install -U yt-dlp`) lalu coba lagi.',
            str_contains($lower, 'not available'), str_contains($lower, 'removed'), str_contains($lower, 'http error 404') => 'Video tidak tersedia atau sudah dihapus.',
            default => 'Gagal memproses video. Coba lagi sebentar lagi.',
        };

        $e = new self($message);
        $e->detail = self::lastErrorLine($output) ?: ($exitCode !== null ? "yt-dlp berhenti dengan kode {$exitCode} tanpa pesan." : null);

        return $e;
    }

    public static function missingYtDlp(): self
    {
        return new self(self::MISSING_YTDLP);
    }

    private static function lastErrorLine(string $output): ?string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $output))));
        $errors = array_values(array_filter($lines, fn ($l) => str_starts_with($l, 'ERROR')));

        if ($errors) {
            return end($errors);
        }

        // Crash Python (traceback): tampilkan beberapa baris terakhir supaya penyebabnya terlihat.
        return $lines ? implode("\n", array_slice($lines, -6)) : null;
    }
}
