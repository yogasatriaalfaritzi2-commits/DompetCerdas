<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Debt;
use App\Services\AuditService;
use App\Helpers\Session;
use App\Helpers\Format;

class DebtController extends BaseController
{
    private Debt $debtModel;

    public function __construct()
    {
        $this->debtModel = new Debt();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $filter = $_GET['type'] ?? '';
        $filter = in_array($filter, ['debt', 'receivable'], true) ? $filter : '';

        $debts = $this->debtModel->getAllForUser($userId);
        $hasDebts = count($debts) > 0;

        $summary = ['debt' => 0.0, 'receivable' => 0.0, 'active' => 0, 'overdue' => 0];
        foreach ($debts as $debt) {
            if ($debt['status'] === 'paid') {
                continue;
            }
            $summary[$debt['type']] += $debt['remaining'];
            $summary['active']++;
            if ($debt['status'] === 'overdue') {
                $summary['overdue']++;
            }
        }

        if ($filter !== '') {
            $debts = array_values(array_filter($debts, fn($d) => $d['type'] === $filter));
        }

        $this->view('debts.index', [
            'title'           => 'Utang & Piutang - DompetCerdas',
            'active_nav'      => 'debts',
            'debts'           => $debts,
            'summary'         => $summary,
            'filter'          => $filter,
            'has_debts'       => $hasDebts,
            'payments_by_debt' => $this->debtModel->getPaymentsForUser($userId),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();

        $userId = (int)Session::get('user_id');
        $data = $this->validatedInput();

        if (is_string($data)) {
            Session::setFlash('danger', $data);
            $this->redirect('debts');
        }

        $id = $this->debtModel->create($data + ['user_id' => $userId]);

        AuditService::log('CREATE_DEBT', 'debts', $id, [
            'type'   => $data['type'],
            'amount' => $data['amount'],
        ], $userId);

        Session::setFlash('success', 'Catatan utang/piutang berhasil disimpan.');
        $this->redirect('debts');
    }

    public function update(int|string $id): void
    {
        $this->requireCsrf();

        $userId = (int)Session::get('user_id');
        $debtId = (int)$id;
        $existing = $this->debtModel->findByIdAndUser($debtId, $userId);

        if (!$existing) {
            Session::setFlash('danger', 'Catatan utang/piutang tidak ditemukan.');
            $this->redirect('debts');
        }

        $data = $this->validatedInput();

        if (is_string($data)) {
            Session::setFlash('danger', $data);
            $this->redirect('debts');
        }

        $this->debtModel->updateDebt($debtId, $userId, $data);

        AuditService::log('UPDATE_DEBT', 'debts', $debtId, [
            'type'   => $data['type'],
            'amount' => $data['amount'],
        ], $userId);

        Session::setFlash('success', 'Catatan utang/piutang berhasil diperbarui.');
        $this->redirect('debts');
    }

    public function pay(int|string $id): void
    {
        $this->requireCsrf();

        $userId = (int)Session::get('user_id');
        $debtId = (int)$id;
        $debt = $this->debtModel->findByIdAndUser($debtId, $userId);

        if (!$debt) {
            Session::setFlash('danger', 'Catatan utang/piutang tidak ditemukan.');
            $this->redirect('debts');
        }

        if ($debt['status'] === 'paid') {
            Session::setFlash('danger', 'Catatan ini sudah lunas.');
            $this->redirect('debts');
        }

        $amount = (float)($_POST['amount'] ?? 0);
        $date = trim((string)($_POST['payment_date'] ?? date('Y-m-d')));
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($amount <= 0) {
            Session::setFlash('danger', 'Nominal pembayaran harus lebih dari Rp 0.');
            $this->redirect('debts');
        }

        if ($amount > $debt['remaining']) {
            Session::setFlash('danger', 'Nominal pembayaran melebihi sisa ' . Format::rupiah($debt['remaining']) . '.');
            $this->redirect('debts');
        }

        if (!$this->isValidDate($date)) {
            Session::setFlash('danger', 'Tanggal pembayaran tidak valid.');
            $this->redirect('debts');
        }

        if (mb_strlen($notes) > 255) {
            Session::setFlash('danger', 'Catatan pembayaran maksimal 255 karakter.');
            $this->redirect('debts');
        }

        $this->debtModel->addPayment($debtId, $userId, $amount, $date, $notes);

        AuditService::log('PAY_DEBT', 'debts', $debtId, ['amount' => $amount], $userId);

        Session::setFlash('success', 'Pembayaran sebesar ' . Format::rupiah($amount) . ' berhasil dicatat.');
        $this->redirect('debts');
    }

    public function destroy(int|string $id): void
    {
        $this->requireCsrf();

        $userId = (int)Session::get('user_id');
        $debtId = (int)$id;

        if (!$this->debtModel->findByIdAndUser($debtId, $userId)) {
            Session::setFlash('danger', 'Catatan utang/piutang tidak ditemukan.');
            $this->redirect('debts');
        }

        $this->debtModel->deleteDebt($debtId, $userId);

        AuditService::log('DELETE_DEBT', 'debts', $debtId, null, $userId);

        Session::setFlash('success', 'Catatan utang/piutang beserta riwayat pembayarannya berhasil dihapus.');
        $this->redirect('debts');
    }

    /**
     * @return array{type:string,counterparty:string,description:string,amount:float,due_date:string}|string
     */
    private function validatedInput(): array|string
    {
        $type = $_POST['type'] ?? '';
        $type = in_array($type, ['debt', 'receivable'], true) ? $type : '';

        $counterparty = trim((string)($_POST['counterparty'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $amount = (float)($_POST['amount'] ?? 0);
        $dueDate = trim((string)($_POST['due_date'] ?? ''));

        if ($type === '') {
            return 'Jenis catatan wajib dipilih (utang atau piutang).';
        }

        if ($counterparty === '' || mb_strlen($counterparty) > 100) {
            return 'Nama pihak wajib diisi dan maksimal 100 karakter.';
        }

        if ($amount <= 0) {
            return 'Nominal harus lebih dari Rp 0.';
        }

        if (mb_strlen($description) > 255) {
            return 'Keterangan maksimal 255 karakter.';
        }

        if ($dueDate !== '' && !$this->isValidDate($dueDate)) {
            return 'Tanggal jatuh tempo tidak valid.';
        }

        return [
            'type'         => $type,
            'counterparty' => $counterparty,
            'description'  => $description,
            'amount'       => $amount,
            'due_date'     => $dueDate,
        ];
    }

    private function requireCsrf(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('debts');
        }
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
