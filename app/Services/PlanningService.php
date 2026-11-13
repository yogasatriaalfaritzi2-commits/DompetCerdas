<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\Notification;
use App\Models\SavingsGoal;
use App\Models\SavingsContribution;
use App\Models\Account;
use PDO;
use Throwable;

class PlanningService
{
    private PDO $db;
    private Notification $notifModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->notifModel = new Notification();
    }

    /**
     * Memproses kontribusi tabungan secara atomik:
     * 1. Tambah riwayat savings_contributions.
     * 2. Perbarui current_amount pada savings_goals (dan status achieved jika terpenuhi).
     * 3. Potong saldo akun dompet jika account_id disediakan.
     * 4. Kirim notifikasi jika target tercapai.
     */
    public function contributeSavings(int $userId, array $data): array
    {
        $goalId = (int)($data['savings_goal_id'] ?? 0);
        $accountId = !empty($data['account_id']) ? (int)$data['account_id'] : null;
        $amount = (float)($data['amount'] ?? 0);
        $date = trim($data['contribution_date'] ?? date('Y-m-d'));
        $notes = trim($data['notes'] ?? '');

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Nominal setoran tabungan harus lebih dari Rp 0.'];
        }

        $goalModel = new SavingsGoal();
        $goal = $goalModel->findByIdAndUser($goalId, $userId);
        if (!$goal) {
            return ['success' => false, 'message' => 'Target tabungan tidak ditemukan atau bukan milik Anda.'];
        }

        $accountModel = new Account();
        if ($accountId) {
            $account = $accountModel->getAccountById($accountId, $userId);
            if (!$account) {
                return ['success' => false, 'message' => 'Akun dompet/rekening sumber tidak ditemukan.'];
            }
            if ((float)$account['balance'] < $amount) {
                return ['success' => false, 'message' => 'Saldo akun tidak mencukupi untuk setoran sebesar ' . \App\Helpers\Format::rupiah($amount) . '.'];
            }
        }

        try {
            $this->db->beginTransaction();

            // 1. Simpan riwayat kontribusi
            $contribModel = new SavingsContribution();
            $contribModel->create([
                'savings_goal_id'   => $goalId,
                'user_id'           => $userId,
                'account_id'        => $accountId,
                'amount'            => $amount,
                'contribution_date' => $date,
                'notes'             => $notes !== '' ? $notes : null,
            ]);

            // 2. Naikkan progress tabungan
            $goalModel->adjustCurrentAmount($goalId, $amount);

            // 3. Potong saldo akun sumber (jika memilih potong rekening)
            if ($accountId) {
                $accountModel->adjustBalance($accountId, -$amount);

                // Catat mutasi di transaksi agar historis jelas
                $stmtTx = $this->db->prepare("
                    INSERT INTO transactions (user_id, account_id, payment_method, category_id, type, amount, transaction_date, description)
                    VALUES (:user_id, :account_id, 'transfer', :category_id, 'expense', :amount, :date, :desc)
                ");
                $stmtTx->execute([
                    'user_id'     => $userId,
                    'account_id'  => $accountId,
                    'category_id' => null,
                    'amount'      => $amount,
                    'date'        => $date,
                    'desc'        => "Alokasi Tabungan: {$goal['name']}",
                ]);
            }

            // 4. Cek apakah target baru saja tercapai
            $newCurrent = (float)$goal['current_amount'] + $amount;
            if ($newCurrent >= (float)$goal['target_amount']) {
                $this->notifModel->create([
                    'user_id'    => $userId,
                    'title'      => 'Target Tabungan Tercapai! 🎉',
                    'message'    => "Selamat! Target tabungan '{$goal['name']}' telah mencapai target " . \App\Helpers\Format::rupiah($goal['target_amount']) . "!",
                    'type'       => 'success',
                    'action_url' => 'savings',
                ]);
            }

            $this->db->commit();

            AuditService::log('SAVINGS_CONTRIBUTION', 'savings_goals', $goalId, [
                'amount' => $amount, 'account_id' => $accountId
            ], $userId);

            return ['success' => true, 'message' => 'Setoran tabungan berhasil dialokasikan!'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal mencatat setoran tabungan: ' . $e->getMessage()];
        }
    }

    /**
     * Memproses pembayaran tagihan:
     * 1. Ubah status bill menjadi paid.
     * 2. Buat pengeluaran di transactions & potong saldo akun kas (jika account_id dipilih).
     * 3. Beri notifikasi pelunasan.
     */
    public function payBill(int $userId, int $billId, ?int $accountId = null): array
    {
        $billModel = new \App\Models\Bill();
        $bill = $billModel->findByIdAndUser($billId, $userId);

        if (!$bill) {
            return ['success' => false, 'message' => 'Tagihan tidak ditemukan atau bukan milik Anda.'];
        }

        if ($bill['status'] === 'paid') {
            return ['success' => false, 'message' => 'Tagihan ini telah berstatus lunas.'];
        }

        $accountModel = new Account();
        if ($accountId) {
            $account = $accountModel->getAccountById($accountId, $userId);
            if (!$account) {
                return ['success' => false, 'message' => 'Akun pembayaran tidak ditemukan.'];
            }
            if ((float)$account['balance'] < (float)$bill['amount']) {
                return ['success' => false, 'message' => 'Saldo rekening tidak cukup untuk melunasi tagihan ini.'];
            }
        }

        try {
            $this->db->beginTransaction();

            // 1. Tandai lunas
            $billModel->markAsPaid($billId, $userId);

            // 2. Buat transaksi pengeluaran otomatis
            if ($accountId) {
                $accountModel->adjustBalance($accountId, -(float)$bill['amount']);

                $stmtTx = $this->db->prepare("
                    INSERT INTO transactions (user_id, account_id, payment_method, category_id, type, amount, transaction_date, description)
                    VALUES (:user_id, :account_id, 'transfer', :category_id, 'expense', :amount, CURDATE(), :desc)
                ");
                $stmtTx->execute([
                    'user_id'     => $userId,
                    'account_id'  => $accountId,
                    'category_id' => $bill['category_id'],
                    'amount'      => $bill['amount'],
                    'desc'        => "Pembayaran Tagihan: {$bill['name']}",
                ]);
            }

            // 3. Notifikasi Sukses
            $this->notifModel->create([
                'user_id'    => $userId,
                'title'      => 'Tagihan Lunas',
                'message'    => "Tagihan '{$bill['name']}' sebesar " . \App\Helpers\Format::rupiah($bill['amount']) . " telah berhasil dilunasi.",
                'type'       => 'success',
                'action_url' => 'bills',
            ]);

            $this->db->commit();

            AuditService::log('PAY_BILL', 'bills', $billId, ['amount' => $bill['amount']], $userId);

            return ['success' => true, 'message' => 'Tagihan berhasil ditandai lunas dan pembayaran tercatat.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal memproses pembayaran tagihan: ' . $e->getMessage()];
        }
    }

    /**
     * Memeriksa tagihan mendekati jatuh tempo dan mengirimkan notifikasi pengingat.
     */
    public function checkUpcomingBills(int $userId): void
    {
        $billModel = new \App\Models\Bill();
        $bills = $billModel->getAllForUser($userId);
        $today = date('Y-m-d');

        foreach ($bills as $b) {
            if ($b['status'] === 'paid') {
                continue;
            }

            $diffDays = (int)floor((strtotime($b['due_date']) - strtotime($today)) / 86400);

            if ($diffDays < 0) {
                // Lewat jatuh tempo (Overdue)
                $title = "Tagihan Jatuh Tempo Terlewat: {$b['name']}";
                if (!$this->notifModel->existsRecent($userId, $title, 'danger', $today)) {
                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => "Tagihan '{$b['name']}' sebesar " . \App\Helpers\Format::rupiah($b['amount']) . " telah melewati jatuh tempo ({$b['due_date']})!",
                        'type'       => 'danger',
                        'action_url' => 'bills',
                    ]);
                }
            } elseif ($diffDays <= (int)$b['reminder_days']) {
                // Mendekati jatuh tempo
                $title = "Pengingat Tagihan: {$b['name']}";
                if (!$this->notifModel->existsRecent($userId, $title, 'warning', $today)) {
                    $msg = $diffDays === 0 
                        ? "Tagihan '{$b['name']}' sebesar " . \App\Helpers\Format::rupiah($b['amount']) . " jatuh tempo HARI INI."
                        : "Tagihan '{$b['name']}' sebesar " . \App\Helpers\Format::rupiah($b['amount']) . " akan jatuh tempo dalam {$diffDays} hari lagi.";

                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => $msg,
                        'type'       => 'warning',
                        'action_url' => 'bills',
                    ]);
                }
            }
        }
    }

    /**
     * Memproses eksekusi transaksi berulang otomatis (Cron / Background Runner)
     * Dilengkapi mekanisme anti-duplikasi:
     * - Cek last_run_date agar tidak diproses 2 kali pada periode yang sama.
     * - Transaksi database atomik.
     */
    public function processRecurringTransactions(?int $targetUserId = null): array
    {
        $sql = "
            SELECT r.*, a.balance AS account_balance 
            FROM recurring_transactions r
            LEFT JOIN accounts a ON r.account_id = a.id
            WHERE r.is_active = 1
              AND r.start_date <= CURDATE()
              AND (r.end_date IS NULL OR r.end_date >= CURDATE())
        ";
        $params = [];
        if ($targetUserId !== null) {
            $sql .= " AND r.user_id = :user_id";
            $params['user_id'] = $targetUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $recurringList = $stmt->fetchAll();

        $processedCount = 0;
        $today = date('Y-m-d');
        $accountModel = new Account();

        foreach ($recurringList as $r) {
            $shouldRun = false;
            $lastRun = $r['last_run_date'];

            if (empty($lastRun)) {
                $shouldRun = true;
            } else {
                $lastTimestamp = strtotime($lastRun);
                $todayTimestamp = strtotime($today);

                switch ($r['frequency']) {
                    case 'daily':
                        // Boleh jalan jika hari terakhir jalan lebih awal dari hari ini
                        $shouldRun = ($todayTimestamp > $lastTimestamp);
                        break;
                    case 'weekly':
                        // Boleh jalan jika selisih minimal 7 hari
                        $shouldRun = (($todayTimestamp - $lastTimestamp) >= 7 * 86400);
                        break;
                    case 'monthly':
                        // Boleh jalan jika bulan atau tahun berbeda
                        $lastMonth = date('Y-m', $lastTimestamp);
                        $currentMonth = date('Y-m', $todayTimestamp);
                        $shouldRun = ($lastMonth !== $currentMonth);
                        break;
                    case 'yearly':
                        $lastYear = date('Y', $lastTimestamp);
                        $currentYear = date('Y', $todayTimestamp);
                        $shouldRun = ($lastYear !== $currentYear);
                        break;
                }
            }

            if (!$shouldRun) {
                continue;
            }

            // Eksekusi pembuatan transaksi secara aman & atomik
            try {
                $this->db->beginTransaction();

                $amount = (float)$r['amount'];
                $accountId = !empty($r['account_id']) ? (int)$r['account_id'] : null;

                // Masukkan transaksi baru
                $stmtTx = $this->db->prepare("
                    INSERT INTO transactions (user_id, account_id, payment_method, category_id, type, amount, transaction_date, description)
                    VALUES (:user_id, :account_id, 'transfer', :category_id, :type, :amount, :date, :desc)
                ");

                $desc = "Otomatis: " . ($r['description'] ?: "Transaksi Berulang ({$r['frequency']})");
                $stmtTx->execute([
                    'user_id'     => $r['user_id'],
                    'account_id'  => $accountId,
                    'category_id' => $r['category_id'],
                    'type'        => $r['type'],
                    'amount'      => $amount,
                    'date'        => $today,
                    'desc'        => $desc,
                ]);

                // Mutasi saldo akun kas
                if ($accountId) {
                    $delta = ($r['type'] === 'income') ? $amount : -$amount;
                    $accountModel->adjustBalance($accountId, $delta);
                }

                // Catat tanggal eksekusi terakhir untuk mencegah duplikasi di masa berikutnya
                $stmtUpd = $this->db->prepare("UPDATE recurring_transactions SET last_run_date = :today WHERE id = :id");
                $stmtUpd->execute(['today' => $today, 'id' => $r['id']]);

                // Berikan notifikasi in-app
                $this->notifModel->create([
                    'user_id'    => (int)$r['user_id'],
                    'title'      => 'Transaksi Berulang Diproses',
                    'message'    => "Transaksi otomatis '{$desc}' sebesar " . \App\Helpers\Format::rupiah($amount) . " telah berhasil dicatat.",
                    'type'       => 'info',
                    'action_url' => 'transactions',
                ]);

                $this->db->commit();
                $processedCount++;
            } catch (Throwable) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
        }

        return [
            'success'   => true,
            'processed' => $processedCount,
            'date'      => $today,
        ];
    }
}
