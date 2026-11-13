<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\SavingsGoal;
use App\Models\SavingsContribution;
use App\Models\Account;
use App\Services\PlanningService;
use App\Services\AuditService;
use App\Helpers\Session;

class SavingsController extends BaseController
{
    private SavingsGoal $goalModel;
    private SavingsContribution $contribModel;
    private Account $accountModel;
    private PlanningService $planningService;

    public function __construct()
    {
        $this->goalModel = new SavingsGoal();
        $this->contribModel = new SavingsContribution();
        $this->accountModel = new Account();
        $this->planningService = new PlanningService();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $goals = $this->goalModel->getAllForUser($userId);
        $accounts = $this->accountModel->getForUser($userId);

        $totalTarget = 0.0;
        $totalCollected = 0.0;
        foreach ($goals as $g) {
            $totalTarget += (float)$g['target_amount'];
            $totalCollected += (float)$g['current_amount'];
        }

        $this->view('savings.index', [
            'title'           => 'Target Tabungan & Rencana Masa Depan - DompetCerdas',
            'active_nav'      => 'savings',
            'goals'           => $goals,
            'accounts'        => $accounts,
            'total_target'    => $totalTarget,
            'total_collected' => $totalCollected,
            'total_remaining' => max(0, $totalTarget - $totalCollected),
        ]);
    }

    public function store(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('savings');
        }

        $userId = (int)Session::get('user_id');
        $name = trim($_POST['name'] ?? '');
        $targetAmount = (float)($_POST['target_amount'] ?? 0);
        $targetDate = !empty($_POST['target_date']) ? $_POST['target_date'] : null;
        $color = $_POST['color'] ?? '#198754';
        $icon = $_POST['icon'] ?? 'bi-piggy-bank';

        if ($name === '' || $targetAmount <= 0) {
            Session::setFlash('danger', 'Nama impian dan target nominal harus diisi secara benar.');
            $this->redirect('savings');
        }

        $id = $this->goalModel->create([
            'user_id'       => $userId,
            'name'          => $name,
            'target_amount' => $targetAmount,
            'target_date'   => $targetDate,
            'color'         => $color,
            'icon'          => $icon,
        ]);

        AuditService::log('CREATE_SAVINGS_GOAL', 'savings_goals', $id, ['name' => $name, 'target' => $targetAmount], $userId);

        Session::setFlash('success', "Target tabungan '{$name}' berhasil dibuat! Semangat menabung.");
        $this->redirect('savings');
    }

    public function contribute(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('savings');
        }

        $userId = (int)Session::get('user_id');
        $result = $this->planningService->contributeSavings($userId, $_POST);

        if (!$result['success']) {
            Session::setFlash('danger', $result['message']);
        } else {
            Session::setFlash('success', $result['message']);
        }

        $this->redirect('savings');
    }

    public function detail(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $goalId = (int)$id;

        $goal = $this->goalModel->findByIdAndUser($goalId, $userId);
        if (!$goal) {
            Session::setFlash('danger', 'Target tabungan tidak ditemukan.');
            $this->redirect('savings');
        }

        $contributions = $this->contribModel->getForGoal($goalId, $userId);
        $accounts = $this->accountModel->getForUser($userId);

        $this->view('savings.detail', [
            'title'         => "Detail Tabungan: {$goal['name']} - DompetCerdas",
            'active_nav'    => 'savings',
            'goal'          => $goal,
            'contributions' => $contributions,
            'accounts'      => $accounts,
        ]);
    }

    public function destroy(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('savings');
        }

        $userId = (int)Session::get('user_id');
        $this->goalModel->deleteGoal((int)$id, $userId);

        AuditService::log('DELETE_SAVINGS_GOAL', 'savings_goals', (int)$id, null, $userId);

        Session::setFlash('success', 'Target tabungan berhasil dihapus.');
        $this->redirect('savings');
    }
}
