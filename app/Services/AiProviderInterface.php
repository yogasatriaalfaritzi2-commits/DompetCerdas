<?php

declare(strict_types=1);

namespace App\Services;

interface AiProviderInterface
{
    /**
     * Dapatkan nama provider (e.g. 'mock', 'openai', 'gemini').
     */
    public function getName(): string;

    /**
     * Kirim prompt dan payload data ringkas ke provider AI.
     * Mengembalikan struktur array terstandardisasi:
     * [
     *   'success' => bool,
     *   'data' => [
     *      'status' => 'success' | 'insufficient_data',
     *      'summary' => string,
     *      'insights' => [
     *          [
     *              'title' => string,
     *              'type' => 'saving_recommendation'|'spending_anomaly'|'investment_tip',
     *              'reason' => string,
     *              'supporting_metric' => string,
     *              'potential_savings' => float|null
     *          ]
     *      ],
     *      'disclaimer' => string
     *   ],
     *   'error' => string|null,
     *   'provider' => string,
     *   'model' => string
     * ]
     */
    public function generateInsights(array $financialSummary): array;
}
