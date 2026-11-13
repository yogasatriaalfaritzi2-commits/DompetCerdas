<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Config\App;

class SystemService
{
    public function getSystemHealth(): array
    {
        $dbStatus = false;
        $dbError = null;

        try {
            $dbStatus = Database::checkConnection();
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return [
            'app_name'    => App::name(),
            'app_env'     => App::env(),
            'php_version' => PHP_VERSION,
            'database'    => [
                'connected' => $dbStatus,
                'error'     => $dbError,
            ],
            'timestamp'   => date('Y-m-d H:i:s'),
            'extensions'  => [
                'pdo'       => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring'  => extension_loaded('mbstring'),
                'json'      => extension_loaded('json'),
            ],
        ];
    }
}
