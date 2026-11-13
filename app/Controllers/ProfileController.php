<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\Category;
use App\Models\Account;
use App\Services\AuthService;
use App\Services\AvatarService;
use App\Services\AuditService;
use App\Helpers\Session;

class ProfileController extends BaseController
{
    private User $userModel;
    private Category $categoryModel;
    private Account $accountModel;
    private AuthService $authService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->categoryModel = new Category();
        $this->accountModel = new Account();
        $this->authService = new AuthService();
    }

    /**
     * Menampilkan data profil dan aset milik pengguna login.
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $user = $this->userModel->find($userId);

        if (!$user) {
            $this->authService->logout();
            $this->redirect('login');
        }

        // Ambil data milik pengguna
        $categories = $this->categoryModel->getForUser($userId);
        $accounts = $this->accountModel->getForUser($userId);

        $this->view('profile.index', [
            'title'      => 'Profil Pengguna - DompetCerdas',
            'user'       => $user,
            'categories' => $categories,
            'accounts'   => $accounts,
            'active_nav' => 'profile',
        ]);
    }

    /**
     * Memperbarui informasi profil pengguna login.
     */
    public function update(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');
        $result = $this->authService->updateProfile($userId, $_POST);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
        } else {
            Session::setFlash('success', $result['message']);
        }

        $this->redirect('profile');
    }

    /**
     * Mengunggah atau menghapus foto profil pengguna login.
     */
    public function updateAvatar(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');

        if (($_POST['remove'] ?? '') === '1') {
            $result = AvatarService::delete($userId);
            if ($result['success']) {
                $this->userModel->updateAvatar($userId, null);
                AuditService::log('DELETE_AVATAR', 'users', $userId, null, $userId);
            }
        } else {
            $result = AvatarService::store($userId, $_FILES['avatar'] ?? null);
            if ($result['success']) {
                $this->userModel->updateAvatar($userId, (string)$result['path']);
                AuditService::log('UPDATE_AVATAR', 'users', $userId, ['file' => basename((string)$result['path'])], $userId);
            }
        }

        Session::setFlash($result['success'] ? 'success' : 'danger', $result['message']);
        $this->redirect('profile');
    }

    /**
     * Mengubah kata sandi pengguna login.
     */
    public function changePassword(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirmation'] ?? '';

        $result = $this->authService->changePassword($userId, $current, $new, $confirm);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
        } else {
            Session::setFlash('success', $result['message']);
        }

        $this->redirect('profile');
    }

    /**
     * Endpoint demonstrasi uji otorisasi isolasi data:
     * Pengguna mencoba mengakses detail kategori berdasarkan ID.
     */
    public function viewCategory(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $categoryId = (int)$id;

        $category = $this->categoryModel->find($categoryId);

        if (!$category) {
            $this->json(['status' => 'error', 'message' => 'Kategori tidak ditemukan'], 404);
        }

        // Otorisasi ketat: User hanya boleh melihat jika user_id sesuai atau merupakan kategori global/default
        if ($category['user_id'] !== null && (int)$category['user_id'] !== $userId) {
            $this->json([
                'status'  => 'forbidden',
                'code'    => 403,
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang melihat data pengguna lain.'
            ], 403);
        }

        $this->json([
            'status' => 'success',
            'data'   => $category,
        ]);
    }
}
