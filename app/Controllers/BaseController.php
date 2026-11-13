<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use RuntimeException;

abstract class BaseController
{
    /**
     * Render view template dengan layout pembungkus.
     */
    protected function view(string $viewPath, array $data = [], string $layout = 'main'): void
    {
        // Ekstrak data untuk template view
        extract($data);

        $viewFile = dirname(__DIR__) . '/Views/' . str_replace('.', '/', $viewPath) . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException("File view tidak ditemukan: {$viewFile}");
        }

        // Buffer konten view
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Jika layout ditentukan, muat layout wrapper
        if ($layout) {
            $layoutFile = dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                throw new RuntimeException("File layout tidak ditemukan: {$layoutFile}");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Mengirimkan respon berformat JSON.
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Melakukan redirect URL.
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . App::url($path));
        exit;
    }
}
