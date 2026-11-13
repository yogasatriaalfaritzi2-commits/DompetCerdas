<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\RecurringTransaction;
use App\Models\Category;
use App\Models\Account;
use App\Services\PlanningService;
use App\Services\AuditService;
use App\Helpers\Session;

class RecurringController extends BaseController
{
    private RecurringTransaction $recurringModel;
    private Category $categoryModel;
    private Account $accountModel;
    private PlanningService $planningService;

    public function __construct()
    {
        $this->recurringModel = new RecurringTransaction();
        $this->categoryModel = new Category();
        $this->accountModel = new Account();
        $this->planningService = new PlanningService();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $recurringList = $this->recurringModel->getAllForUser($userId);
        $categories = $this->categoryModel->getForUser($userId);
        $accounts = $this->accountModel->getForUser($userId);

        $this->view('recurring.index', [
            'title'          => 'Transaksi Berulang Otomatis - DompetCerdas',
            'active_nav'     => 'recurring',
            'recurring_list' => $recurringList,
            'categories'     => $categories,
            'accounts'       => $accounts,
        ]);
    }

    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('recurring');
        }

        $userId = (int)Session::get('user_id');
        $type = $_POST['type'] ?? 'expense';
        $amount = (float)($_POST['amount'] ?? 0);
        $accountId = !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null;
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $frequency = $_POST['frequency'] ?? 'monthly';
        $startDate = $_POST['start_date'] ?? date('Y-m-d');
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $description = trim($_POST['description'] ?? '');

        if ($amount <= 0 || empty($startDate)) {
            Session::setFlash('danger', 'Nominal dan tanggal mulai wajib diisi dengan benar.');
            $this->redirect('recurring');
        }

        $id = $this->recurringModel->create([
            'user_id'     => $userId,
            'account_id'  => $accountId,
            'category_id' => $categoryId,
            'type'        => $type,
            'amount'      => $amount,
            'frequency'   => $frequency,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'description' => $description !== '' ? $description : null,
        ]);

        AuditService::log('CREATE_RECURRING', 'recurring_transactions', $id, ['amount' => $amount], $userId);

        Session::setFlash('success', 'Jadwal transaksi berulang berhasil disimpan.');
        $this->redirect('recurring');
    }

    public function toggle(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('recurring');
        }

        $userId = (int)Session::get('user_id');
        $this->recurringModel->toggleActive((int)$id, $userId);

        Session::setFlash('success', 'Status keaktifan jadwal berhasil diubah.');
        $this->redirect('recurring');
    }

    public function triggerRun(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('recurring');
        }

        $userId = (int)Session::get('user_id');
        $res = $this->planningService->processRecurringTransactions($userId);

        Session::setFlash('success', "Proses otomatisasi selesai: {$res['processed']} transaksi dieksekusi hari ini.");
        $this->redirect('recurring');
    }

    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('recurring');
        }

        $userId = (int)Session::get('user_id');
        $this->recurringModel->deleteRecurring((int)$id, $userId);

        AuditService::log('DELETE_RECURRING', 'recurring_transactions', (int)$id, null, $userId);

        Session::setFlash('success', 'Jadwal transaksi berulang berhasil dihapus.');
        $this->redirect('recurring');
    }
}
