# Online-kan Klipo

Ada dua cara:

- **Cloudflare Tunnel dari laptop (gratis, tanpa kartu).** Klipo berjalan di laptop tapi bisa dibuka siapa saja lewat alamat `https://....trycloudflare.com`. YouTube tetap lancar karena memakai internet rumah. Situs hanya online selama laptop dan server menyala.
- **Render dengan Docker.** Online 24 jam, tapi Render bisa meminta kartu kredit meski memilih paket Free.

## Cara 1: Cloudflare Tunnel (Windows)

1. Pasang cloudflared (sekali saja), lalu tutup dan buka lagi terminal:
   ```
   winget install Cloudflare.cloudflared
   ```
2. Pastikan Klipo sudah siap: `npm run build` dan `php artisan klipo:check` menunjukkan semua ✓.
3. Klik dua kali **`online.bat`** di folder proyek (atau jalankan `online.bat` dari terminal).
4. Tunggu sampai muncul alamat seperti `https://kata-acak-kata.trycloudflare.com`. Itulah alamat publik Klipo.
5. Untuk berhenti, tutup kedua jendela (Klipo Server dan Klipo Online).

Catatan:
- Alamatnya berubah setiap kali `online.bat` dijalankan. Untuk alamat tetap, butuh akun Cloudflare dan domain sendiri.
- Matikan mode tidur laptop selama demo.

# Cara 2: Deploy ke Render (Docker)

Klipo dikemas dengan Docker (`Dockerfile`), lengkap dengan PHP, Apache, yt-dlp, ffmpeg, dan deno.
Image ini bisa dipakai di hosting Docker mana pun; panduan ini memakai paket gratis Render.

## Yang perlu disiapkan

- Akun GitHub yang memiliki repo `klipo`
- Akun [Render](https://render.com) (daftar pakai GitHub, tanpa kartu kredit)
- Sebuah `APP_KEY`: jalankan `php artisan key:generate --show` di laptop lalu salin hasilnya (diawali `base64:`)

## Langkah

1. Masuk ke Render, klik **New +** lalu pilih **Blueprint**.
2. Hubungkan akun GitHub dan pilih repo **klipo**. Render membaca `render.yaml` secara otomatis.
3. Isi variabel yang diminta:
   - `APP_KEY`: hasil `key:generate --show` tadi
   - `APP_URL`: `https://klipo.onrender.com` (sesuaikan dengan nama layanan yang diberikan Render)
4. Klik **Apply**. Build pertama memakan waktu sekitar 5 sampai 10 menit.
5. Setelah statusnya **Live**, buka alamat `https://<nama>.onrender.com`.

Setiap kali kamu `git push` ke `main`, Render membangun dan memasang versi baru secara otomatis.

## Yang perlu diketahui tentang paket gratis

- Layanan tidur setelah sekitar 15 menit tanpa pengunjung. Kunjungan berikutnya butuh kurang lebih 1 menit untuk bangun.
- RAM 512 MB dan CPU kecil, jadi durasi video dibatasi 15 menit (`KLIPO_MAX_DURATION=900`) supaya server tidak kewalahan.
- **YouTube sering memblokir server cloud** ("Sign in to confirm you're not a bot"). Ini terjadi di hampir semua hosting, gratis maupun berbayar. TikTok dan Instagram biasanya tetap bisa. Versi lengkap tetap berjalan normal di laptop.
- yt-dlp otomatis diperbarui setiap kali layanan dinyalakan.

## Cek kalau ada masalah

Buka tab **Logs** di Render. Error dari yt-dlp tercatat di sana (karena `APP_DEBUG=false`, detailnya tidak tampil di halaman).
