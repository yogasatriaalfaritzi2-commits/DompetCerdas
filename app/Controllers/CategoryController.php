<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Services\AuditService;
use App\Helpers\Session;

class CategoryController extends BaseController
{
    private Category $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
    }

    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');
        $data = $this->validateInput($_POST);

        if (isset($data['error'])) {
            Session::setFlash('danger', $data['error']);
            $this->redirect('profile');
        }

        if ($this->categoryModel->nameExists($userId, $data['name'], $data['type'])) {
            Session::setFlash('danger', "Kategori '{$data['name']}' sudah ada pada tipe yang sama.");
            $this->redirect('profile');
        }

        $id = $this->categoryModel->createForUser($userId, $data);

        AuditService::log('CREATE_CATEGORY', 'categories', $id, ['name' => $data['name'], 'type' => $data['type']], $userId);

        Session::setFlash('success', "Kategori '{$data['name']}' berhasil ditambahkan.");
        $this->redirect('profile');
    }

    public function update(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');
        $categoryId = (int)$id;

        $existing = $this->categoryModel->find($categoryId);
        if (!$existing || !$this->categoryModel->isOwnedByUser($categoryId, $userId)) {
            Session::setFlash('danger', 'Kategori tidak ditemukan atau bukan milik Anda.');
            $this->redirect('profile');
        }

        $data = $this->validateInput($_POST);

        if (isset($data['error'])) {
            Session::setFlash('danger', $data['error']);
            $this->redirect('profile');
        }

        if ($this->categoryModel->nameExists($userId, $data['name'], $data['type'], $categoryId)) {
            Session::setFlash('danger', "Kategori '{$data['name']}' sudah ada pada tipe yang sama.");
            $this->redirect('profile');
        }

        if ($data['type'] !== $existing['type'] && $this->categoryModel->countUsage($categoryId) > 0) {
            Session::setFlash('danger', "Tipe kategori '{$existing['name']}' tidak dapat diubah karena sudah dipakai pada transaksi atau tagihan.");
            $this->redirect('profile');
        }

        $this->categoryModel->updateForUser($categoryId, $userId, $data);

        AuditService::log('UPDATE_CATEGORY', 'categories', $categoryId, ['name' => $data['name']], $userId);

        Session::setFlash('success', "Kategori '{$data['name']}' berhasil diperbarui.");
        $this->redirect('profile');
    }

    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('profile');
        }

        $userId = (int)Session::get('user_id');
        $categoryId = (int)$id;

        $existing = $this->categoryModel->find($categoryId);
        if (!$existing || !$this->categoryModel->isOwnedByUser($categoryId, $userId)) {
            Session::setFlash('danger', 'Kategori tidak ditemukan atau bukan milik Anda.');
            $this->redirect('profile');
        }

        if ($this->categoryModel->countUsage($categoryId) > 0) {
            Session::setFlash('danger', "Kategori '{$existing['name']}' tidak dapat dihapus karena masih dipakai pada transaksi atau tagihan.");
            $this->redirect('profile');
        }

        $this->categoryModel->deleteForUser($categoryId, $userId);

        AuditService::log('DELETE_CATEGORY', 'categories', $categoryId, ['name' => $existing['name']], $userId);

        Session::setFlash('success', "Kategori '{$existing['name']}' berhasil dihapus.");
        $this->redirect('profile');
    }

    /**
     * @return array{name: string, type: string, icon: string, color: string}|array{error: string}
     */
    private function validateInput(array $input): array
    {
        $name = trim((string)($input['name'] ?? ''));
        $type = trim((string)($input['type'] ?? ''));
        $icon = trim((string)($input['icon'] ?? 'bi-tag'));
        $color = strtolower(trim((string)($input['color'] ?? '#0d6efd')));

        if ($name === '') {
            return ['error' => 'Nama kategori wajib diisi.'];
        }

        if (mb_strlen($name) > 50) {
            return ['error' => 'Nama kategori maksimal 50 karakter.'];
        }

        if (!in_array($type, ['income', 'expense'], true)) {
            return ['error' => 'Tipe kategori tidak valid.'];
        }

        if (!preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
            return ['error' => 'Ikon kategori tidak valid.'];
        }

        if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
            return ['error' => 'Warna kategori tidak valid.'];
        }

        return ['name' => $name, 'type' => $type, 'icon' => $icon, 'color' => $color];
    }
}
