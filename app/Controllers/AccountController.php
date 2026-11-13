<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Account;
use App\Services\AuditService;
use App\Helpers\Session;

class AccountController extends BaseController
{
    private Account $accountModel;

    public function __construct()
    {
        $this->accountModel = new Account();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $accounts = $this->accountModel->getAllForUser($userId);
        $totalBalance = $this->accountModel->getTotalBalance($userId);

        $this->view('accounts.index', [
            'title'         => 'Kelola Akun & Dompet Keuangan - DompetCerdas',
            'active_nav'    => 'accounts',
            'accounts'      => $accounts,
            'total_balance' => $totalBalance,
        ]);
    }

    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('accounts');
        }

        $userId = (int)Session::get('user_id');
        $name = trim($_POST['name'] ?? '');
        $type = (string)($_POST['type'] ?? 'bank');
        $providerChoice = trim((string)($_POST['provider'] ?? ''));
        $providerCustom = trim((string)($_POST['provider_custom'] ?? ''));
        $provider = $providerChoice === 'Lainnya' ? $providerCustom : $providerChoice;
        if ($type === 'cash') {
            $provider = '';
        }
        $accountNumber = trim($_POST['account_number'] ?? '');
        $balance = (float)($_POST['balance'] ?? 0);
        $color = $_POST['color'] ?? '#0d6efd';
        $icon = $_POST['icon'] ?? 'bi-wallet2';

        if (!in_array($type, ['cash', 'bank', 'ewallet', 'investment', 'credit'], true)) {
            Session::setFlash('danger', 'Jenis akun tidak valid.');
            $this->redirect('accounts');
        }

        if (mb_strlen($provider) > 50) {
            Session::setFlash('danger', 'Nama bank/dompet maksimal 50 karakter.');
            $this->redirect('accounts');
        }

        if ($name === '') {
            Session::setFlash('danger', 'Nama akun/dompet wajib diisi.');
            $this->redirect('accounts');
        }

        $id = $this->accountModel->create([
            'user_id'        => $userId,
            'name'           => $name,
            'provider'       => $provider !== '' ? $provider : null,
            'type'           => $type,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
            'balance'        => $balance,
            'color'          => $color,
            'icon'           => $icon,
        ]);

        AuditService::log('CREATE_ACCOUNT', 'accounts', $id, ['name' => $name, 'balance' => $balance], $userId);

        Session::setFlash('success', "Akun '{$name}' berhasil ditambahkan.");
        $this->redirect('accounts');
    }

    public function update(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('accounts');
        }

        $userId = (int)Session::get('user_id');
        $accountId = (int)$id;

        if (!$this->accountModel->isOwnedByUser($accountId, $userId)) {
            Session::setFlash('danger', 'Akun tidak ditemukan atau bukan milik Anda.');
            $this->redirect('accounts');
        }

        $name = trim($_POST['name'] ?? '');
        $type = (string)($_POST['type'] ?? 'bank');
        $providerChoice = trim((string)($_POST['provider'] ?? ''));
        $providerCustom = trim((string)($_POST['provider_custom'] ?? ''));
        $provider = $providerChoice === 'Lainnya' ? $providerCustom : $providerChoice;
        if ($type === 'cash') {
            $provider = '';
        }
        $accountNumber = trim($_POST['account_number'] ?? '');
        $color = $_POST['color'] ?? '#0d6efd';
        $icon = $_POST['icon'] ?? 'bi-wallet2';

        if (!in_array($type, ['cash', 'bank', 'ewallet', 'investment', 'credit'], true)) {
            Session::setFlash('danger', 'Jenis akun tidak valid.');
            $this->redirect('accounts');
        }

        if (mb_strlen($provider) > 50) {
            Session::setFlash('danger', 'Nama bank/dompet maksimal 50 karakter.');
            $this->redirect('accounts');
        }

        if ($name === '') {
            Session::setFlash('danger', 'Nama akun tidak boleh kosong.');
            $this->redirect('accounts');
        }

        $this->accountModel->updateAccount($accountId, $userId, [
            'name'           => $name,
            'provider'       => $provider !== '' ? $provider : null,
            'type'           => $type,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
            'color'          => $color,
            'icon'           => $icon,
        ]);

        AuditService::log('UPDATE_ACCOUNT', 'accounts', $accountId, ['name' => $name], $userId);

        Session::setFlash('success', "Akun '{$name}' berhasil diperbarui.");
        $this->redirect('accounts');
    }

    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('accounts');
        }

        $userId = (int)Session::get('user_id');
        $accountId = (int)$id;

        if (!$this->accountModel->isOwnedByUser($accountId, $userId)) {
            Session::setFlash('danger', 'Akun tidak ditemukan.');
            $this->redirect('accounts');
        }

        $this->accountModel->deleteAccount($accountId, $userId);

        AuditService::log('DELETE_ACCOUNT', 'accounts', $accountId, null, $userId);

        Session::setFlash('success', 'Akun berhasil dinonaktifkan/dihapus.');
        $this->redirect('accounts');
    }
}
