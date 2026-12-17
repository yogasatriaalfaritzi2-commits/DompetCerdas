<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\Transaction;
use App\Models\Account;
use App\Models\Category;
use PDO;
use RuntimeException;
use Throwable;

class TransactionService
{
    private PDO $db;
    private Transaction $txModel;
    private Account $accountModel;
    private Category $categoryModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->txModel = new Transaction();
        $this->accountModel = new Account();
        $this->categoryModel = new Category();
    }

    /**
     * Membuat transaksi baru (income/expense) dengan eksekusi atomik database.
     */
    public function createTransaction(int $userId, array $data): array
    {
        $type = $data['type'] ?? '';
        $amount = (float)($data['amount'] ?? 0);
        $transactionDate = trim($data['transaction_date'] ?? '');
        $accountId = !empty($data['account_id']) ? (int)$data['account_id'] : null;
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $paymentMethod = !empty($data['payment_method']) ? trim($data['payment_method']) : 'cash';
        $description = trim($data['description'] ?? '');

        // 1. Validasi Input
        if (!in_array($type, ['income', 'expense'], true)) {
            return ['success' => false, 'message' => 'Tipe transaksi harus berupa pemasukan atau pengeluaran.'];
        }

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Nominal transaksi harus bernilai lebih dari Rp 0.'];
        }

        if (empty($transactionDate) || !strtotime($transactionDate)) {
            return ['success' => false, 'message' => 'Format tanggal transaksi tidak valid.'];
        }

        if (!$accountId || !$this->accountModel->isOwnedByUser($accountId, $userId)) {
            return ['success' => false, 'message' => 'Akun dompet/rekening tidak valid atau bukan milik Anda.'];
        }

        if ($categoryId && !$this->categoryModel->isOwnedByUser($categoryId, $userId)) {
            // Cek apakah kategori global default
            $cat = $this->categoryModel->find($categoryId);
            if (!$cat || ($cat['user_id'] !== null && (int)$cat['user_id'] !== $userId)) {
                return ['success' => false, 'message' => 'Kategori yang dipilih tidak valid.'];
            }
        }

        // 2. Eksekusi Atomik dengan Database Transaction
        try {
            $this->db->beginTransaction();

            // Simpan record transaksi
            $stmt = $this->db->prepare("
                INSERT INTO transactions (user_id, account_id, payment_method, category_id, type, amount, transaction_date, description)
                VALUES (:user_id, :account_id, :payment_method, :category_id, :type, :amount, :transaction_date, :description)
            ");

            $stmt->execute([
                'user_id'          => $userId,
                'account_id'       => $accountId,
                'payment_method'   => $paymentMethod,
                'category_id'      => $categoryId,
                'type'             => $type,
                'amount'           => $amount,
                'transaction_date' => $transactionDate,
                'description'      => $description !== '' ? $description : null,
            ]);

            $txId = (int)$this->db->lastInsertId();

            // Mutasi saldo akun keuangan
            $delta = ($type === 'income') ? $amount : -$amount;
            $this->accountModel->adjustBalance($accountId, $delta);

            $this->db->commit();

            AuditService::log('CREATE_TRANSACTION', 'transactions', $txId, [
                'type' => $type, 'amount' => $amount, 'account_id' => $accountId
            ], $userId);

            return ['success' => true, 'message' => 'Transaksi berhasil dicatat dan saldo diperbarui.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            @error_log('[TransactionService::createTransaction] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mencatat transaksi. Silakan coba lagi.'];
        }
    }

    /**
     * Memperbarui transaksi yang ada dengan kompensasi saldo secara aman.
     */
    public function updateTransaction(int $txId, int $userId, array $data): array
    {
        $existing = $this->txModel->findByIdAndUser($txId, $userId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Transaksi tidak ditemukan atau bukan milik Anda.'];
        }

        // Jika tipe transfer, tidak diperkenankan ubah via edit biasa (disarankan hapus & buat baru)
        if ($existing['type'] === 'transfer') {
            return ['success' => false, 'message' => 'Transaksi transfer antarakun tidak dapat diubah langsung. Hapus transaksi jika ingin membatalkan.'];
        }

        $type = $data['type'] ?? $existing['type'];
        $amount = (float)($data['amount'] ?? $existing['amount']);
        $transactionDate = trim($data['transaction_date'] ?? $existing['transaction_date']);
        $accountId = (int)($data['account_id'] ?? $existing['account_id']);
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $paymentMethod = !empty($data['payment_method']) ? trim($data['payment_method']) : $existing['payment_method'];
        $description = trim($data['description'] ?? '');

        if (!in_array($type, ['income', 'expense'], true)) {
            return ['success' => false, 'message' => 'Tipe transaksi harus berupa pemasukan atau pengeluaran.'];
        }

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Nominal transaksi harus lebih besar dari Rp 0.'];
        }

        if (!$this->accountModel->isOwnedByUser($accountId, $userId)) {
            return ['success' => false, 'message' => 'Akun keuangan tidak valid.'];
        }

        if ($categoryId) {
            $cat = $this->categoryModel->find($categoryId);
            if (!$cat || ($cat['user_id'] !== null && (int)$cat['user_id'] !== $userId)) {
                return ['success' => false, 'message' => 'Kategori yang dipilih tidak valid.'];
            }
        }

        try {
            $this->db->beginTransaction();

            // 1. Batalkan efek saldo transaksi lama
            $oldAmount = (float)$existing['amount'];
            $oldAccId = (int)$existing['account_id'];
            $revertDelta = ($existing['type'] === 'income') ? -$oldAmount : $oldAmount;
            $this->accountModel->adjustBalance($oldAccId, $revertDelta);

            // 2. Terapkan efek saldo baru
            $newDelta = ($type === 'income') ? $amount : -$amount;
            $this->accountModel->adjustBalance($accountId, $newDelta);

            // 3. Update tabel transaksi
            $stmt = $this->db->prepare("
                UPDATE transactions
                SET account_id = :account_id,
                    payment_method = :payment_method,
                    category_id = :category_id,
                    type = :type,
                    amount = :amount,
                    transaction_date = :transaction_date,
                    description = :description
                WHERE id = :id AND user_id = :user_id
            ");

            $stmt->execute([
                'id'               => $txId,
                'user_id'          => $userId,
                'account_id'       => $accountId,
                'payment_method'   => $paymentMethod,
                'category_id'      => $categoryId,
                'type'             => $type,
                'amount'           => $amount,
                'transaction_date' => $transactionDate,
                'description'      => $description !== '' ? $description : null,
            ]);

            $this->db->commit();

            AuditService::log('UPDATE_TRANSACTION', 'transactions', $txId, [
                'type' => $type, 'amount' => $amount
            ], $userId);

            return ['success' => true, 'message' => 'Transaksi berhasil diperbarui dan saldo telah disesuaikan.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            @error_log('[TransactionService::updateTransaction] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengubah transaksi. Silakan coba lagi.'];
        }
    }

    /**
     * Menghapus transaksi dan memulihkan saldo akun asal secara atomik.
     */
    public function deleteTransaction(int $txId, int $userId): array
    {
        $existing = $this->txModel->findByIdAndUser($txId, $userId);
        if (!$existing) {
            return ['success' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }

        try {
            $this->db->beginTransaction();

            $amount = (float)$existing['amount'];

            if ($existing['type'] === 'transfer') {
                // Pulihkan saldo akun pengirim dan kurangi akun penerima
                if (!empty($existing['account_id'])) {
                    $this->accountModel->adjustBalance((int)$existing['account_id'], $amount);
                }
                if (!empty($existing['to_account_id'])) {
                    $this->accountModel->adjustBalance((int)$existing['to_account_id'], -$amount);
                }
            } elseif ($existing['type'] === 'income') {
                // Pemasukan dihapus -> kurangi saldo
                if (!empty($existing['account_id'])) {
                    $this->accountModel->adjustBalance((int)$existing['account_id'], -$amount);
                }
            } elseif ($existing['type'] === 'expense') {
                // Pengeluaran dihapus -> kembalikan saldo
                if (!empty($existing['account_id'])) {
                    $this->accountModel->adjustBalance((int)$existing['account_id'], $amount);
                }
            }

            // Hapus record transaksi
            $stmt = $this->db->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
            $stmt->execute(['id' => $txId, 'user_id' => $userId]);

            $this->db->commit();

            AuditService::log('DELETE_TRANSACTION', 'transactions', $txId, ['amount' => $amount], $userId);

            return ['success' => true, 'message' => 'Transaksi berhasil dihapus dan saldo akun telah dipulihkan.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            @error_log('[TransactionService::deleteTransaction] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menghapus transaksi. Silakan coba lagi.'];
        }
    }
}
