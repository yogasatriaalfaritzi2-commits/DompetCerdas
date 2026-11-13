<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Notification;
use App\Services\PlanningService;
use App\Helpers\Session;

class NotificationController extends BaseController
{
    private Notification $notifModel;
    private PlanningService $planningService;

    public function __construct()
    {
        $this->notifModel = new Notification();
        $this->planningService = new PlanningService();
    }

    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        // Evaluasi notifikasi real-time untuk tagihan
        $this->planningService->checkUpcomingBills($userId);

        $notifications = $this->notifModel->getAllForUser($userId, 50);
        $unreadCount = $this->notifModel->getUnreadCount($userId);

        $this->view('notifications.index', [
            'title'         => 'Pusat Notifikasi & Pengingat - DompetCerdas',
            'active_nav'    => 'notifications',
            'notifications' => $notifications,
            'unread_count'  => $unreadCount,
        ]);
    }

    public function markAsRead(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $this->notifModel->markAsRead((int)$id, $userId);
        $this->redirect('notifications');
    }

    /**
     * Tandai notifikasi terbaca lalu lanjutkan ke halaman tujuannya.
     */
    public function open(int|string $id): void
    {
        $userId = (int)Session::get('user_id');
        $notification = $this->notifModel->find((int)$id);

        if (!$notification || (int)$notification['user_id'] !== $userId) {
            Session::setFlash('danger', 'Notifikasi tidak ditemukan.');
            $this->redirect('notifications');
        }

        $this->notifModel->markAsRead((int)$id, $userId);

        $target = (string)($notification['action_url'] ?? '');
        if ($target !== '' && preg_match('#^[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*$#i', $target)) {
            $this->redirect($target);
        }

        $this->redirect('notifications');
    }

    public function markAllRead(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('notifications');
        }

        $userId = (int)Session::get('user_id');
        $this->notifModel->markAllAsRead($userId);

        Session::setFlash('success', 'Semua notifikasi telah ditandai dibaca.');
        $this->redirect('notifications');
    }
}
