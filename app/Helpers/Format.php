<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Config\App;

class Format
{
    /**
     * Format angka ke format mata uang Rupiah (IDR).
     */
    public static function rupiah(float|int|string $amount, bool $withPrefix = true): string
    {
        $num = (float)$amount;
        $formatted = number_format($num, 0, ',', '.');
        return $withPrefix ? "Rp {$formatted}" : $formatted;
    }

    /**
     * Format tanggal ke standar Bahasa Indonesia.
     */
    public static function tanggalIndo(string $date, bool $withTime = false): string
    {
        $timestamp = strtotime($date);
        if (!$timestamp) {
            return $date;
        }

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
        ];

        $dayName = $hari[date('l', $timestamp)] ?? '';
        $d = date('j', $timestamp);
        $m = $bulan[(int)date('n', $timestamp)] ?? '';
        $y = date('Y', $timestamp);

        $result = "{$dayName}, {$d} {$m} {$y}";
        if ($withTime) {
            $result .= ' ' . date('H:i', $timestamp) . ' WIB';
        }

        return $result;
    }

    /**
     * Sanitasi teks untuk mencegah XSS.
     */
    public static function sanitize(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }
}
