<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Transaction;
use App\Models\Account;
use App\Models\Category;
use App\Services\TransactionService;
use App\Helpers\Session;

class TransactionController extends BaseController
{
    private Transaction $txModel;
    private Account $accountModel;
    private Category $categoryModel;
    private TransactionService $txService;

    public function __construct()
    {
        $this->txModel = new Transaction();
        $this->accountModel = new Account();
        $this->categoryModel = new Category();
        $this->txService = new TransactionService();
    }

    /**
     * Tampilan riwayat daftar transaksi dengan pencarian, filter, dan pagination.
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        $page = max(1, (int)($_GET['page'] ?? 1));
        $filters = [
            'type'        => $_GET['type'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'account_id'  => $_GET['account_id'] ?? '',
            'start_date'  => $_GET['start_date'] ?? '',
            'end_date'    => $_GET['end_date'] ?? '',
            'search'      => $_GET['search'] ?? '',
        ];

        $result = $this->txModel->getFiltered($userId, $filters, $page, 10);
        $accounts = $this->accountModel->getForUser($userId);
        $categories = $this->categoryModel->getForUser($userId);

        $this->view('transactions.index', [
            'title'        => 'Daftar Transaksi - DompetCerdas',
            'active_nav'   => 'transactions',
            'transactions' => $result['data'],
            'total'        => $result['total'],
            'page'         => $result['page'],
            'total_pages'  => $result['total_pages'],
            'filters'      => $filters,
            'accounts'     => $accounts,
            'categories'   => $categories,
        ]);
    }

    /**
     * Tampilan form tambah transaksi baru.
     */
    public function create(): void
    {
        $userId = (int)Session::get('user_id');
        $accounts = $this->accountModel->getForUser($userId);
        $categories = $this->categoryModel->getForUser($userId);

        $this->view('transactions.create', [
            'title'      => 'Tambah Transaksi Baru - DompetCerdas',
            'active_nav' => 'transactions',
            'accounts'   => $accounts,
            'categories' => $categories,
        ]);
    }

    /**
     * Proses simpan transaksi baru (pemasukan/pengeluaran).
     */
    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid. Silakan coba lagi.');
            $this->redirect('transactions/create');
        }

        $userId = (int)Session::get('user_id');
        $result = $this->txService->createTransaction($userId, $_POST);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
            $this->redirect('transactions/create');
        }

        Session::setFlash('success', $result['message']);
        $this->redirect('transactions');
    }

    /**
     * Tampilan edit transaksi.
     */
    public function edit(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $tx = $this->txModel->findByIdAndUser((int)$id, $userId);

        if (!$tx) {
            Session::setFlash('danger', 'Transaksi tidak ditemukan atau bukan milik Anda.');
            $this->redirect('transactions');
        }

        if ($tx['type'] === 'transfer') {
            Session::setFlash('warning', 'Transaksi transfer antarakun tidak dapat diedit. Silakan hapus jika ingin membatalkan transaksi.');
            $this->redirect('transactions');
        }

        $accounts = $this->accountModel->getForUser($userId);
        $categories = $this->categoryModel->getForUser($userId);

        $this->view('transactions.edit', [
            'title'       => 'Ubah Transaksi - DompetCerdas',
            'active_nav'  => 'transactions',
            'transaction' => $tx,
            'accounts'    => $accounts,
            'categories'  => $categories,
        ]);
    }

    /**
     * Proses update transaksi.
     */
    public function update(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect("transactions/edit/{$id}");
        }

        $userId = (int)Session::get('user_id');
        $result = $this->txService->updateTransaction((int)$id, $userId, $_POST);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
            $this->redirect("transactions/edit/{$id}");
        }

        Session::setFlash('success', $result['message']);
        $this->redirect('transactions');
    }

    /**
     * Proses hapus transaksi.
     */
    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('transactions');
        }

        $userId = (int)Session::get('user_id');
        $result = $this->txService->deleteTransaction((int)$id, $userId);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
        } else {
            Session::setFlash('success', $result['message']);
        }

        $this->redirect('transactions');
    }
}
