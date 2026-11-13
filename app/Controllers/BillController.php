<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Account;
use App\Services\PlanningService;
use App\Services\AuditService;
use App\Helpers\Session;

class BillController extends BaseController
{
    private Bill $billModel;
    private Category $categoryModel;
    private Account $accountModel;
    private PlanningService $planningService;

    public function __construct()
    {
        $this->billModel = new Bill();
        $this->categoryModel = new Category();
        $this->accountModel = new Account();
        $this->planningService = new PlanningService();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        // Pemicu pengecekan status jatuh tempo & pembentukan notifikasi
        $this->planningService->checkUpcomingBills($userId);

        $bills = $this->billModel->getAllForUser($userId);
        $categories = $this->categoryModel->getForUser($userId, 'expense');
        $accounts = $this->accountModel->getForUser($userId);

        $unpaidTotal = 0.0;
        $unpaidCount = 0;
        foreach ($bills as $b) {
            if ($b['status'] !== 'paid') {
                $unpaidTotal += (float)$b['amount'];
                $unpaidCount++;
            }
        }

        $this->view('bills.index', [
            'title'        => 'Pengingat Tagihan & Utilitas - DompetCerdas',
            'active_nav'   => 'bills',
            'bills'        => $bills,
            'categories'   => $categories,
            'accounts'     => $accounts,
            'unpaid_total' => $unpaidTotal,
            'unpaid_count' => $unpaidCount,
        ]);
    }

    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('bills');
        }

        $userId = (int)Session::get('user_id');
        $name = trim($_POST['name'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $dueDate = $_POST['due_date'] ?? '';
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $frequency = $_POST['frequency'] ?? 'monthly';
        $reminderDays = (int)($_POST['reminder_days'] ?? 3);

        if ($name === '' || $amount <= 0 || empty($dueDate)) {
            Session::setFlash('danger', 'Nama, nominal, dan tanggal jatuh tempo wajib diisi.');
            $this->redirect('bills');
        }

        $id = $this->billModel->create([
            'user_id'       => $userId,
            'category_id'   => $categoryId,
            'name'          => $name,
            'amount'        => $amount,
            'due_date'      => $dueDate,
            'frequency'     => $frequency,
            'reminder_days' => $reminderDays,
        ]);

        AuditService::log('CREATE_BILL', 'bills', $id, ['name' => $name, 'amount' => $amount], $userId);

        Session::setFlash('success', "Pengingat tagihan '{$name}' berhasil ditambahkan.");
        $this->redirect('bills');
    }

    public function pay(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('bills');
        }

        $userId = (int)Session::get('user_id');
        $accountId = !empty($_POST['account_id']) ? (int)$_POST['account_id'] : null;

        $result = $this->planningService->payBill($userId, (int)$id, $accountId);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
        } else {
            Session::setFlash('success', $result['message']);
        }

        $this->redirect('bills');
    }

    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('bills');
        }

        $userId = (int)Session::get('user_id');
        $this->billModel->deleteBill((int)$id, $userId);

        AuditService::log('DELETE_BILL', 'bills', (int)$id, null, $userId);

        Session::setFlash('success', 'Tagihan berhasil dihapus.');
        $this->redirect('bills');
    }
}
