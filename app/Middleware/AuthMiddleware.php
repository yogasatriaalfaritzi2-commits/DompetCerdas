<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\App;
use App\Helpers\Session;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(): bool
    {
        if (!Session::has('user_id')) {
            Session::setFlash('danger', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
            header('Location: ' . App::url('login'));
            exit;
        }
        return true;
    }
}
