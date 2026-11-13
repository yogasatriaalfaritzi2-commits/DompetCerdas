<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Account extends BaseModel
{
    protected string $table = 'accounts';

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE user_id = :user_id AND is_active = 1 
            ORDER BY id ASC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table} 
            WHERE user_id = :user_id 
            ORDER BY is_active DESC, id ASC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function isOwnedByUser(int $accountId, int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $accountId, 'user_id' => $userId]);
        return (bool)$stmt->fetch();
    }

    public function getAccountById(int $accountId, int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $accountId, 'user_id' => $userId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'cash'       => 'Uang Tunai',
            'bank'       => 'Rekening Bank',
            'ewallet'    => 'E-Wallet',
            'investment' => 'Investasi',
            'credit'     => 'PayLater',
            default      => ucfirst($type),
        };
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, name, provider, type, account_number, balance, color, icon, is_active)
            VALUES (:user_id, :name, :provider, :type, :account_number, :balance, :color, :icon, 1)
        ");

        $stmt->execute([
            'user_id'        => $data['user_id'],
            'name'           => trim($data['name']),
            'provider'       => !empty($data['provider']) ? trim($data['provider']) : null,
            'type'           => $data['type'] ?? 'bank',
            'account_number' => !empty($data['account_number']) ? trim($data['account_number']) : null,
            'balance'        => (float)($data['balance'] ?? 0.00),
            'color'          => $data['color'] ?? '#0d6efd',
            'icon'           => $data['icon'] ?? 'bi-wallet2',
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateAccount(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET name = :name,
                provider = :provider,
                type = :type,
                account_number = :account_number,
                color = :color,
                icon = :icon
            WHERE id = :id AND user_id = :user_id
        ");

        return $stmt->execute([
            'id'             => $id,
            'user_id'        => $userId,
            'name'           => trim($data['name']),
            'provider'       => !empty($data['provider']) ? trim($data['provider']) : null,
            'type'           => $data['type'] ?? 'bank',
            'account_number' => !empty($data['account_number']) ? trim($data['account_number']) : null,
            'color'          => $data['color'] ?? '#0d6efd',
            'icon'           => $data['icon'] ?? 'bi-wallet2',
        ]);
    }

    public function updateBalance(int $id, float $newBalance): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET balance = :balance WHERE id = :id");
        return $stmt->execute(['id' => $id, 'balance' => $newBalance]);
    }

    public function adjustBalance(int $id, float $amountDelta): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET balance = balance + :amount WHERE id = :id");
        return $stmt->execute(['id' => $id, 'amount' => $amountDelta]);
    }

    public function getTotalBalance(int $userId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(balance), 0) AS total 
            FROM {$this->table} 
            WHERE user_id = :user_id AND is_active = 1
        ");
        $stmt->execute(['user_id' => $userId]);
        return (float)($stmt->fetchColumn() ?: 0.00);
    }

    public function deleteAccount(int $id, int $userId): bool
    {
        // Cek apakah akun memiliki transaksi terkait
        $stmtTx = $this->db->prepare("
            SELECT COUNT(*) FROM transactions 
            WHERE (account_id = :id OR to_account_id = :id) AND user_id = :user_id
        ");
        $stmtTx->execute(['id' => $id, 'user_id' => $userId]);
        $count = (int)$stmtTx->fetchColumn();

        if ($count > 0) {
            // Soft delete jika ada transaksi demi menjaga integritas rekam transaksi
            $stmt = $this->db->prepare("UPDATE {$this->table} SET is_active = 0 WHERE id = :id AND user_id = :user_id");
            return $stmt->execute(['id' => $id, 'user_id' => $userId]);
        }

        // Hard delete jika belum pernah ada transaksi
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function seedDefaultAccount(int $userId): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, name, type, balance, color, icon, is_active)
            VALUES (:user_id, 'Dompet Tunai', 'cash', 0.00, '#198754', 'bi-cash', 1)
        ");
        $stmt->execute(['user_id' => $userId]);
    }
}
