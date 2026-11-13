<?php

declare(strict_types=1);

namespace App\Routes;

use RuntimeException;

class Router
{
    private array $routes = [];
    private array $namedRoutes = [];

    public function get(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, array|callable $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middlewares = []): void
    {
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method'      => $method,
            'path'        => $path,
            'regex'       => $regex,
            'handler'     => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $uri, string $requestMethod): void
    {
        // Parsing path dari URI
        $parsedUrl = parse_url($uri, PHP_URL_PATH);
        $path = '/' . trim($parsedUrl ?? '/', '/');

        // Normalisasi untuk jika ada query method override seperti _method
        $method = strtoupper($requestMethod);
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches)) {
                // Jalankan Middleware jika ada
                foreach ($route['middlewares'] as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    if (!$middleware->handle()) {
                        return; // Dihentikan oleh middleware
                    }
                }

                // Ambil parameter named matches
                $params = array_filter($matches, '\is_string', ARRAY_FILTER_USE_KEY);

                $handler = $route['handler'];

                if (is_callable($handler)) {
                    call_user_func_array($handler, $params);
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$controllerClass, $action] = $handler;

                    if (!class_exists($controllerClass)) {
                        throw new RuntimeException("Controller class tidak ditemukan: {$controllerClass}");
                    }

                    $controller = new $controllerClass();

                    if (!method_exists($controller, $action)) {
                        throw new RuntimeException("Method {$action} tidak ditemukan di class {$controllerClass}");
                    }

                    call_user_func_array([$controller, $action], $params);
                    return;
                }
            }
        }

        // Jika rute tidak ditemukan (404)
        $this->renderNotFound();
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        $errorFile = dirname(__DIR__) . '/Views/errors/404.php';
        if (file_exists($errorFile)) {
            $title = 'Halaman Tidak Ditemukan - 404';
            $content = '';
            ob_start();
            require $errorFile;
            $content = ob_get_clean();

            $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
            } else {
                echo $content;
            }
        } else {
            echo "<h1>404 Not Found</h1><p>Halaman yang Anda tuju tidak ditemukan.</p>";
        }
        exit;
    }
}
