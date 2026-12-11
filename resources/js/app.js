const $ = (sel) => document.querySelector(sel);
const csrf = document.querySelector('meta[name="csrf-token"]').content;

// ---------- Tema gelap / terang ----------
$('[data-theme-toggle]').addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('klipo-theme', next);
});

// ---------- State ----------
let format = 'mp4';
let info = null; // info video untuk link yang sedang ditempel
let resolution = null; // tinggi video yang dipilih, mis. 720

function resolutionLabel(height) {
    return { 4320: '8K', 2160: '4K', 1440: '2K' }[height] ?? `${height}p`;
}

function updateButton() {
    const label = format === 'mp4' && resolution ? resolutionLabel(resolution) : format.toUpperCase();
    $('[data-format-label]').textContent = label;
}

function renderResolutions() {
    const list = info?.resolutions ?? [];
    const show = format === 'mp4' && list.length > 1;
    $('[data-resolutions]').hidden = !show;
    if (!show) return;

    $('[data-res-list]').replaceChildren(
        ...list.map((height) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'res' + (height === resolution ? ' is-active' : '');
            btn.setAttribute('role', 'radio');
            btn.setAttribute('aria-checked', String(height === resolution));
            btn.textContent = resolutionLabel(height);
            btn.addEventListener('click', () => {
                resolution = height;
                renderResolutions();
                updateButton();
            });
            return btn;
        }),
    );
}

function resetInfo() {
    info = null;
    resolution = null;
    renderResolutions();
    updateButton();
}

$('#url').addEventListener('input', () => {
    if (info && $('#url').value.trim() !== info.url) resetInfo();
});

// ---------- Pilih format ----------
document.querySelectorAll('[data-format]').forEach((btn) => {
    btn.addEventListener('click', () => {
        format = btn.dataset.format;
        document.querySelectorAll('[data-format]').forEach((b) => {
            const active = b === btn;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-checked', String(active));
        });
        renderResolutions();
        updateButton();
    });
});

// ---------- Tombol tempel ----------
$('[data-paste]').addEventListener('click', async () => {
    try {
        $('#url').value = (await navigator.clipboard.readText()).trim();
        if (info && $('#url').value !== info.url) resetInfo();
    } catch {
        $('#url').focus();
    }
});

// ---------- Helper UI ----------
const ui = {
    error(message, detail) {
        $('[data-error]').textContent = message;
        $('[data-error]').hidden = !message;
        $('[data-error-detail]').textContent = detail ?? '';
        $('[data-error-detail]').hidden = !detail;
    },
    status(text, state) {
        $('[data-status]').textContent = text;
        const bar = $('[data-bar]');
        bar.classList.toggle('is-loading', state === 'loading');
        bar.classList.toggle('is-done', state === 'done');
    },
    busy(on) {
        $('[data-submit]').disabled = on;
    },
    preview(info) {
        const thumb = $('[data-thumb]');
        thumb.style.backgroundImage = info.thumbnail ? `url("${info.thumbnail}")` : '';
        thumb.classList.toggle('has-image', Boolean(info.thumbnail));
        $('[data-title]').textContent = info.title;
        const parts = [info.uploader && `@${info.uploader}`, info.platform_label, formatDuration(info.duration)];
        $('[data-subtitle]').textContent = parts.filter(Boolean).join(' · ');
    },
};

function formatDuration(seconds) {
    if (!seconds) return null;
    const m = Math.floor(seconds / 60);
    const s = String(seconds % 60).padStart(2, '0');
    return `${m}:${s}`;
}

async function post(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body),
    });
    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
        const error = new Error(firstError ?? data.message ?? 'Terjadi kesalahan. Coba lagi.');
        error.detail = data.detail;
        throw error;
    }
    return response;
}

function fileNameFrom(response) {
    const header = response.headers.get('Content-Disposition') ?? '';
    const match = header.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
    return match ? decodeURIComponent(match[1]) : `klipo.${format}`;
}

// ---------- Alur utama: info -> (pilih resolusi) -> unduh ----------
$('[data-form]').addEventListener('submit', async (event) => {
    event.preventDefault();
    const url = $('#url').value.trim();
    ui.error('');

    if (!url) {
        ui.error('Tempel link videonya dulu.');
        return;
    }

    ui.busy(true);
    try {
        // Langkah 1: ambil info (sekali per link).
        if (!info || info.url !== url) {
            ui.status('Mengambil info video...', 'loading');
            info = { ...(await (await post('/api/info', { url })).json()), url };
            ui.preview(info);

            const list = info.resolutions ?? [];
            resolution = list.find((h) => h <= 1080) ?? list[0] ?? null;
            renderResolutions();
            updateButton();

            // Ada beberapa resolusi: biarkan pengguna memilih dulu.
            if (format === 'mp4' && list.length > 1) {
                ui.status('Pilih resolusi, lalu tekan Unduh.', null);
                return;
            }
        }

        // Langkah 2: unduh.
        const label = format === 'mp3' ? 'MP3' : resolution ? resolutionLabel(resolution) : 'video';
        ui.status(format === 'mp3' ? 'Mengubah ke MP3...' : `Menyiapkan video ${label}...`, 'loading');
        const response = await post('/api/download', { url, format, resolution: format === 'mp4' ? resolution : null });
        const blob = await response.blob();

        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = fileNameFrom(response);
        link.click();
        URL.revokeObjectURL(link.href);

        ui.status('Selesai! File sudah tersimpan.', 'done');
    } catch (err) {
        ui.error(err.message, err.detail);
        ui.status('Gagal', null);
    } finally {
        ui.busy(false);
    }
});
