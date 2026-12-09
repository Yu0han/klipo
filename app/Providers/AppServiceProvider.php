<?php

namespace App\Providers;

use App\Services\MediaDownloader;
use App\Services\YtDlpDownloader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaDownloader::class, YtDlpDownloader::class);
    }

    public function boot(): void
    {
        // Batasi 20 permintaan per menit per IP supaya server tidak jebol.
        RateLimiter::for('media', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip())
            ->response(fn () => response()->json(['message' => 'Terlalu banyak permintaan. Tunggu sebentar ya.'], 429)));
    }
}
