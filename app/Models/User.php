<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class User extends BaseModel
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        if (!$this->db) {
            return null;
        }

        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (name, email, password, phone, failed_login_attempts)
            VALUES (:name, :email, :password, :phone, 0)
        ");

        $stmt->execute([
            'name'     => trim($data['name']),
            'email'    => strtolower(trim($data['email'])),
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'phone'    => $data['phone'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET name = :name, phone = :phone
            WHERE id = :id
        ");

        return $stmt->execute([
            'id'    => $id,
            'name'  => trim($data['name']),
            'phone' => $data['phone'] ?? null,
        ]);
    }

    public function updateAvatar(int $id, ?string $avatarPath): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET avatar = :avatar
            WHERE id = :id
        ");

        return $stmt->execute([
            'avatar' => $avatarPath,
            'id'     => $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET password = :password
            WHERE id = :id
        ");

        return $stmt->execute([
            'id'       => $id,
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
    }

    public function incrementFailedAttempts(int $id, int $currentAttempts): void
    {
        $newAttempts = $currentAttempts + 1;
        $lockUntil = null;

        // Kunci akun selama 15 menit jika gagal 5 kali berturut-turut
        if ($newAttempts >= 5) {
            $lockUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        }

        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET failed_login_attempts = :attempts, locked_until = :lock_until
            WHERE id = :id
        ");

        $stmt->execute([
            'id'         => $id,
            'attempts'   => $newAttempts,
            'lock_until' => $lockUntil,
        ]);
    }

    public function resetFailedAttempts(int $id): void
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET failed_login_attempts = 0, locked_until = NULL
            WHERE id = :id
        ");

        $stmt->execute(['id' => $id]);
    }

    public function updateLastLogin(int $id): void
    {
        if (!$this->db) {
            return;
        }
        // Jam PHP (zona waktu aplikasi), bukan NOW() database, agar tampilan
        // "login terakhir" konsisten dengan perhitungan sesi/idle.
        $stmt = $this->db->prepare("UPDATE {$this->table} SET last_login_at = :now WHERE id = :id");
        $stmt->execute(['now' => date('Y-m-d H:i:s'), 'id' => $id]);
    }
}
