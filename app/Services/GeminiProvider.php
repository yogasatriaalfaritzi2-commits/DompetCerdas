<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * GeminiProvider - Provider AI untuk Google Gemini Generative Language API via HTTP REST.
 */
class GeminiProvider implements AiProviderInterface
{
    private string $apiKey;
    private string $model;
    private int $timeout;

    public function __construct(string $apiKey, string $model = 'gemini-1.5-flash', int $timeout = 30)
    {
        $this->apiKey = $apiKey;
        $this->model = !empty($model) ? $model : 'gemini-1.5-flash';
        $this->timeout = $timeout > 0 ? $timeout : 30;
    }

    public function getName(): string
    {
        return 'gemini';
    }

    public function generateInsights(array $summary): array
    {
        $disclaimer = 'Pemberitahuan: Seluruh saran dan wawasan keuangan yang disajikan bersifat edukasi serta simulasi analitik umum, bukan rekomendasi atau nasihat keuangan profesional berlisensi.';

        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'data' => null,
                'error' => 'API Key Gemini belum dikonfigurasi di lingkungan server (.env: AI_API_KEY).',
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }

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
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key=" . urlencode($this->apiKey);

        $systemInstruction = <<<PROMPT
Anda adalah asisten analisis keuangan pribadi yang objektif, cerdas, dan bijak pada aplikasi DompetCerdas.
Tugas Anda adalah menganalisis ringkasan statistik keuangan pengguna (pemasukan, pengeluaran, kategori pengeluaran, tagihan, dan tabungan).

ATURAN KETAT:
1. Analisis HANYA fakta dan angka yang ada dalam data JSON yang diberikan.
2. JANGAN MENGARANG fakta, nama toko, nominal uang, transaksi fiktif, atau asumsi yang tidak ada dasarnya.
3. Berikan alasan konkret dan sebutkan angka/metrik pendukung untuk setiap saran penghematan.
4. Jika data tidak mencukupi atau minim, nyatakan dengan jujur dengan status "insufficient_data".
5. Wajib mengembalikan JSON valid sesuai schema.
PROMPT;

        $userPrompt = "Analisis data keuangan berikut:\n" . json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $systemInstruction . "\n\n" . $userPrompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json'
            ]
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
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
                'error' => "Koneksi ke Google Gemini mengalami batas waktu (timeout {$this->timeout} detik).",
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }

        if ($curlError) {
            return [
                'success' => false,
                'data' => null,
                'error' => "Gagal terhubung ke provider Gemini: " . $curlError,
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }

        if ($httpCode !== 200) {
            $errMessage = "Provider Gemini merespons kode status HTTP {$httpCode}.";
            $decodedErr = json_decode((string)$rawResponse, true);
            if (isset($decodedErr['error']['message'])) {
                $errMessage .= " " . $decodedErr['error']['message'];
            }
            return [
                'success' => false,
                'data' => null,
                'error' => $errMessage,
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }

        try {
            $respData = json_decode((string)$rawResponse, true);
            $textPart = $respData['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsedContent = json_decode($textPart, true);

            if (!is_array($parsedContent) || !isset($parsedContent['status'])) {
                throw new \Exception('Format respons JSON dari model Gemini tidak sesuai spesifikasi.');
            }

            if (!isset($parsedContent['disclaimer'])) {
                $parsedContent['disclaimer'] = $disclaimer;
            }

            return [
                'success' => true,
                'data' => $parsedContent,
                'error' => null,
                'provider' => 'gemini',
                'model' => $this->model
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'data' => null,
                'error' => 'Gagal memproses respons JSON Gemini: ' . $e->getMessage(),
                'provider' => 'gemini',
                'model' => $this->model
            ];
        }
    }
}
