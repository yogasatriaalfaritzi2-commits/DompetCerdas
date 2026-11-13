<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Category extends BaseModel
{
    protected string $table = 'categories';

    /**
     * Mengambil kategori yang dapat diakses oleh user tertentu (default sistem + milik user).
     */
    public function getForUser(int $userId, ?string $type = null): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE (user_id = :user_id OR user_id IS NULL)";
        $params = ['user_id' => $userId];

        if ($type !== null) {
            $sql .= " AND type = :type";
            $params['type'] = $type;
        }

        $sql .= " ORDER BY user_id DESC, name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Memeriksa kepemilikan kategori untuk otorisasi akses (hanya milik user yang boleh diedit/dihapus).
     */
    public function isOwnedByUser(int $categoryId, int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :id AND user_id = :user_id LIMIT 1");
        $stmt->execute(['id' => $categoryId, 'user_id' => $userId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Membuat kategori baru milik pengguna.
     */
    public function createForUser(int $userId, array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, name, type, icon, color, is_default)
            VALUES (:user_id, :name, :type, :icon, :color, 0)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'name'    => $data['name'],
            'type'    => $data['type'],
            'icon'    => $data['icon'],
            'color'   => $data['color'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Memperbarui kategori milik pengguna.
     */
    public function updateForUser(int $categoryId, int $userId, array $data): void
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET name = :name, type = :type, icon = :icon, color = :color
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            'name'    => $data['name'],
            'type'    => $data['type'],
            'icon'    => $data['icon'],
            'color'   => $data['color'],
            'id'      => $categoryId,
            'user_id' => $userId,
        ]);
    }

    /**
     * Menghapus kategori milik pengguna.
     */
    public function deleteForUser(int $categoryId, int $userId): void
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $categoryId, 'user_id' => $userId]);
    }

    /**
     * Mengecek duplikasi nama kategori pada tipe yang sama untuk satu pengguna.
     */
    public function nameExists(int $userId, string $name, string $type, ?int $excludeId = null): bool
    {
        $sql = "SELECT id FROM {$this->table}
                WHERE user_id = :user_id AND type = :type AND LOWER(name) = LOWER(:name)";
        $params = ['user_id' => $userId, 'type' => $type, 'name' => $name];

        if ($excludeId !== null) {
            $sql .= " AND id <> :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    /**
     * Menghitung jumlah pemakaian kategori pada transaksi, tagihan, dan transaksi berulang.
     */
    public function countUsage(int $categoryId): int
    {
        $total = 0;
        foreach (['transactions', 'bills', 'recurring_transactions'] as $table) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE category_id = :category_id");
            $stmt->execute(['category_id' => $categoryId]);
            $total += (int)$stmt->fetchColumn();
        }
        return $total;
    }

    /**
     * Menyemai (seed) kategori bawaan untuk pengguna baru.
     */
    public function seedDefaultCategories(int $userId): void
    {
        $defaultCategories = [
            // Pemasukan
            ['name' => 'Gaji & Upah', 'type' => 'income', 'icon' => 'bi-cash-coin', 'color' => '#198754'],
            ['name' => 'Bonus & THR', 'type' => 'income', 'icon' => 'bi-gift', 'color' => '#20c997'],
            ['name' => 'Investasi & Bunga', 'type' => 'income', 'icon' => 'bi-graph-up', 'color' => '#0d6efd'],
            ['name' => 'Bisnis Sampingan', 'type' => 'income', 'icon' => 'bi-shop', 'color' => '#6f42c1'],
            ['name' => 'Pemasukan Lainnya', 'type' => 'income', 'icon' => 'bi-wallet', 'color' => '#6c757d'],

            // Pengeluaran
            ['name' => 'Makanan & Minuman', 'type' => 'expense', 'icon' => 'bi-cup-hot', 'color' => '#dc3545'],
            ['name' => 'Transportasi & Bensin', 'type' => 'expense', 'icon' => 'bi-car-front', 'color' => '#fd7e14'],
            ['name' => 'Tagihan & Utilitas', 'type' => 'expense', 'icon' => 'bi-receipt', 'color' => '#ffc107'],
            ['name' => 'Belanja Kebutuhan', 'type' => 'expense', 'icon' => 'bi-cart', 'color' => '#d63384'],
            ['name' => 'Hiburan & Hobi', 'type' => 'expense', 'icon' => 'bi-controller', 'color' => '#6610f2'],
            ['name' => 'Kesehatan & Medis', 'type' => 'expense', 'icon' => 'bi-heart-pulse', 'color' => '#e83e8c'],
            ['name' => 'Pendidikan', 'type' => 'expense', 'icon' => 'bi-mortarboard', 'color' => '#0dcaf0'],
            ['name' => 'Pengeluaran Lainnya', 'type' => 'expense', 'icon' => 'bi-tags', 'color' => '#adb5bd'],
        ];

        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, name, type, icon, color, is_default)
            VALUES (:user_id, :name, :type, :icon, :color, 1)
        ");

        foreach ($defaultCategories as $cat) {
            $stmt->execute([
                'user_id' => $userId,
                'name'    => $cat['name'],
                'type'    => $cat['type'],
                'icon'    => $cat['icon'],
                'color'   => $cat['color'],
            ]);
        }
    }
}
