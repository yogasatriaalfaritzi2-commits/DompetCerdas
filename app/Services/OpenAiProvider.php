<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * OpenAiProvider - Provider AI untuk OpenAI Chat Completions API (kompatibel gpt-4o, gpt-4o-mini, dll).
 */
class OpenAiProvider implements AiProviderInterface
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;
    private int $timeout;

    public function __construct(string $apiKey, string $model = 'gpt-4o-mini', string $baseUrl = 'https://api.openai.com/v1', int $timeout = 30)
    {
        $this->apiKey = $apiKey;
        $this->model = !empty($model) ? $model : 'gpt-4o-mini';
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout > 0 ? $timeout : 30;
    }

    public function getName(): string
    {
        return 'openai';
    }

    public function generateInsights(array $summary): array
    {
        $disclaimer = 'Pemberitahuan: Seluruh saran dan wawasan keuangan yang disajikan bersifat edukasi serta simulasi analitik umum, bukan rekomendasi atau nasihat keuangan profesional berlisensi.';

        // Validasi API Key
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'data' => null,
                'error' => 'API Key OpenAI belum dikonfigurasi di lingkungan server (.env: AI_API_KEY).',
                'provider' => 'openai',
                'model' => $this->model
            ];
        }

        // Cek data kosong sebelum memanggil API eksternal
        $txCount = (int)($summary['monthly_overview']['transaction_count'] ?? 0);
        if ($txCount === 0 && empty($summary['top_expense_categories'])) {
            return [
                'success' => true,
                'data' => [
                    'status' => 'insufficient_data',
                    'summary' => 'Data keuangan bulan ini belum mencukupi untuk melakukan analisis yang akurat.',
                    'insights' => [],
                    'disclaimer' => $disclaimer,
                    'note' => 'Silakan catat beberapa transaksi pemasukan atau pengeluaran terlebih dahulu.'
                ],
                'error' => null,
                'provider' => 'openai',
                'model' => $this->model
            ];
        }

        $endpoint = $this->baseUrl . '/chat/completions';

        $systemPrompt = <<<PROMPT
Anda adalah asisten analisis keuangan pribadi yang objektif, cerdas, dan bijak pada aplikasi DompetCerdas.
Tugas Anda adalah menganalisis ringkasan statistik keuangan pengguna (pemasukan, pengeluaran, kategori pengeluaran, tagihan, dan tabungan).

ATURAN KETAT:
1. Analisis HANYA fakta dan angka yang ada dalam data JSON yang diberikan.
2. JANGAN MENGARANG fakta, nama toko, nominal uang, transaksi fiktif, atau asumsi yang tidak ada dasarnya.
3. Berikan alasan konkret dan sebutkan angka/metrik pendukung untuk setiap saran penghematan.
4. Jika data tidak mencukupi atau minim, nyatakan secara jujur dalam respons dengan status "insufficient_data".
5. Output WAJIB berupa JSON murni tanpa markdown fence (tanpa ```json ... ```) dengan skema berikut:
{
  "status": "success" | "insufficient_data",
  "summary": "Ringkasan kondisi keuangan umum saat ini (1-2 kalimat)",
  "insights": [
    {
      "type": "saving_recommendation" | "spending_anomaly" | "investment_tip",
      "title": "Judul rekomendasi singkat",
      "reason": "Penjelasan mendalam mengapa rekomendasi ini diberikan berdasarkan data nyata",
      "supporting_metric": "Angka atau rasio pendukung konkret (misal: 'Kategori Makanan menyerap 45% pengeluaran')",
      "potential_savings": 150000 (atau null jika tidak ada angka estimasi pasti)
    }
  ],
  "disclaimer": "Pemberitahuan: Seluruh saran dan wawasan keuangan yang disajikan bersifat edukasi serta simulasi analitik umum, bukan rekomendasi atau nasihat keuangan profesional berlisensi."
}
PROMPT;

        $userPrompt = "Berikut adalah data statistik keuangan bulan ini:\n" . json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt]
            ],
            'temperature' => 0.2,
            'response_format' => ['type' => 'json_object']
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $rawResponse = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        if ($curlErrno === CURLE_OPERATION_TIMEDOUT) {
            return [
                'success' => false,
                'data' => null,
                'error' => "Koneksi ke provider OpenAI mengalami batas waktu (timeout {$this->timeout} detik). Silakan coba beberapa saat lagi.",
                'provider' => 'openai',
                'model' => $this->model
            ];
        }

        if ($curlError) {
            return [
                'success' => false,
                'data' => null,
                'error' => "Gagal terhubung ke provider OpenAI: " . $curlError,
                'provider' => 'openai',
                'model' => $this->model
            ];
        }

        if ($httpCode !== 200) {
            $errMessage = "Provider OpenAI merespons kode status HTTP {$httpCode}.";
            $decodedErr = json_decode((string)$rawResponse, true);
            if (isset($decodedErr['error']['message'])) {
                $errMessage .= " " . $decodedErr['error']['message'];
            }
            return [
                'success' => false,
                'data' => null,
                'error' => $errMessage,
                'provider' => 'openai',
                'model' => $this->model
            ];
        }

        try {
            $respData = json_decode((string)$rawResponse, true);
            $contentStr = $respData['choices'][0]['message']['content'] ?? '';
            $parsedContent = json_decode($contentStr, true);

            if (!is_array($parsedContent) || !isset($parsedContent['status'])) {
                throw new \Exception('Format respons JSON dari model AI tidak sesuai spesifikasi.');
            }

            if (!isset($parsedContent['disclaimer'])) {
                $parsedContent['disclaimer'] = $disclaimer;
            }

            return [
                'success' => true,
                'data' => $parsedContent,
                'error' => null,
                'provider' => 'openai',
                'model' => $this->model
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'data' => null,
                'error' => 'Gagal memproses struktur data dari OpenAI: ' . $e->getMessage(),
                'provider' => 'openai',
                'model' => $this->model
            ];
        }
    }
}
