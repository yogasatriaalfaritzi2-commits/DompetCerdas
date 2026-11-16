<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * DeviceParser
 * Menerjemahkan User-Agent menjadi label perangkat yang mudah dibaca
 * (browser + sistem operasi) untuk halaman Pusat Keamanan. Hanya membaca
 * string UA yang sudah dikirim browser; tidak mengumpulkan data tambahan.
 */
class DeviceParser
{
    public static function browser(string $ua): string
    {
        if ($ua === '') {
            return 'Perangkat tidak dikenal';
        }
        // Urutan penting: edge/chrome/safari sama-sama memuat token "Chrome"/"Safari".
        if (preg_match('/EdgA?\//i', $ua) || stripos($ua, 'Edg/') !== false) {
            return 'Microsoft Edge';
        }
        if (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) {
            return 'Opera';
        }
        if (stripos($ua, 'SamsungBrowser') !== false) {
            return 'Samsung Internet';
        }
        if (stripos($ua, 'Firefox') !== false || stripos($ua, 'FxiOS') !== false) {
            return 'Firefox';
        }
        if (stripos($ua, 'Chrome') !== false || stripos($ua, 'CriOS') !== false) {
            return 'Chrome';
        }
        if (stripos($ua, 'Safari') !== false) {
            return 'Safari';
        }
        if (stripos($ua, 'curl') !== false) {
            return 'curl';
        }
        return 'Browser lain';
    }

    public static function os(string $ua): string
    {
        if ($ua === '') {
            return '';
        }
        if (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            return 'iOS';
        }
        if (stripos($ua, 'Android') !== false) {
            return 'Android';
        }
        if (stripos($ua, 'Windows') !== false) {
            return 'Windows';
        }
        if (stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false) {
            return 'macOS';
        }
        if (stripos($ua, 'CrOS') !== false) {
            return 'ChromeOS';
        }
        if (stripos($ua, 'Linux') !== false) {
            return 'Linux';
        }
        return '';
    }

    public static function deviceType(string $ua): string
    {
        if (stripos($ua, 'iPad') !== false || stripos($ua, 'Tablet') !== false) {
            return 'Tablet';
        }
        if (stripos($ua, 'Mobile') !== false || stripos($ua, 'iPhone') !== false || stripos($ua, 'Android') !== false) {
            return 'Ponsel';
        }
        return 'Desktop';
    }

    /**
     * Label ringkas, mis. "Chrome di Windows" atau "Safari di iPhone".
     */
    public static function label(string $ua): string
    {
        $browser = self::browser($ua);
        $os = self::os($ua);
        $type = self::deviceType($ua);

        if ($os === 'iOS') {
            $os = stripos($ua, 'iPad') !== false ? 'iPad' : 'iPhone';
        }

        $label = $os !== '' ? "{$browser} di {$os}" : $browser;
        return "{$label} ({$type})";
    }
}