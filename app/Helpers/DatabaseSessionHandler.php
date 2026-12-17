<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Config\Database;
use PDO;

/**
 * Penyimpanan sesi PHP di tabel MySQL.
 * Berkas sesi di hosting edge bisa hilang saat instance berganti/restart,
 * sehingga pengguna tiba-tiba diminta login lagi. Sesi di database tetap
 * konsisten lintas instance dan lintas restart.
 * Tabel dibuat sekali oleh Database::ensureSchema(); handler ini hanya
 * membaca/menulis baris agar tidak ada DDL di setiap request.
 * Semua stempel waktu ditulis dari jam PHP (bukan NOW()) agar zona waktu konsisten.
 */
final class DatabaseSessionHandler implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    private ?PDO $pdo = null;
    private int $ttl;

    public function __construct(int $ttlSeconds)
    {
        $this->ttl = $ttlSeconds > 0 ? $ttlSeconds : 7200;
    }

    private function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = Database::getConnection();
            // Batasi waktu tunggu agar sesi yang lambat/locked tidak menggantung request.
            try {
                $this->pdo->exec('SET SESSION innodb_lock_wait_timeout = 3, lock_wait_timeout = 3, max_execution_time = 5000');
            } catch (\Throwable) {
            }
        }

        return $this->pdo;
    }

    private function cutoff(int $seconds): string
    {
        return date('Y-m-d H:i:s', time() - $seconds);
    }

    public function open(string $path, string $name): bool
    {
        try {
            $this->pdo();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $stmt = $this->pdo()->prepare(
                'SELECT `data` FROM `php_sessions` WHERE `id` = :id AND `last_activity` >= :cutoff LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':cutoff' => $this->cutoff($this->ttl)]);
            $data = $stmt->fetchColumn();

            return $data === false ? '' : (string)$data;
        } catch (\Throwable) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $stmt = $this->pdo()->prepare(
                'INSERT INTO `php_sessions` (`id`, `data`, `last_activity`) VALUES (:id, :data, :ts)
                 ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `last_activity` = VALUES(`last_activity`)'
            );
            return $stmt->execute([':id' => $id, ':data' => $data, ':ts' => date('Y-m-d H:i:s')]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->pdo()->prepare('DELETE FROM `php_sessions` WHERE `id` = :id');
            return $stmt->execute([':id' => $id]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->pdo()->prepare('DELETE FROM `php_sessions` WHERE `last_activity` < :cutoff');
            $stmt->execute([':cutoff' => $this->cutoff(max($max_lifetime, $this->ttl))]);

            return $stmt->rowCount();
        } catch (\Throwable) {
            return false;
        }
    }

    public function validateId(string $id): bool
    {
        try {
            $stmt = $this->pdo()->prepare(
                'SELECT 1 FROM `php_sessions` WHERE `id` = :id AND `last_activity` >= :cutoff LIMIT 1'
            );
            $stmt->execute([':id' => $id, ':cutoff' => $this->cutoff($this->ttl)]);

            return $stmt->fetchColumn() !== false;
        } catch (\Throwable) {
            return false;
        }
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        try {
            $stmt = $this->pdo()->prepare('UPDATE `php_sessions` SET `last_activity` = :ts WHERE `id` = :id');
            return $stmt->execute([':id' => $id, ':ts' => date('Y-m-d H:i:s')]);
        } catch (\Throwable) {
            return false;
        }
    }
}
