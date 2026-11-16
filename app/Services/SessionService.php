<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Env;
use App\Helpers\DeviceParser;
use App\Helpers\Session;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserSession;

/**
 * SessionService
 * Mengelola sesi multi-perangkat: mencatat login, memvalidasi sesi berjalan
 * (revokasi & idle timeout), serta mencabut sesi per-perangkat atau semua.
 * Dirancang degrade dengan anggun: bila tabel user_sessions belum ada atau
 * query gagal, alur login/logout utama tetap berjalan normal.
 */
class SessionService
{
    private UserSession $sessionModel;
    private User $userModel;

    public function __construct()
    {
        $this->sessionModel = new UserSession();
        $this->userModel = new User();
    }

    /**
     * Batas idle (detik) sebelum auto-logout. Default 2 jam — tidak agresif
     * agar pengguna normal tidak mudah terkunci. Bisa diubah via .env.
     */
    public static function idleTimeout(): int
    {
        $val = (int)Env::get('SESSION_IDLE_TIMEOUT', 7200);
        return $val > 0 ? $val : 7200;
    }

    private function currentHash(): ?string
    {
        Session::start();
        $sid = session_id();
        return $sid !== '' ? UserSession::hashSessionId($sid) : null;
    }

    /**
     * Dipanggil setelah sesi autentikasi dibangun (login & registrasi).
     * Mencatat perangkat, memperbarui last_login, dan mengirim notifikasi login.
     */
    public function recordLogin(array $user): void
    {
        try {
            $userId = (int)$user['id'];
            $hash = $this->currentHash();
            if ($hash === null) {
                return;
            }

            $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $label = DeviceParser::label($ua);

            // Simpan waktu login sebelumnya untuk ditampilkan di Pusat Keamanan.
            $previous = $user['last_login_at'] ?? null;
            Session::set('previous_login_at', $previous);

            $this->sessionModel->record($userId, $hash, $ip, $ua !== '' ? $ua : null, $label);
            $this->userModel->updateLastLogin($userId);

            $this->notifyNewLogin($userId, $label, $ip);
        } catch (\Throwable) {
            // Pelacakan sesi tidak boleh menggagalkan login.
        }
    }

    private function notifyNewLogin(int $userId, string $label, ?string $ip): void
    {
        try {
            $waktu = date('d/m/Y H:i');
            $ipText = $ip ? " dari IP {$ip}" : '';
            (new Notification())->create([
                'user_id'    => $userId,
                'title'      => 'Login baru terdeteksi',
                'message'    => "Akun Anda baru saja masuk melalui {$label}{$ipText} pada {$waktu}. Jika ini bukan Anda, segera ubah kata sandi dan cabut sesi perangkat di Pusat Keamanan.",
                'type'       => 'info',
                'action_url' => 'security/sessions',
            ]);
        } catch (\Throwable) {
            // Notifikasi bersifat tambahan; abaikan bila gagal.
        }
    }

    /**
     * Validasi sesi berjalan untuk AuthMiddleware.
     * true  = sesi sah, lanjut.
     * false = sesi dicabut / idle melewati batas → wajib logout.
     * Sesi lama (sebelum fitur ini ada) diadopsi otomatis, tidak dipaksa logout.
     */
    public function validate(): bool
    {
        try {
            $hash = $this->currentHash();
            if ($hash === null) {
                return true; // tidak ada session id → biarkan middleware lain menangani
            }

            $row = $this->sessionModel->findByHash($hash);
            $userId = (int)Session::get('user_id');

            if ($row === null) {
                // Adopsi sesi yang belum tercatat (mis. login sebelum migrasi).
                if ($userId > 0) {
                    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
                    $this->sessionModel->record(
                        $userId,
                        $hash,
                        $_SERVER['REMOTE_ADDR'] ?? null,
                        $ua !== '' ? $ua : null,
                        DeviceParser::label($ua)
                    );
                }
                return true;
            }

            if (!empty($row['revoked_at'])) {
                return false;
            }

            $idle = self::idleTimeout();
            $lastActivity = strtotime((string)$row['last_activity']);
            if ($lastActivity !== false && (time() - $lastActivity) > $idle) {
                $this->sessionModel->revokeByHash($hash);
                return false;
            }

            // Perbarui aktivitas paling banyak sekali per menit agar tidak write tiap request.
            if ($lastActivity === false || (time() - $lastActivity) > 60) {
                $this->sessionModel->touch($hash);
            }

            return true;
        } catch (\Throwable) {
            // Bila pelacakan sesi error, jangan kunci pengguna keluar.
            return true;
        }
    }

    public function revokeCurrent(): void
    {
        try {
            $hash = $this->currentHash();
            if ($hash !== null) {
                $this->sessionModel->revokeByHash($hash);
            }
        } catch (\Throwable) {
        }
    }

    public function revokeDevice(int $sessionId, int $userId): bool
    {
        return $this->sessionModel->revoke($sessionId, $userId);
    }

    public function revokeAllOthers(int $userId): int
    {
        $hash = $this->currentHash();
        return $this->sessionModel->revokeAllExcept($userId, $hash ?? '');
    }

    public function activeSessions(int $userId): array
    {
        return $this->sessionModel->getActiveForUser($userId);
    }

    public function currentSessionHash(): ?string
    {
        return $this->currentHash();
    }
}