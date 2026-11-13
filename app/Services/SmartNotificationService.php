<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notification;
use App\Models\UserPreference;
use App\Config\Database;
use PDO;

/**
 * SmartNotificationService
 * Menghasilkan notifikasi cerdas non-duplikatif berdasarkan preferensi pengguna:
 * - Peringatan anggaran & pengeluaran meningkat
 * - Tagihan mendekati jatuh tempo
 * - Target tabungan belum tercapai
 * - Perubahan pola pengeluaran
 * - Ringkasan keuangan bulanan & rekomendasi penghematan
 */
class SmartNotificationService
{
    private PDO $db;
    private Notification $notifModel;
    private UserPreference $prefModel;
    private FinancialIntelligenceService $intelService;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->notifModel = new Notification();
        $this->prefModel = new UserPreference();
        $this->intelService = new FinancialIntelligenceService();
    }

    /**
     * Mengevaluasi dan memicu seluruh notifikasi cerdas untuk satu pengguna.
     */
    public function evaluateSmartNotifications(int $userId): array
    {
        $prefs = $this->prefModel->getForUser($userId);
        $generated = [];

        // 1. Tagihan mendekati jatuh tempo
        if (!empty($prefs['notif_bill_due'])) {
            $billsGen = $this->checkBillsDue($userId);
            $generated = array_merge($generated, $billsGen);
        }

        // 2. Lonjakan pengeluaran dibanding bulan sebelumnya
        if (!empty($prefs['notif_spending_increase'])) {
            $spendingGen = $this->checkSpendingSurge($userId);
            $generated = array_merge($generated, $spendingGen);
        }

        // 3. Peringatan target tabungan belum tercapai / jatuh tempo
        if (!empty($prefs['notif_savings_target'])) {
            $savingsGen = $this->checkSavingsTargetStatus($userId);
            $generated = array_merge($generated, $savingsGen);
        }

        // 4. Deteksi pola pengeluaran baru / anomali
        if (!empty($prefs['notif_pattern_change'])) {
            $patternGen = $this->checkPatternChanges($userId);
            $generated = array_merge($generated, $patternGen);
        }

        // 5. Ringkasan bulanan & rekomendasi hemat
        if (!empty($prefs['notif_monthly_summary'])) {
            $summaryGen = $this->checkMonthlySummaryNotif($userId);
            $generated = array_merge($generated, $summaryGen);
        }

        return $generated;
    }

    private function checkBillsDue(int $userId): array
    {
        $generated = [];
        $stmt = $this->db->prepare("
            SELECT b.*, DATEDIFF(b.due_date, CURDATE()) AS days_left
            FROM bills b
            WHERE b.user_id = :uid AND b.status IN ('unpaid', 'overdue')
              AND b.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
        ");
        $stmt->execute(['uid' => $userId]);
        $dueBills = $stmt->fetchAll();

        foreach ($dueBills as $b) {
            $daysLeft = (int)$b['days_left'];
            $title = $daysLeft < 0 ? "Tagihan Terlambat: {$b['name']}" : "Pengingat Tagihan: {$b['name']}";
            $type = $daysLeft < 0 ? 'danger' : 'warning';
            $msg = $daysLeft < 0 
                ? "Tagihan sebesar Rp " . number_format((float)$b['amount'], 0, ',', '.') . " telah melewati jatuh tempo ({$b['due_date']}). Segera selesaikan pembayaran."
                : "Tagihan sebesar Rp " . number_format((float)$b['amount'], 0, ',', '.') . " jatuh tempo dalam {$daysLeft} hari ({$b['due_date']}).";

            // Cegah duplikasi notifikasi dalam 24 jam terakhir
            $since = date('Y-m-d H:i:s', strtotime('-1 day'));
            if (!$this->notifModel->existsRecent($userId, $title, $type, $since)) {
                $this->notifModel->create([
                    'user_id'    => $userId,
                    'title'      => $title,
                    'message'    => $msg,
                    'type'       => $type,
                    'action_url' => 'bills',
                ]);
                $generated[] = $title;
            }
        }

        return $generated;
    }

    private function checkSpendingSurge(int $userId): array
    {
        $generated = [];
        $patterns = $this->intelService->detectSpendingPatterns($userId);

        foreach ($patterns['patterns'] as $pat) {
            if ($pat['type'] === 'spending_surge') {
                $title = "Peringatan Pengeluaran: " . $pat['title'];
                $since = date('Y-m-d H:i:s', strtotime('-7 days'));
                if (!$this->notifModel->existsRecent($userId, $title, 'warning', $since)) {
                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => $pat['description'],
                        'type'       => 'warning',
                        'action_url' => 'intelligence',
                    ]);
                    $generated[] = $title;
                }
            }
        }

        return $generated;
    }

    private function checkSavingsTargetStatus(int $userId): array
    {
        $generated = [];
        $stmt = $this->db->prepare("
            SELECT name, target_amount, current_amount, target_date,
                   DATEDIFF(target_date, CURDATE()) AS days_left
            FROM savings_goals
            WHERE user_id = :uid AND status = 'active'
              AND target_date IS NOT NULL
              AND target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ");
        $stmt->execute(['uid' => $userId]);
        $goals = $stmt->fetchAll();

        foreach ($goals as $g) {
            $rem = (float)$g['target_amount'] - (float)$g['current_amount'];
            if ($rem > 0) {
                $title = "Target Tabungan: {$g['name']}";
                $days = (int)$g['days_left'];
                $msg = "Target '{$g['name']}' mendekati batas waktu ({$days} hari lagi) dengan sisa target Rp " . number_format($rem, 0, ',', '.') . ". Tambah setoran untuk mencapainya.";
                $since = date('Y-m-d H:i:s', strtotime('-3 days'));
                if (!$this->notifModel->existsRecent($userId, $title, 'info', $since)) {
                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => $msg,
                        'type'       => 'info',
                        'action_url' => 'savings',
                    ]);
                    $generated[] = $title;
                }
            }
        }

        return $generated;
    }

    private function checkPatternChanges(int $userId): array
    {
        $generated = [];
        $patterns = $this->intelService->detectSpendingPatterns($userId);

        foreach ($patterns['patterns'] as $pat) {
            if ($pat['type'] === 'weekend_spending') {
                $title = "Pola Baru: " . $pat['title'];
                $since = date('Y-m-d H:i:s', strtotime('-7 days'));
                if (!$this->notifModel->existsRecent($userId, $title, 'info', $since)) {
                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => $pat['description'],
                        'type'       => 'info',
                        'action_url' => 'intelligence',
                    ]);
                    $generated[] = $title;
                }
            }
        }

        return $generated;
    }

    private function checkMonthlySummaryNotif(int $userId): array
    {
        $generated = [];
        // Pemicu bulanan di akhir/awal bulan
        $dayOfMonth = (int)date('j');
        if ($dayOfMonth === 1 || $dayOfMonth >= 28) {
            $title = "Ringkasan Bulanan " . date('F Y');
            $since = date('Y-m-01 00:00:00');
            if (!$this->notifModel->existsRecent($userId, $title, 'info', $since)) {
                $health = $this->intelService->calculateFinancialHealthScore($userId);
                if ($health['has_sufficient_data']) {
                    $msg = "Skor kesehatan keuangan Anda bulan ini: {$health['score']}/100 ({$health['category']}). Buka menu Kecerdasan Finansial untuk melihat evaluasi dan simulasi penghematan.";
                    $this->notifModel->create([
                        'user_id'    => $userId,
                        'title'      => $title,
                        'message'    => $msg,
                        'type'       => 'info',
                        'action_url' => 'intelligence',
                    ]);
                    $generated[] = $title;
                }
            }
        }

        return $generated;
    }
}
