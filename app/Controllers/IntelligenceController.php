<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\FinancialIntelligenceService;
use App\Models\FinancialSimulation;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Helpers\Session;
use App\Helpers\Format;

class IntelligenceController extends BaseController
{
    private FinancialIntelligenceService $intelService;
    private FinancialSimulation $simulationModel;
    private Category $categoryModel;
    private SavingsGoal $savingsModel;

    public function __construct()
    {
        $this->intelService = new FinancialIntelligenceService();
        $this->simulationModel = new FinancialSimulation();
        $this->categoryModel = new Category();
        $this->savingsModel = new SavingsGoal();
    }

    /**
     * Halaman Utama Kecerdasan Finansial:
     * Menampilkan Skor Kesehatan, Deteksi Pola, Rekomendasi Tabungan & Anggaran
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        $healthScore = $this->intelService->calculateFinancialHealthScore($userId);
        $spendingPatterns = $this->intelService->detectSpendingPatterns($userId);
        $savingRecs = $this->intelService->getSmartSavingRecommendations($userId);
        $budgetRecs = $this->intelService->generateBudgetRecommendations($userId);

        $this->view('intelligence.index', [
            'title'             => 'Kecerdasan Finansial - DompetCerdas',
            'active_nav'        => 'intelligence',
            'health_score'      => $healthScore,
            'spending_patterns' => $spendingPatterns,
            'saving_recs'       => $savingRecs,
            'budget_recs'       => $budgetRecs,
        ]);
    }

    /**
     * Halaman Simulasi Keuangan Interaktif
     */
    public function simulation(): void
    {
        $userId = (int)Session::get('user_id');

        $categories = $this->categoryModel->getForUser($userId, 'expense');
        $savingsGoals = $this->savingsModel->getAllForUser($userId);
        $savedSimulations = $this->simulationModel->getAllForUser($userId, 10);

        $this->view('intelligence.simulation', [
            'title'             => 'Simulasi Keuangan Interaktif - DompetCerdas',
            'active_nav'        => 'intelligence',
            'categories'        => $categories,
            'savings_goals'     => $savingsGoals,
            'saved_simulations' => $savedSimulations,
        ]);
    }

    /**
     * API JSON: Jalankan kalkulasi simulasi skenario secara dinamis
     */
    public function runSimulation(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']);
            exit;
        }

        $userId = (int)Session::get('user_id');
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesi login tidak sah.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $scenarioType = trim((string)($input['scenario_type'] ?? ''));
        $params = (array)($input['params'] ?? []);

        $result = $this->intelService->runSimulation($userId, $scenarioType, $params);

        echo json_encode([
            'success' => true,
            'data'    => $result,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * API JSON: Simpan hasil simulasi ke database pengguna
     */
    public function saveSimulation(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = (int)Session::get('user_id');
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $title = trim((string)($input['title'] ?? 'Simulasi Keuangan'));
        $scenarioType = trim((string)($input['scenario_type'] ?? 'custom'));
        $params = (array)($input['params'] ?? []);
        $results = (array)($input['results'] ?? []);

        $id = $this->simulationModel->saveSimulation($userId, $title, $scenarioType, $params, $results);

        echo json_encode([
            'success' => $id > 0,
            'id'      => $id,
            'message' => $id > 0 ? 'Simulasi berhasil disimpan.' : 'Gagal menyimpan simulasi.',
        ]);
        exit;
    }

    /**
     * Hapus riwayat simulasi yang tersimpan
     */
    public function deleteSimulation(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $this->simulationModel->deleteForUser((int)$id, $userId);
        Session::setFlash('success', 'Riwayat simulasi berhasil dihapus.');
        $this->redirect('intelligence/simulation');
    }
}
