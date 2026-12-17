<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Config\App;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Keamanan Session Cookie
            $lifetime = (int)\App\Config\Env::get('SESSION_LIFETIME', 7200);
            $secure = filter_var(\App\Config\Env::get('SESSION_SECURE', false), FILTER_VALIDATE_BOOLEAN);

            // Sesi disimpan di database agar tidak hilang saat instance hosting
            // berganti atau restart. Berkas sesi hanya dipakai bila DB belum siap.
            if (\App\Config\Database::isReady()) {
                @ini_set('session.gc_maxlifetime', (string)$lifetime);
                @session_set_save_handler(new DatabaseSessionHandler($lifetime), true);
            } else {
                $storageSessions = dirname(__DIR__, 2) . '/storage/sessions';
                if (!headers_sent() && is_dir($storageSessions) && is_writable($storageSessions)) {
                    @session_save_path($storageSessions);
                }
            }

            if (!headers_sent()) {
                session_set_cookie_params([
                    'lifetime' => $lifetime,
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $secure || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }

            @session_start();
        }
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function setFlash(string $type, string $message): void
    {
        self::start();
        $_SESSION['_flash'][$type] = $message;
    }

    public static function getFlash(string $type): ?string
    {
        self::start();
        if (isset($_SESSION['_flash'][$type])) {
            $msg = $_SESSION['_flash'][$type];
            unset($_SESSION['_flash'][$type]);
            return $msg;
        }
        return null;
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function validateCsrf(?string $token): bool
    {
        self::start();
        if (empty($token) || empty($_SESSION['_csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }
}
