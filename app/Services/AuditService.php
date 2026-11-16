<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Helpers\Session;
use PDO;

class AuditService
{
    public static function log(string $action, string $entity, ?int $entityId = null, ?array $details = null, ?int $userId = null): void
    {
        try {
            $pdo = Database::getConnection();

            if ($userId === null && Session::has('user_id')) {
                $userId = (int)Session::get('user_id');
            }

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Unknown';
            $detailsJson = $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null;

            $stmt = $pdo->prepare("
                INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address, user_agent, created_at)
                VALUES (:user_id, :action, :entity, :entity_id, :details, :ip_address, :user_agent, :created_at)
            ");

            $stmt->execute([
                'user_id'    => $userId,
                'action'     => $action,
                'entity'     => $entity,
                'entity_id'  => $entityId,
                'details'    => $detailsJson,
                'ip_address' => $ipAddress,
                'user_agent' => substr($userAgent, 0, 500),
                // Jam PHP (zona waktu aplikasi), bukan DEFAULT CURRENT_TIMESTAMP database,
                // agar tampilan waktu aktivitas konsisten walau MySQL hosting berzona UTC.
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Audit log tidak boleh menggagalkan flow utama jika ada error minor
        }
    }
}
