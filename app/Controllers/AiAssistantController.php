<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AiService;
use App\Models\AiInsight;
use App\Helpers\Session;
use App\Helpers\Format;

class AiAssistantController extends BaseController
{
    private AiService $aiService;
    private AiInsight $aiInsightModel;

    public function __construct()
    {
        $this->aiService = new AiService();
        $this->aiInsightModel = new AiInsight();
    }

    /**
     * Halaman Utama Asisten AI Keuangan
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        // Ambil riwayat wawasan yang tersimpan sebelumnya
        $recentInsights = $this->aiInsightModel->getForUser($userId, 15);
        $remainingQuota = $this->aiInsightModel->remainingQuota($userId);

        $this->view('ai.index', [
            'title'           => 'Asisten Keuangan Pintar (AI) - DompetCerdas',
            'active_nav'      => 'ai',
            'recent_insights' => $recentInsights,
            'remaining_quota' => $remainingQuota,
            'provider_name'   => $this->aiService->getProvider()->getName(),
        ]);
    }

    /**
     * Endpoint API JSON untuk meminta analisis dan rekomendasi baru dari AI
     */
    public function generate(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Metode request tidak diizinkan.'
            ]);
            exit;
        }

        $userId = (int)Session::get('user_id');
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Sesi login tidak sah atau telah berakhir.'
            ]);
            exit;
        }

        $response = $this->aiService->analyzeAndGenerateInsights($userId);

        if (!$response['success']) {
            if (!empty($response['rate_limited'])) {
                http_response_code(429); // Too Many Requests
            } else {
                http_response_code(502); // Bad Gateway / Upstream Provider Error
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Endpoint API JSON untuk melihat ringkasan data yang dikirimkan (Privacy & Data Transparency)
     */
    public function inspectPayload(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = (int)Session::get('user_id');
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $summary = $this->aiService->buildFinancialSummary($userId);
        echo json_encode([
            'success' => true,
            'notice' => 'Berikut adalah bentuk tepat data agregat yang dikirimkan ke model AI. Tidak ada informasi pribadi, kata sandi, nama lengkap, atau nomor rekening privat yang disertakan.',
            'payload' => $summary
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Endpoint POST untuk mengabaikan / menghapus wawasan tertentu
     */
    public function dismiss(int $id): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = (int)Session::get('user_id');
        $success = $this->aiInsightModel->dismissInsight($id, $userId);

        echo json_encode([
            'success' => $success,
            'message' => $success ? 'Wawasan berhasil diarsipkan.' : 'Gagal mengarsipkan wawasan.'
        ]);
        exit;
    }
}
