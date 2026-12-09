<?php

namespace App\Services;

class Platform
{
    /**
     * Cari platform dari sebuah URL. Mengembalikan key platform (tiktok, instagram, youtube) atau null.
     */
    public static function detect(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.)/', '', $host);

        foreach (config('klipo.platforms') as $key => $platform) {
            foreach ($platform['hosts'] as $allowed) {
                if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                    return $key;
                }
            }
        }

        return null;
    }

    public static function label(string $key): string
    {
        return config("klipo.platforms.$key.label", ucfirst($key));
    }
}
