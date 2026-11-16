<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Session;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SessionService;

/**
 * SecurityController
 * Pusat Keamanan: ringkasan keamanan akun, manajemen sesi/perangkat aktif,
 * dan log aktivitas (audit) yang dipaginasi. Semua data dibatasi user_id.
 */
class SecurityController extends BaseController
{
    private User $userModel;
    private AuditLog $auditModel;
    private SessionService $sessionService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->auditModel = new AuditLog();
        $this->sessionService = new SessionService();
    }

    /**
     * Halaman utama Pusat Keamanan (hub).
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');
        $user = $this->userModel->find($userId);
        $activeDevices = $this->sessionService->activeSessions($userId);

        $this->view('security.index', [
            'title'          => 'Pusat Keamanan - DompetCerdas',
            'active_nav'     => 'security',
            'user'           => $user,
            'previousLogin'  => Session::get('previous_login_at'),
            'activeDevices'  => $activeDevices,
            'deviceCount'    => count($activeDevices),
            'activityCount'  => $this->auditModel->countForUser($userId),
            'recentActivity' => $this->auditModel->getForUser($userId, 5, 0),
            'idleTimeout'    => SessionService::idleTimeout(),
        ]);
    }

    /**
     * Daftar perangkat/sesi aktif + cabut per-perangkat atau semua.
     */
    public function sessions(): void
    {
        $userId = (int)Session::get('user_id');
        $sessions = $this->sessionService->activeSessions($userId);
        $currentHash = $this->sessionService->currentSessionHash();

        $this->view('security.sessions', [
            'title'       => 'Perangkat Aktif - DompetCerdas',
            'active_nav'  => 'security',
            'sessions'    => $sessions,
            'currentHash' => $currentHash,
            'idleTimeout' => SessionService::idleTimeout(),
        ]);
    }

    /**
     * Log aktivitas akun (audit log) dengan paginasi & filter aksi.
     */
    public function activity(): void
    {
        $userId = (int)Session::get('user_id');

        $perPage = 20;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $allowedActions = $this->auditModel->actionsForUser($userId);
        $action = (string)($_GET['action'] ?? '');
        if ($action !== '' && !in_array($action, $allowedActions, true)) {
            $action = '';
        }

        $total = $this->auditModel->countForUser($userId, $action !== '' ? $action : null);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $logs = $this->auditModel->getForUser($userId, $perPage, $offset, $action !== '' ? $action : null);

        $this->view('security.activity', [
            'title'       => 'Aktivitas Akun - DompetCerdas',
            'active_nav'  => 'security',
            'logs'        => $logs,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'action'      => $action,
            'actions'     => $allowedActions,
        ]);
    }

    /**
     * Cabut satu sesi perangkat (ownership ditegakkan di model).
     */
    public function revokeSession(int|string $id): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('security/sessions');
        }

        $userId = (int)Session::get('user_id');
        $sessionId = (int)$id;

        // Jangan biarkan pengguna mencabut sesi yang sedang dipakai dari halaman ini
        // secara tidak sengaja; sesi berjalan tetap boleh dicabut (akan logout).
        $ok = $this->sessionService->revokeDevice($sessionId, $userId);

        if ($ok) {
            AuditService::log('SESSION_REVOKED', 'user_sessions', $sessionId, null, $userId);
            Session::setFlash('success', 'Sesi perangkat berhasil dicabut. Perangkat tersebut akan diminta masuk kembali.');
        } else {
            Session::setFlash('danger', 'Sesi tidak ditemukan atau sudah tidak aktif.');
        }

        $this->redirect('security/sessions');
    }

    /**
     * Cabut seluruh sesi perangkat lain (kecuali sesi berjalan).
     */
    public function revokeAll(): void
    {
        if (!Session::validateCsrf($_POST['_csrf_token'] ?? null)) {
            Session::setFlash('danger', 'Token keamanan CSRF tidak valid.');
            $this->redirect('security/sessions');
        }

        $userId = (int)Session::get('user_id');
        $count = $this->sessionService->revokeAllOthers($userId);

        AuditService::log('SESSIONS_REVOKED_ALL', 'user_sessions', null, ['count' => $count], $userId);
        Session::setFlash('success', "Berhasil mencabut {$count} sesi perangkat lain. Sesi ini tetap aktif.");

        $this->redirect('security/sessions');
    }
}