@echo off
title Klipo Online
cd /d "%~dp0"

where cloudflared >nul 2>nul
if errorlevel 1 (
    echo cloudflared belum terpasang. Pasang dulu dengan:
    echo     winget install Cloudflare.cloudflared
    echo lalu tutup dan buka lagi terminal ini.
    pause
    exit /b 1
)

echo [1/2] Menyalakan server Klipo di http://127.0.0.1:8000 ...
start "Klipo Server" cmd /k "php artisan serve --no-reload --port=8000"
timeout /t 3 /nobreak >nul

echo [2/2] Membuka Klipo ke internet lewat Cloudflare Tunnel ...
echo.
echo   Cari baris berisi  https://....trycloudflare.com  di bawah ini.
echo   Itu alamat publik Klipo. Bagikan alamat itu.
echo   Tutup jendela ini (atau tekan Ctrl+C) untuk berhenti.
echo.
cloudflared tunnel --url http://127.0.0.1:8000
