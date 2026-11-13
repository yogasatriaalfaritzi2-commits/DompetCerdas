<?php

declare(strict_types=1);

namespace App\Config;

class App
{
    private static ?string $cachedBaseUrl = null;

    public static function name(): string
    {
        return (string)Env::get('APP_NAME', 'DompetCerdas');
    }

    public static function env(): string
    {
        return (string)Env::get('APP_ENV', 'development');
    }

    public static function isDebug(): bool
    {
        if (!(bool)Env::get('APP_DEBUG', true)) {
            return false;
        }

        // Jejak error berisi path internal dan status server. Di domain publik
        // cukup dicatat ke storage/logs/app.log, pengunjing tidak perlu melihatnya.
        return self::isLocalHost();
    }

    private static function isLocalHost(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

        if ($host === '') {
            return true; // CLI: cron.php, skrip migrasi, php -S dari terminal
        }

        $name = explode(':', $host)[0];

        if (filter_var($name, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return filter_var($name, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return $name === 'localhost'
            || $name === '::1'
            || str_ends_with($name, '.local')
            || str_ends_with($name, '.test')
            || str_ends_with($name, '.lan');
    }

    public static function url(string $path = ''): string
    {
        $baseUrl = self::baseUrl();
        $path = ltrim($path, '/');

        if ($path === '') {
            return $baseUrl === '' ? '/' : $baseUrl;
        }

        return "{$baseUrl}/{$path}";
    }

    /**
     * APP_URL hanya dipakai kalau host-nya sama dengan host yang sedang diakses.
     * Kalau beda (berkas yang sama dibuka dari domain hosting atau IP LAN), tautan
     * dibuat relatif terhadap root situs supaya tidak menunjuk ke localhost milik
     * pengunjung - di HP itu berubah jadi "kesalahan jaringan".
     */
    public static function baseUrl(): string
    {
        if (self::$cachedBaseUrl !== null) {
            return self::$cachedBaseUrl;
        }

        $configured = rtrim((string)Env::get('APP_URL', 'http://localhost/DompetCerdas'), '/');
        $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');

        // Tidak ada request (CLI, cron.php, cURL api) -> tidak ada host yang bisa dideteksi.
        if ($requestHost === '') {
            self::$cachedBaseUrl = $configured;
            return self::$cachedBaseUrl;
        }

        $configuredHost = (string)(parse_url($configured, PHP_URL_HOST) ?? '');
        if (strcasecmp($configuredHost, $requestHost) === 0) {
            self::$cachedBaseUrl = $configured;
            return self::$cachedBaseUrl;
        }

        self::$cachedBaseUrl = self::requestBasePath();
        return self::$cachedBaseUrl;
    }

    public static function asset(string $path = ''): string
    {
        return self::url('assets/' . ltrim($path, '/'));
    }

    /**
     * Folder tempat aplikasi ini terpasang pada host yang sedang diakses,
     * mis. "/DompetCerdas" di XAMPP atau "" bila docroot-nya folder public.
     */
    private static function requestBasePath(): string
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');

        return (string)preg_replace('#/public$#', '', $dir);
    }

    public static function timezone(): string
    {
        return (string)Env::get('APP_TIMEZONE', 'Asia/Jakarta');
    }
}
