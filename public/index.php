<?php

declare(strict_types=1);

/**
 * DompetCerdas - Front Controller Entry Point
 */

// 1. Catat direktori utama
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');

// 2. PSR-4 Autoloader Sederhana untuk App Namespace & Composer Autoload
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = APP_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// 3. Muat Environment Variables (.env)
\App\Config\Env::load(BASE_PATH . '/.env');

// 4. Set Timezone
date_default_timezone_set(\App\Config\App::timezone());

// 5. Global Error Handling & Secure Logging
$isDebug = \App\Config\App::isDebug();
if ($isDebug) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// Konfigurasi log PHP internal ke storage/logs/app.log
$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');

set_exception_handler(function (\Throwable $e) {
    $isDebug = \App\Config\App::isDebug();
    $logMsg = sprintf(
        "[%s] UNCAUGHT_EXCEPTION: %s in %s on line %d\nStack trace:\n%s\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @error_log($logMsg);

    http_response_code(500);

    if (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'code'    => 500,
            'message' => $isDebug ? $e->getMessage() : 'Terjadi kesalahan internal server.',
            'trace'   => $isDebug ? $e->getTraceAsString() : null
        ]);
        exit;
    }

    $title = '500 - Kesalahan Server';
    $errorMessage = $isDebug ? $e->getMessage() : 'Terjadi kesalahan sistem internal.';
    $trace = $isDebug ? $e->getTraceAsString() : '';

    $errorFile = APP_PATH . '/Views/errors/500.php';
    if (file_exists($errorFile)) {
        ob_start();
        require $errorFile;
        $content = ob_get_clean();

        $layoutFile = APP_PATH . '/Views/layouts/main.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
            exit;
        }
    }

    echo "<h1>500 Internal Server Error</h1><p>" . htmlspecialchars($errorMessage) . "</p>";
    exit;
});

// 6. Siapkan Router
$router = new \App\Routes\Router();
require APP_PATH . '/Routes/web.php';

// 7. Resolusi URI Permintaan
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

// Normalisasi URL jika melalui .htaccess query string url=...
if (isset($_GET['url'])) {
    $url = '/' . trim($_GET['url'], '/');
} else {
    // Dapatkan path relatif terhadap public folder atau script name
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    if ($scriptDir !== '/' && str_starts_with($requestUri, $scriptDir)) {
        $url = substr($requestUri, strlen($scriptDir));
    } else {
        $url = $requestUri;
    }
    $url = '/' . trim((string)parse_url($url, PHP_URL_PATH), '/');
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 8. Database tidak terjangkau (mis. hosting yang belum dipasang MySQL):
// tampilkan satu halaman jelas daripada error acak di setiap halaman.
if ($url !== '/api/health' && !\App\Config\Database::isReady()) {
    $wantsJson = str_starts_with($url, '/api/')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

    http_response_code(503);
    header('Retry-After: 300');

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'code' => 503, 'message' => 'Database server belum siap.']);
        exit;
    }

    require APP_PATH . '/Views/errors/db.php';
    exit;
}

// 9. Siapkan skema otomatis bila database baru terpasang (mis. MySQL terkelola Wasmer).
// No-op bila tabel sudah ada, sehingga instalasi lokal yang berjalan tidak tersentuh.
if (\App\Config\Database::isReady()) {
    \App\Config\Database::ensureSchema();
}

// 10. Mulai sesi setelah skema siap (tabel php_sessions tersedia), lalu jalankan router.
\App\Helpers\Session::start();
$router->dispatch($url, $requestMethod);
