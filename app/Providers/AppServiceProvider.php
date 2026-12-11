<?php

namespace App\Providers;

use App\Services\MediaDownloader;
use App\Services\YtDlpDownloader;
use Dotenv\Dotenv;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaDownloader::class, YtDlpDownloader::class);
    }

    /**
     * `php artisan serve` hanya meneruskan sedikit variabel sistem ke server, sehingga
     * yt-dlp.exe di Windows kehilangan TEMP, USERPROFILE, dll. lalu crash. Teruskan semua
     * variabel sistem, kecuali yang berasal dari .env (supaya perubahan .env tetap terbaca).
     */
    private function keepSystemEnvironmentForServe(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $envFile = base_path('.env');
        $fromDotenv = is_file($envFile) ? array_keys(Dotenv::parse((string) file_get_contents($envFile))) : [];
        $system = array_keys(array_merge($_ENV, getenv() ?: []));

        ServeCommand::$passthroughVariables = array_values(array_unique([
            ...ServeCommand::$passthroughVariables,
            ...array_diff($system, $fromDotenv),
        ]));
    }

    public function boot(): void
    {
        $this->keepSystemEnvironmentForServe();

        // Batasi 20 permintaan per menit per IP supaya server tidak jebol.
        RateLimiter::for('media', fn (Request $request) => Limit::perMinute(20)
            ->by($request->ip())
            ->response(fn () => response()->json(['message' => 'Terlalu banyak permintaan. Tunggu sebentar ya.'], 429)));
    }
}
