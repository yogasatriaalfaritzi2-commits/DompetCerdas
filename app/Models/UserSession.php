<?php

declare(strict_types=1);

namespace App\Models;

/**
 * UserSession
 * Pelacakan sesi/perangkat aktif untuk Pusat Keamanan. Token sesi mentah
 * tidak pernah disimpan — hanya SHA-256 hash dari session id (session_hash).
 * Semua operasi dibatasi oleh user_id (ownership) di sisi server.
 */
class UserSession extends BaseModel
{
    protected string $table = 'user_sessions';

    public static function hashSessionId(string $sessionId): string
    {
        return hash('sha256', $sessionId);
    }

    /**
     * Stempel waktu memakai jam PHP (zona waktu aplikasi), BUKAN NOW() database.
     * MySQL terkelola bisa berjalan di zona waktu berbeda (mis. UTC) sementara
     * PHP memakai Asia/Jakarta; mencampur keduanya membuat perhitungan idle
     * salah dan memicu logout paksa. Tulis dan baca selalu pakai jam PHP agar konsisten.
     */
    private static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public function record(int $userId, string $sessionHash, ?string $ip, ?string $userAgent, string $deviceLabel): void
    {
        if (!$this->db) {
            return;
        }
        $now = self::now();
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table}
                (user_id, session_hash, ip_address, user_agent, device_label, last_activity, created_at, revoked_at)
            VALUES
                (:user_id, :session_hash, :ip, :ua, :label, :now, :now_created, NULL)
            ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                ip_address = VALUES(ip_address),
                user_agent = VALUES(user_agent),
                device_label = VALUES(device_label),
                last_activity = :now_update,
                revoked_at = NULL
        ");
        $stmt->execute([
            'user_id'      => $userId,
            'session_hash' => $sessionHash,
            'ip'           => $ip,
            'ua'           => $userAgent !== null ? substr($userAgent, 0, 500) : null,
            'label'        => substr($deviceLabel, 0, 120),
            'now'          => $now,
            'now_created'  => $now,
            'now_update'   => $now,
        ]);
    }

    public function findByHash(string $sessionHash): ?array
    {
        if (!$this->db) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE session_hash = :hash LIMIT 1");
        $stmt->execute(['hash' => $sessionHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getActiveForUser(int $userId): array
    {
        if (!$this->db) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table}
            WHERE user_id = :user_id AND revoked_at IS NULL
            ORDER BY last_activity DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function countActive(int $userId): int
    {
        if (!$this->db) {
            return 0;
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id AND revoked_at IS NULL");
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function touch(string $sessionHash): void
    {
        if (!$this->db) {
            return;
        }
        $stmt = $this->db->prepare("UPDATE {$this->table} SET last_activity = :now WHERE session_hash = :hash AND revoked_at IS NULL");
        $stmt->execute(['now' => self::now(), 'hash' => $sessionHash]);
    }

    public function revoke(int $id, int $userId): bool
    {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE {$this->table} SET revoked_at = :now WHERE id = :id AND user_id = :user_id AND revoked_at IS NULL");
        $stmt->execute(['now' => self::now(), 'id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function revokeByHash(string $sessionHash): void
    {
        if (!$this->db) {
            return;
        }
        $stmt = $this->db->prepare("UPDATE {$this->table} SET revoked_at = :now WHERE session_hash = :hash AND revoked_at IS NULL");
        $stmt->execute(['now' => self::now(), 'hash' => $sessionHash]);
    }

    /**
     * Cabut seluruh sesi perangkat lain milik pengguna, kecuali sesi berjalan.
     */
    public function revokeAllExcept(int $userId, string $exceptHash): int
    {
        if (!$this->db) {
            return 0;
        }
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET revoked_at = :now
            WHERE user_id = :user_id AND revoked_at IS NULL AND session_hash <> :except_hash
        ");
        $stmt->execute(['now' => self::now(), 'user_id' => $userId, 'except_hash' => $exceptHash]);
        return $stmt->rowCount();
    }

    /**
     * Tandai sesi yang sudah idle melewati batas sebagai revoked (auto-logout pasif).
     * Batas idle dihitung dari jam PHP, bukan NOW() database, agar zona waktu konsisten.
     */
    public function revokeIdle(int $idleSeconds): void
    {
        if (!$this->db || $idleSeconds <= 0) {
            return;
        }
        $cutoff = date('Y-m-d H:i:s', time() - $idleSeconds);
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET revoked_at = :now
            WHERE revoked_at IS NULL AND last_activity < :cutoff
        ");
        $stmt->execute(['now' => self::now(), 'cutoff' => $cutoff]);
    }
}