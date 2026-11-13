<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\App;
use App\Helpers\Session;

class GuestMiddleware implements MiddlewareInterface
{
    public function handle(): bool
    {
        if (Session::has('user_id')) {
            header('Location: ' . App::url('dashboard'));
            exit;
        }
        return true;
    }
}
