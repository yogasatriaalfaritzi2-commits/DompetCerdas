<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\UserPreference;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\Bill;
use App\Models\SavingsGoal;
use App\Models\Debt;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Helpers\Session;

class PrivacyController extends BaseController
{
    private User $userModel;
    private UserPreference $prefModel;
    private AuthService $authService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->prefModel = new UserPreference();
        $this->authService = new AuthService();
    }

    /**
     * Halaman Utama Pusat Privasi & Pengaturan Personalisasi
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $user = $this->userModel->find($userId);
        $preferences = $this->prefModel->getForUser($userId);

        $this->view('privacy.index', [
            'title'       => 'Pusat Privasi & Personalisasi - DompetCerdas',
            'active_nav'  => 'privacy',
            'user'        => $user,
            'preferences' => $preferences,
        ]);
    }

    /**
     * Simpan pengaturan preferensi privasi, AI, dan notifikasi
     */
    public function updatePreferences(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('privacy');
        }

        $userId = (int)Session::get('user_id');
        $success = $this->prefModel->updatePreferences($userId, $_POST);

        if ($success) {
            AuditService::log('UPDATE_PREFERENCES', 'user_preferences', $userId, ['updated' => true], $userId);
            Session::setFlash('success', 'Pengaturan privasi dan personalisasi berhasil diperbarui.');
        } else {
            Session::setFlash('danger', 'Gagal memperbarui pengaturan preferensi.');
        }

        $this->redirect('privacy');
    }

    /**
     * Ekspor Seluruh Data Pribadi Pengguna (GDPR / Privasi Data Transparansi) dalam format JSON
     */
    public function exportData(): void
    {
        $userId = (int)Session::get('user_id');
        $user = $this->userModel->find($userId);

        if (!$user) {
            $this->redirect('login');
        }

        // Hapus password hash dari berkas ekspor
        unset($user['password']);

        $accounts = (new Account())->getAllForUser($userId);
        $transactions = (new Transaction())->getFiltered($userId, [], 1, 10000)['data'] ?? [];
        $bills = (new Bill())->getAllForUser($userId);
        $savings = (new SavingsGoal())->getAllForUser($userId);
        $debts = (new Debt())->getAllForUser($userId);
        $preferences = $this->prefModel->getForUser($userId);

        $exportPayload = [
            'app'             => 'DompetCerdas',
            'exported_at'     => date('Y-m-d H:i:s'),
            'user_profile'    => $user,
            'preferences'     => $preferences,
            'accounts'        => $accounts,
            'transactions'    => $transactions,
            'bills'           => $bills,
            'savings_goals'   => $savings,
            'debts'           => $debts,
        ];

        AuditService::log('EXPORT_DATA', 'users', $userId, null, $userId);

        $filename = 'dompetcerdas_data_export_' . date('Ymd_His') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo json_encode($exportPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Penghapusan Akun Permanen dengan konfirmasi kata sandi dan proteksi keamanan
     */
    public function deleteAccount(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('privacy');
        }

        $userId = (int)Session::get('user_id');
        $password = (string)($_POST['confirm_password'] ?? '');
        $confirmationText = trim((string)($_POST['confirmation_text'] ?? ''));

        if ($confirmationText !== 'HAPUS AKUN SAYA') {
            Session::setFlash('danger', 'Teks konfirmasi tidak sesuai. Harap ketik "HAPUS AKUN SAYA".');
            $this->redirect('privacy');
        }

        $user = $this->userModel->find($userId);
        if (!$user || !password_verify($password, $user['password'])) {
            Session::setFlash('danger', 'Kata sandi salah. Penghapusan akun dibatalkan.');
            $this->redirect('privacy');
        }

        // Jalankan penghapusan akun berantai (foreign key CASCADE menghapus seluruh transaksi, rekening, dll)
        AuditService::log('DELETE_ACCOUNT', 'users', $userId, ['email' => $user['email']], $userId);
        $this->userModel->delete($userId);

        $this->authService->logout();
        Session::setFlash('success', 'Akun Anda dan seluruh data terkait telah berhasil dihapus secara permanen.');
        $this->redirect('login');
    }
}
