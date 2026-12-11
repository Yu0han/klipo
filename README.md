# Klipo

Website untuk mengunduh video dari **TikTok, Instagram Reels, YouTube, dan YouTube Shorts** sebagai **MP4** atau hanya audionya sebagai **MP3**. Cukup tempel link, pilih format, lalu file langsung tersimpan.

Dibuat dengan **Laravel 13**, **yt-dlp**, dan **ffmpeg**. Tampilan modern minimalis dengan tema gelap dan terang serta animasi ringan.

| Tema gelap | Tema terang |
|---|---|
| ![Tema gelap](docs/tema-gelap.png) | ![Tema terang](docs/tema-terang.png) |

## Fitur

- Tempel link (ada tombol *Tempel* dari clipboard), lalu pilih **MP4** atau **MP3**
- Pratinjau video: thumbnail, judul, kreator, dan durasi
- Pilih resolusi video (4K, 1080p, 720p, dst.) sesuai yang tersedia, default maks 1080p
- Deteksi platform otomatis, dan link yang tidak didukung ditolak dengan pesan yang jelas
- Tema gelap dan terang, tersimpan di browser dan mengikuti pengaturan sistem
- Batas 20 permintaan per menit per IP, serta batas durasi video
- File sementara langsung dihapus setelah dikirim, plus pembersihan otomatis terjadwal
- Responsif di HP, dan animasi mati otomatis untuk pengguna yang memilih *reduce motion*

## Cara kerja

```
Browser ── POST /api/info ──▶ MediaController ──▶ YtDlpDownloader ──▶ yt-dlp --dump-single-json
        ◀── judul, thumbnail ──┘
Browser ── POST /api/download ──▶ yt-dlp (+ ffmpeg untuk MP3/merge) ──▶ file dikirim lalu dihapus
```

| Bagian | File |
|---|---|
| Logika unduh (yt-dlp) | `app/Services/YtDlpDownloader.php` |
| Deteksi platform | `app/Services/Platform.php` |
| Endpoint API | `app/Http/Controllers/MediaController.php` |
| Validasi link | `app/Http/Requests/MediaRequest.php` |
| Halaman | `resources/views/home.blade.php`, `resources/css/app.css`, `resources/js/app.js` |
| Pengaturan | `config/klipo.php` |
| Pembersihan file | perintah `klipo:cleanup` di `routes/console.php` |

## Menjalankan di laptop

### 1. Pasang kebutuhan

| Program | Windows | macOS | Linux (Ubuntu) |
|---|---|---|---|
| PHP 8.3+ & Composer | [Laragon](https://laragon.org) atau [Herd](https://herd.laravel.com) | [Herd](https://herd.laravel.com) | `sudo apt install php8.3-cli php8.3-xml php8.3-curl php8.3-sqlite3 php8.3-mbstring composer` |
| Node.js 20+ | [nodejs.org](https://nodejs.org) | `brew install node` | `sudo apt install nodejs npm` |
| yt-dlp | `winget install yt-dlp` | `brew install yt-dlp` | `pip install -U yt-dlp` |
| ffmpeg | `winget install Gyan.FFmpeg` | `brew install ffmpeg` | `sudo apt install ffmpeg` |

Cek dengan `yt-dlp --version` dan `ffmpeg -version`. Kalau perintahnya tidak ditemukan, isi path lengkapnya di `.env` (`KLIPO_YTDLP_PATH`, `KLIPO_FFMPEG_PATH`).

### 2. Pasang proyek

```bash
git clone https://github.com/Yu0han/klipo.git
cd klipo
composer install
npm install
cp .env.example .env        # Windows PowerShell: copy .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Buka http://localhost:8000. Saat mengubah tampilan, jalankan `npm run dev` supaya halaman langsung diperbarui.

### 3. Tes

```bash
php artisan test
```

## Online-kan

Cara tercepat: jalankan `online.bat` (Cloudflare Tunnel, gratis tanpa kartu). Panduan lengkap, termasuk deploy Docker ke Render, ada di [DEPLOY.md](DEPLOY.md).

## Kalau unduhan gagal

1. Jalankan `php artisan klipo:check` untuk memastikan yt-dlp dan ffmpeg terbaca oleh Laravel.
2. Pastikan `APP_DEBUG=true` di `.env`. Pesan asli dari yt-dlp akan muncul di bawah pesan error di halaman, dan juga tercatat di `storage/logs/laravel.log`.
3. Perbarui yt-dlp: `yt-dlp -U` (atau `pip install -U yt-dlp`, atau `winget upgrade yt-dlp`).
4. Coba langsung di terminal: `yt-dlp "LINK_VIDEO"`. Kalau di sini juga gagal, masalahnya ada di yt-dlp atau jaringan, bukan di Laravel.

## Tips

- **Unduhan tiba-tiba gagal?** Platform sering mengubah sistemnya. Perbarui yt-dlp dengan `yt-dlp -U` (atau `pip install -U yt-dlp`).
- **Di server**, jalankan scheduler supaya file lama terhapus: `* * * * * php /path/klipo/artisan schedule:run`.
- Gunakan Klipo untuk konten milikmu sendiri atau yang sudah diizinkan pemiliknya, dan hormati aturan tiap platform.

## Lisensi

MIT
