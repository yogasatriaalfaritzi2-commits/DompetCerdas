<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Config\Database;
use PDO;
use Throwable;

/**
 * DemoSeeder - Pengisian Data Demo Opsional untuk DompetCerdas.
 * 
 * PERHATIAN:
 * Data demo ini HANYA digunakan untuk demonstrasi, pengujian fitur, atau screenshot.
 * JANGAN PERNAH dijalankan di lingkungan produksi riil.
 */
class DemoSeeder
{
    public static function run(): array
    {
        $db = Database::getConnection();

        $demoEmail = 'demo@dompetcerdas.local';
        $demoPass = 'Demo12345!'; // password demo aman

        echo "=== MENJALANKAN DEMO SEEDER DOMPETCERDAS ===\n";

        try {
            $db->beginTransaction();

            // 1. Cek atau Buat User Demo
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $demoEmail]);
            $existing = $stmt->fetch();

            if ($existing) {
                $userId = (int)$existing['id'];
                echo "-> Pengguna demo sudah ada (User ID: {$userId}). Memperbarui data demo...\n";
                // Bersihkan data transaksi demo lama
                $db->exec("DELETE FROM transactions WHERE user_id = {$userId}");
                $db->exec("DELETE FROM accounts WHERE user_id = {$userId}");
                $db->exec("DELETE FROM debts WHERE user_id = {$userId}");                $db->exec("DELETE FROM bills WHERE user_id = {$userId}");
                $db->exec("DELETE FROM savings_goals WHERE user_id = {$userId}");
                $db->exec("DELETE FROM recurring_transactions WHERE user_id = {$userId}");
                $db->exec("DELETE FROM notifications WHERE user_id = {$userId}");
                $db->exec("DELETE FROM ai_insights WHERE user_id = {$userId}");
            } else {
                $stmtIns = $db->prepare("
                    INSERT INTO users (name, email, password, phone, created_at)
                    VALUES (:name, :email, :password, :phone, NOW())
                ");
                $stmtIns->execute([
                    'name'     => 'Demo User DompetCerdas',
                    'email'    => $demoEmail,
                    'password' => password_hash($demoPass, PASSWORD_BCRYPT),
                    'phone'    => '081234567890'
                ]);
                $userId = (int)$db->lastInsertId();
                echo "-> Pengguna demo baru berhasil dibuat (User ID: {$userId}).\n";

                // Tambahkan kategori default untuk pengguna demo jika belum ada
                $defaultCats = [
                    ['Gaji & Upah', 'income', '#198754', 'bi-cash-coin'],
                    ['Bonus & Hadiah', 'income', '#20c997', 'bi-gift'],
                    ['Makanan & Minuman', 'expense', '#fd7e14', 'bi-cup-straw'],
                    ['Transportasi', 'expense', '#0dcaf0', 'bi-car-front'],
                    ['Tagihan & Utilitas', 'expense', '#dc3545', 'bi-receipt'],
                    ['Belanja Kebutuhan', 'expense', '#6f42c1', 'bi-bag-check'],
                    ['Hiburan & Rekreasi', 'expense', '#e83e8c', 'bi-controller'],
                    ['Kesehatan', 'expense', '#d63384', 'bi-heart-pulse']
                ];
                $stmtCat = $db->prepare("
                    INSERT INTO categories (user_id, name, type, color, icon, created_at)
                    VALUES (:uid, :name, :type, :color, :icon, NOW())
                ");
                foreach ($defaultCats as $c) {
                    $stmtCat->execute([
                        'uid'   => $userId,
                        'name'  => $c[0],
                        'type'  => $c[1],
                        'color' => $c[2],
                        'icon'  => $c[3]
                    ]);
                }
            }

            // Ambil mapping kategori
            $stmtAllCats = $db->prepare("SELECT id, name, type FROM categories WHERE user_id = :uid");
            $stmtAllCats->execute(['uid' => $userId]);
            $catMap = [];
            foreach ($stmtAllCats->fetchAll() as $row) {
                $catMap[$row['name']] = (int)$row['id'];
            }

            // 2. Buat Akun / Dompet Demo
            $stmtAcc = $db->prepare("
                INSERT INTO accounts (user_id, name, provider, type, account_number, balance, color, icon, created_at)
                VALUES (:uid, :name, :provider, :type, :acc_no, :balance, :color, :icon, NOW())
            ");
            $accounts = [
                ['BCA Tabungan Utama', 'BCA', 'bank', '1234567890', 12500000.0, '#0d6efd', 'bi-bank'],
                ['Dompet Tunai', null, 'cash', null, 750000.0, '#198754', 'bi-cash'],
                ['GoPay', 'GoPay', 'ewallet', '081234567890', 600000.0, '#6610f2', 'bi-phone'],
                ['OVO', 'OVO', 'ewallet', '081298765432', 600000.0, '#0ea5e9', 'bi-phone']
            ];
            $accIds = [];
            foreach ($accounts as $a) {
                $stmtAcc->execute([
                    'uid'      => $userId,
                    'name'     => $a[0],
                    'provider' => $a[1],
                    'type'     => $a[2],
                    'acc_no'   => $a[3],
                    'balance'  => $a[4],
                    'color'    => $a[5],
                    'icon'     => $a[6]
                ]);
                $accIds[$a[0]] = (int)$db->lastInsertId();
            }

            // 3. Buat Transaksi Demo Bulan Berjalan
            $curYear = date('Y');
            $curMonth = date('m');
            $stmtTx = $db->prepare("
                INSERT INTO transactions (user_id, account_id, category_id, type, amount, transaction_date, payment_method, description, created_at)
                VALUES (:uid, :acc_id, :cat_id, :type, :amt, :tdate, :method, :desc, NOW())
            ");
            $demoTransactions = [
                [$accIds['BCA Tabungan Utama'], $catMap['Gaji & Upah'] ?? null, 'income', 15000000.0, "{$curYear}-{$curMonth}-01", 'transfer', 'Gaji Pokok Bulanan'],
                [$accIds['BCA Tabungan Utama'], $catMap['Tagihan & Utilitas'] ?? null, 'expense', 650000.0, "{$curYear}-{$curMonth}-03", 'transfer', 'Tagihan Listrik PLN'],
                [$accIds['Dompet Tunai'], $catMap['Makanan & Minuman'] ?? null, 'expense', 85000.0, "{$curYear}-{$curMonth}-04", 'cash', 'Makan Siang Resto Padang'],
                [$accIds['GoPay'], $catMap['Transportasi'] ?? null, 'expense', 45000.0, "{$curYear}-{$curMonth}-05", 'ewallet', 'Ongkos Ojol Berangkat Kantor'],
                [$accIds['BCA Tabungan Utama'], $catMap['Belanja Kebutuhan'] ?? null, 'expense', 1250000.0, "{$curYear}-{$curMonth}-07", 'debit', 'Belanja Mingguan Supermarket'],
                [$accIds['OVO'], $catMap['Makanan & Minuman'] ?? null, 'expense', 120000.0, "{$curYear}-{$curMonth}-10", 'ewallet', 'Pesan Makan Malam Online'],
                [$accIds['BCA Tabungan Utama'], $catMap['Hiburan & Rekreasi'] ?? null, 'expense', 350000.0, "{$curYear}-{$curMonth}-12", 'debit', 'Langganan Streaming & Bioskop']
            ];
            foreach ($demoTransactions as $t) {
                $stmtTx->execute([
                    'uid'    => $userId,
                    'acc_id' => $t[0],
                    'cat_id' => $t[1],
                    'type'   => $t[2],
                    'amt'    => $t[3],
                    'tdate'  => $t[4],
                    'method' => $t[5],
                    'desc'   => $t[6]
                ]);
            }

            // 4. Buat Utang & Piutang Demo
            $stmtDebt = $db->prepare("
                INSERT INTO debts (user_id, type, counterparty, description, amount, due_date, created_at)
                VALUES (:uid, :type, :party, :desc, :amt, :due, NOW())
            ");
            $stmtDebtPay = $db->prepare("
                INSERT INTO debt_payments (debt_id, user_id, amount, payment_date, notes, created_at)
                VALUES (:debt_id, :uid, :amt, :pdate, :notes, NOW())
            ");

            $stmtDebt->execute([
                'uid'   => $userId,
                'type'  => 'debt',
                'party' => 'Koperasi Sejahtera',
                'desc'  => 'Pinjaman modal usaha',
                'amt'   => 12000000.0,
                'due'   => date('Y-m-d', strtotime('+45 days')),
            ]);
            $debtId = (int)$db->lastInsertId();
            $stmtDebtPay->execute([
                'debt_id' => $debtId,
                'uid'     => $userId,
                'amt'     => 2500000.0,
                'pdate'   => date('Y-m-d', strtotime('-10 days')),
                'notes'   => 'Cicilan pertama',
            ]);

            $stmtDebt->execute([
                'uid'   => $userId,
                'type'  => 'receivable',
                'party' => 'Budi Santoso',
                'desc'  => 'Pinjaman yang harus diterima',
                'amt'   => 1500000.0,
                'due'   => date('Y-m-d', strtotime('+14 days')),
            ]);

            // 5. Buat Pengingat Tagihan Demo
            $stmtBill = $db->prepare("
                INSERT INTO bills (user_id, category_id, name, amount, due_date, status, frequency, created_at)
                VALUES (:uid, :cat_id, :name, :amt, :due, :status, :freq, NOW())
            ");
            $nextWeek = date('Y-m-d', strtotime('+7 days'));
            $endMonth = date('Y-m-t');
            $demoBills = [
                [$catMap['Tagihan & Utilitas'] ?? null, 'Internet Indihome / WiFi', 380000.0, $nextWeek, 'unpaid', 'monthly'],
                [$catMap['Tagihan & Utilitas'] ?? null, 'Air PDAM Bulanan', 120000.0, $endMonth, 'unpaid', 'monthly']
            ];
            foreach ($demoBills as $bill) {
                $stmtBill->execute([
                    'uid'    => $userId,
                    'cat_id' => $bill[0],
                    'name'   => $bill[1],
                    'amt'    => $bill[2],
                    'due'    => $bill[3],
                    'status' => $bill[4],
                    'freq'   => $bill[5]
                ]);
            }

            // 6. Buat Target Tabungan Demo
            $stmtGoal = $db->prepare("
                INSERT INTO savings_goals (user_id, name, target_amount, current_amount, target_date, status, created_at)
                VALUES (:uid, :name, :target, :current, :tdate, 'active', NOW())
            ");
            $demoGoals = [
                ['Dana Darurat 6 Bulan', 30000000.0, 12000000.0, date('Y-12-31')],
                ['Beli Laptop Baru', 15000000.0, 6500000.0, date('Y-m-d', strtotime('+6 months'))]
            ];
            foreach ($demoGoals as $g) {
                $stmtGoal->execute([
                    'uid'     => $userId,
                    'name'    => $g[0],
                    'target'  => $g[1],
                    'current' => $g[2],
                    'tdate'   => $g[3]
                ]);
            }

            // 7. Buat Transaksi Rutin Demo
            $stmtRec = $db->prepare("
                INSERT INTO recurring_transactions (user_id, account_id, category_id, type, frequency, amount, start_date, is_active, description, created_at)
                VALUES (:uid, :acc_id, :cat_id, 'expense', :freq, :amt, :sdate, 1, :desc, NOW())
            ");
            $stmtRec->execute([
                'uid'    => $userId,
                'acc_id' => $accIds['BCA Tabungan Utama'],
                'cat_id' => $catMap['Tagihan & Utilitas'] ?? null,
                'freq'   => 'monthly',
                'amt'    => 380000.0,
                'sdate'  => date('Y-m-01'),
                'desc'   => 'Auto debit tagihan internet'
            ]);

            $db->commit();
            echo "-> DemoSeeder SELESAI DENGAN SUKSES!\n";
            echo "   Akun Login Demo: {$demoEmail} / Password: {$demoPass}\n";

            return [
                'success' => true,
                'user_id' => $userId,
                'email'   => $demoEmail,
                'password'=> $demoPass
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            echo "-> DemoSeeder GAGAL: " . $e->getMessage() . "\n";
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }
}
