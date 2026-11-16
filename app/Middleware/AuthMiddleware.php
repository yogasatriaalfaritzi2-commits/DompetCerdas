<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\App;
use App\Helpers\Session;
use App\Services\AuthService;
use App\Services\SessionService;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(): bool
    {
        if (!Session::has('user_id')) {
            Session::setFlash('danger', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
            header('Location: ' . App::url('login'));
            exit;
        }

        // Validasi sesi perangkat: dicabut dari perangkat lain atau idle melewati batas.
        if (!(new SessionService())->validate()) {
            (new AuthService())->logout();
            Session::setFlash('warning', 'Sesi Anda telah berakhir atau dicabut dari perangkat lain. Silakan masuk kembali.');
            header('Location: ' . App::url('login'));
            exit;
        }

        return true;
    }
}
