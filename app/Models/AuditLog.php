<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * AuditLog
 * Akses baca log aktivitas untuk Pusat Keamanan. Selalu dibatasi user_id
 * (ownership) dan dipaginasi agar tidak memuat seluruh tabel sekaligus.
 */
class AuditLog extends BaseModel
{
    protected string $table = 'audit_logs';

    public function countForUser(int $userId, ?string $action = null): int
    {
        if (!$this->db) {
            return 0;
        }
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE user_id = :user_id";
        $params = ['user_id' => $userId];
        if ($action !== null && $action !== '') {
            $sql .= " AND action = :action";
            $params['action'] = $action;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getForUser(int $userId, int $limit, int $offset, ?string $action = null): array
    {
        if (!$this->db) {
            return [];
        }
        $sql = "SELECT * FROM {$this->table} WHERE user_id = :user_id";
        if ($action !== null && $action !== '') {
            $sql .= " AND action = :action";
        }
        $sql .= " ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        if ($action !== null && $action !== '') {
            $stmt->bindValue('action', $action, PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Daftar aksi unik milik pengguna untuk filter dropdown.
     */
    public function actionsForUser(int $userId): array
    {
        if (!$this->db) {
            return [];
        }
        $stmt = $this->db->prepare("SELECT DISTINCT action FROM {$this->table} WHERE user_id = :user_id ORDER BY action ASC");
        $stmt->execute(['user_id' => $userId]);
        return array_column($stmt->fetchAll(), 'action');
    }

    /**
     * Label ramah untuk kode aksi audit (tanpa membocorkan data rahasia).
     */
    public static function actionLabel(string $action): string
    {
        $map = [
            'REGISTER'             => 'Pendaftaran akun',
            'LOGIN_SUCCESS'        => 'Login berhasil',
            'LOGIN_FAILED'         => 'Login gagal',
            'LOGIN_BLOCKED'        => 'Login diblokir (throttle)',
            'LOGOUT'               => 'Logout',
            'UPDATE_PROFILE'       => 'Perbarui profil',
            'PASSWORD_CHANGED'     => 'Ubah kata sandi',
            'UPDATE_PREFERENCES'   => 'Perbarui preferensi',
            'UPDATE_AVATAR'        => 'Perbarui foto profil',
            'DELETE_AVATAR'        => 'Hapus foto profil',
            'DELETE_ACCOUNT'       => 'Hapus akun',
            'SESSION_REVOKED'      => 'Cabut sesi perangkat',
            'SESSIONS_REVOKED_ALL' => 'Cabut semua sesi lain',
            'CREATE_TRANSACTION'   => 'Tambah transaksi',
            'UPDATE_TRANSACTION'   => 'Ubah transaksi',
            'DELETE_TRANSACTION'   => 'Hapus transaksi',
            'CREATE_ACCOUNT'       => 'Tambah akun kas',
            'UPDATE_ACCOUNT'       => 'Ubah akun kas',
            'CREATE_CATEGORY'      => 'Tambah kategori',
            'UPDATE_CATEGORY'      => 'Ubah kategori',
            'DELETE_CATEGORY'      => 'Hapus kategori',
            'CREATE_BILL'          => 'Tambah tagihan',
            'PAY_BILL'             => 'Bayar tagihan',
            'DELETE_BILL'          => 'Hapus tagihan',
            'CREATE_SAVINGS_GOAL'  => 'Tambah target tabungan',
            'SAVINGS_CONTRIBUTION' => 'Setor tabungan',
            'DELETE_SAVINGS_GOAL'  => 'Hapus target tabungan',
            'CREATE_DEBT'          => 'Tambah utang/piutang',
            'UPDATE_DEBT'          => 'Ubah utang/piutang',
            'PAY_DEBT'             => 'Bayar utang/piutang',
            'DELETE_DEBT'          => 'Hapus utang/piutang',
            'CREATE_RECURRING'     => 'Tambah transaksi rutin',
            'DELETE_RECURRING'     => 'Hapus transaksi rutin',
        ];
        return $map[$action] ?? $action;
    }
}