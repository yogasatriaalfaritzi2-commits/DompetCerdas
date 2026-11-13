<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Helpers\Session;

class AuthController extends BaseController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Tampilan form Login.
     */
    public function showLogin(): void
    {
        $this->view('auth.login', [
            'title' => 'Masuk ke DompetCerdas',
        ]);
    }

    /**
     * Proses submit Login.
     */
    public function processLogin(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Sesi keamanan (CSRF) kedaluwarsa atau tidak valid. Silakan coba lagi.');
            $this->redirect('login');
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $this->authService->login($email, $password);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
            $this->redirect('login');
        }

        Session::setFlash('success', 'Selamat datang kembali, ' . htmlspecialchars($result['user']['name']) . '!');
        $this->redirect('dashboard');
    }

    /**
     * Tampilan form Registrasi.
     */
    public function showRegister(): void
    {
        $this->view('auth.register', [
            'title' => 'Daftar Akun Baru - DompetCerdas',
        ]);
    }

    /**
     * Proses submit Registrasi.
     */
    public function processRegister(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Sesi keamanan (CSRF) kedaluwarsa atau tidak valid. Silakan coba lagi.');
            $this->redirect('register');
        }

        $result = $this->authService->register($_POST);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
            $this->redirect('register');
        }

        Session::setFlash('success', $result['message']);
        $this->redirect('dashboard');
    }

    /**
     * Proses Logout.
     */
    public function logout(): void
    {
        $this->authService->logout();
        Session::start();
        Session::setFlash('info', 'Anda telah berhasil keluar.');
        $this->redirect('login');
    }
}
