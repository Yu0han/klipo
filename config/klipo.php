<?php

return [
    // Path ke program yt-dlp dan ffmpeg. Biarkan default kalau sudah ada di PATH.
    'yt_dlp_path' => env('KLIPO_YTDLP_PATH', 'yt-dlp'),
    'ffmpeg_path' => env('KLIPO_FFMPEG_PATH'),

    // Batas durasi video (detik) supaya server tidak kewalahan.
    'max_duration' => (int) env('KLIPO_MAX_DURATION', 60 * 30),

    // Batas waktu proses unduh (detik).
    'timeout' => (int) env('KLIPO_TIMEOUT', 300),

    // Folder sementara, relatif terhadap storage/app.
    'temp_dir' => 'klipo-tmp',

    // File sementara yang lebih tua dari ini (menit) dihapus oleh `klipo:cleanup`.
    'cleanup_after' => (int) env('KLIPO_CLEANUP_AFTER', 30),

    // Domain yang didukung, dikelompokkan per platform.
    'platforms' => [
        'tiktok' => ['label' => 'TikTok', 'hosts' => ['tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com']],
        'instagram' => ['label' => 'Instagram', 'hosts' => ['instagram.com']],
        'youtube' => ['label' => 'YouTube', 'hosts' => ['youtube.com', 'youtu.be', 'music.youtube.com']],
    ],
];
