<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Category;
use App\Models\Account;
use App\Helpers\Session;

class AuthService
{
    private User $userModel;
    private Category $categoryModel;
    private Account $accountModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->categoryModel = new Category();
        $this->accountModel = new Account();
    }

    /**
     * Mendaftarkan pengguna baru beserta seed kategori dan akun kas bawaan.
     */
    public function register(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        $passwordConfirmation = $data['password_confirmation'] ?? '';
        $phone = trim($data['phone'] ?? '');

        // Validasi input server-side
        if ($name === '' || strlen($name) < 2) {
            return ['success' => false, 'message' => 'Nama lengkap wajib diisi minimal 2 karakter.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Alamat email tidak valid.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Kata sandi minimal 8 karakter.'];
        }

        if ($password !== $passwordConfirmation) {
            return ['success' => false, 'message' => 'Konfirmasi kata sandi tidak cocok.'];
        }

        // Cek email ganda
        $existing = $this->userModel->findByEmail($email);
        if ($existing) {
            return ['success' => false, 'message' => 'Email sudah terdaftar. Silakan gunakan email lain atau masuk.'];
        }

        // Simpan pengguna
        $userId = $this->userModel->create([
            'name'     => $name,
            'email'    => $email,
            'password' => $password,
            'phone'    => $phone !== '' ? $phone : null,
        ]);

        // Berikan seed kategori & akun dompet default
        $this->categoryModel->seedDefaultCategories($userId);
        $this->accountModel->seedDefaultAccount($userId);

        AuditService::log('REGISTER', 'users', $userId, ['email' => $email], $userId);

        // Langsung masuk setelah daftar: pengguna tidak perlu mengetik sandi dua kali.
        $user = $this->userModel->find($userId);
        $this->establishSession($user);

        return [
            'success' => true,
            'user'    => $user,
            'message' => 'Pendaftaran akun berhasil! Selamat datang, ' . $name . '.',
        ];
    }

    /**
     * Membangun sesi pengguna yang sudah terautentikasi (dipakai login & registrasi).
     */
    private function establishSession(array $user): void
    {
        // Regenerasi session ID untuk mencegah session fixation jika header belum terkirim
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        Session::set('user_id', (int)$user['id']);
        Session::set('user_name', $user['name']);
        Session::set('user_email', $user['email']);

        // Catat sesi perangkat aktif + last_login + notifikasi login baru (Prompt 9).
        (new SessionService())->recordLogin($user);

        AuditService::log('LOGIN_SUCCESS', 'users', (int)$user['id'], ['email' => $user['email']], (int)$user['id']);
    }

    /**
     * Memproses login dengan verifikasi hash kata sandi & throttling brute-force.
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
            return ['success' => false, 'message' => 'Email dan kata sandi wajib diisi.'];
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            return ['success' => false, 'message' => 'Kombinasi email dan kata sandi salah.'];
        }

        // Cek apakah akun sedang dikunci (rate limit throttling)
        if (!empty($user['locked_until'])) {
            $lockTime = strtotime($user['locked_until']);
            if (time() < $lockTime) {
                $remainingMinutes = ceil(($lockTime - time()) / 60);
                AuditService::log('LOGIN_BLOCKED', 'users', (int)$user['id'], ['email' => $email]);
                return [
                    'success' => false,
                    'message' => "Terlalu banyak percobaan gagal. Akun dikunci sementara. Silakan coba {$remainingMinutes} menit lagi."
                ];
            } else {
                // Kunci waktu sudah lewat, reset percobaan
                $this->userModel->resetFailedAttempts((int)$user['id']);
            }
        }

        // Verifikasi kata sandi
        if (!password_verify($password, $user['password'])) {
            $this->userModel->incrementFailedAttempts((int)$user['id'], (int)$user['failed_login_attempts']);
            AuditService::log('LOGIN_FAILED', 'users', (int)$user['id'], ['email' => $email]);

            $attemptsLeft = 5 - ((int)$user['failed_login_attempts'] + 1);
            if ($attemptsLeft > 0) {
                return ['success' => false, 'message' => "Kata sandi salah. Sisa kesempatan: {$attemptsLeft} kali sebelum akun dikunci."];
            }
            return ['success' => false, 'message' => 'Akun Anda dikunci selama 15 menit karena 5 kali percobaan gagal berturut-turut.'];
        }

        // Login berhasil: reset gagal & inisialisasi sesi
        $this->userModel->resetFailedAttempts((int)$user['id']);
        $this->establishSession($user);

        return ['success' => true, 'user' => $user];
    }

    /**
     * Memperbarui informasi profil pengguna.
     */
    public function updateProfile(int $userId, array $data): array
    {
        $name = trim($data['name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        if ($name === '' || strlen($name) < 2) {
            return ['success' => false, 'message' => 'Nama lengkap wajib diisi minimal 2 karakter.'];
        }

        $this->userModel->updateProfile($userId, [
            'name'  => $name,
            'phone' => $phone !== '' ? $phone : null,
        ]);

        Session::set('user_name', $name);

        AuditService::log('UPDATE_PROFILE', 'users', $userId, ['name' => $name], $userId);

        return ['success' => true, 'message' => 'Profil Anda berhasil diperbarui.'];
    }

    /**
     * Mengubah kata sandi pengguna dengan validasi kata sandi saat ini.
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmation): array
    {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Kata sandi baru minimal 8 karakter.'];
        }

        if ($newPassword !== $confirmation) {
            return ['success' => false, 'message' => 'Konfirmasi kata sandi baru tidak cocok.'];
        }

        $user = $this->userModel->find($userId);
        if (!$user) {
            return ['success' => false, 'message' => 'Pengguna tidak ditemukan.'];
        }

        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Kata sandi saat ini tidak sesuai.'];
        }

        $this->userModel->updatePassword($userId, $newPassword);

        AuditService::log('PASSWORD_CHANGED', 'users', $userId, null, $userId);

        return ['success' => true, 'message' => 'Kata sandi berhasil diubah!'];
    }

    /**
     * Mengakhiri sesi pengguna (logout).
     */
    public function logout(): void
    {
        $userId = (int)Session::get('user_id');
        if ($userId) {
            AuditService::log('LOGOUT', 'users', $userId, null, $userId);
        }

        // Cabut catatan sesi perangkat ini sebelum sesi dihancurkan (Prompt 9).
        (new SessionService())->revokeCurrent();

        Session::start();
        $_SESSION = [];
        if (ini_get("session.use_cookies") && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
