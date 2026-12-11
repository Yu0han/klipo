<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Klipo · Unduh video & MP3 dari TikTok, Instagram, YouTube</title>
    <meta name="description" content="Tempel link TikTok, Instagram Reels, YouTube atau Shorts, pilih MP4 atau MP3, lalu simpan.">
    <script>
        // Pasang tema sebelum halaman tampil supaya tidak berkedip.
        (() => {
            const saved = localStorage.getItem('klipo-theme');
            const prefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;
            document.documentElement.dataset.theme = saved ?? (prefersLight ? 'light' : 'dark');
        })();
    </script>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <meta name="theme-color" content="#D4FA4F">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Sora:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="page">
    <header class="container header">
        <a href="{{ route('home') }}" class="logo"><img src="/favicon.svg" alt="" width="32" height="32"><span>klipo<span class="dot">.</span></span></a>
        <div class="header-actions">
            <a href="#platform" class="muted-link">Platform</a>
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="Ganti tema">
                <svg class="icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
        </div>
    </header>

    <main class="container hero">
        <section class="hero-text">
            <div class="kicker up">
                <div class="eq" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                TikTok · Reels · YouTube · Shorts
            </div>
            <h1 class="up d1">Satu link.<br><span class="highlight">Video atau musik.</span></h1>
            <p class="lead up d2">Tempel tautan, pilih MP4 atau MP3, lalu simpan. Tanpa aplikasi, tanpa watermark.</p>

            <form class="up d3" data-form novalidate>
                <label for="url" class="sr-only">Link video</label>
                <div class="input-pill">
                    <input id="url" name="url" type="url" inputmode="url" autocomplete="off" placeholder="Tempel link di sini..." required>
                    <button type="button" class="paste-btn" data-paste>Tempel</button>
                    <button type="submit" class="btn-primary" data-submit>Unduh <span data-format-label>MP4</span></button>
                </div>
                <div class="formats" role="radiogroup" aria-label="Pilih format">
                    <button type="button" class="format is-active" role="radio" aria-checked="true" data-format="mp4">Video MP4</button>
                    <button type="button" class="format" role="radio" aria-checked="false" data-format="mp3">Audio MP3</button>
                </div>
                <div class="resolutions" data-resolutions hidden>
                    <span class="res-label" id="res-label">Resolusi</span>
                    <div class="res-list" role="radiogroup" aria-labelledby="res-label" data-res-list></div>
                </div>
                <p class="error" data-error role="alert" hidden></p>
                <code class="error-detail" data-error-detail hidden></code>
            </form>
        </section>

        <aside class="preview-wrap up d3" aria-live="polite">
            <span class="sticker sticker-mp4" aria-hidden="true">MP4</span>
            <span class="sticker sticker-mp3" aria-hidden="true">MP3</span>
            <div class="preview-card">
                <div class="thumb" data-thumb>
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/></svg>
                </div>
                <div class="meta">
                    <strong data-title>Pratinjau video muncul di sini</strong>
                    <span class="muted" data-subtitle>Tempel link lalu tekan Unduh</span>
                </div>
                <div class="progress"><div class="progress-bar" data-bar></div></div>
                <span class="status muted" data-status>Siap</span>
            </div>
        </aside>
    </main>

    <section id="platform" class="container chips">
        <span class="chip">TikTok</span>
        <span class="chip">Instagram Reels</span>
        <span class="chip">YouTube</span>
        <span class="chip">YouTube Shorts</span>
    </section>

    <footer class="container footer muted">
        Gunakan Klipo untuk konten milikmu sendiri atau yang sudah diizinkan pemiliknya.
    </footer>
</div>
</body>
</html>
