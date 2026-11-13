<?php

declare(strict_types=1);

namespace App\Middleware;

interface MiddlewareInterface
{
    /**
     * Menangani request yang masuk sebelum sampai ke Controller.
     * Mengembalikan true jika request boleh dilanjutkan, atau melakukan redirect/keluar dan return false.
     */
    public function handle(): bool;
}
