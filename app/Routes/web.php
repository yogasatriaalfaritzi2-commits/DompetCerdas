<?php

declare(strict_types=1);

namespace App\Routes;

use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\ProfileController;
use App\Controllers\DashboardController;
use App\Controllers\TransactionController;
use App\Controllers\AccountController;
use App\Controllers\DebtController;
use App\Controllers\SavingsController;
use App\Controllers\BillController;
use App\Controllers\RecurringController;
use App\Controllers\NotificationController;
use App\Controllers\ReportController;
use App\Controllers\CategoryController;
use App\Controllers\IntelligenceController;
use App\Controllers\PrivacyController;
use App\Controllers\SecurityController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

/**
 * Registrasi Rute Aplikasi DompetCerdas
 *
 * @var Router $router
 */

// 1. Rute Publik & Beranda
$router->get('/', function() {
    if (\App\Helpers\Session::has('user_id')) {
        header('Location: ' . \App\Config\App::url('dashboard'));
        exit;
    }
    (new HomeController())->index();
});
$router->get('/home', [HomeController::class, 'index']);
$router->get('/api/health', [HomeController::class, 'healthCheck']);
$router->get('/api/cashflow', [HomeController::class, 'apiCashflow']);

// 2. Rute Tamu (Guest Only)
$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'processLogin'], [GuestMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
$router->post('/register', [AuthController::class, 'processRegister'], [GuestMiddleware::class]);

// 3. Rute Autentikasi Pengguna (Wajib Login)
$router->get('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

// Pengelolaan Transaksi
$router->get('/transactions', [TransactionController::class, 'index'], [AuthMiddleware::class]);
$router->get('/transactions/create', [TransactionController::class, 'create'], [AuthMiddleware::class]);
$router->post('/transactions/store', [TransactionController::class, 'store'], [AuthMiddleware::class]);
$router->get('/transactions/edit/{id}', [TransactionController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/transactions/update/{id}', [TransactionController::class, 'update'], [AuthMiddleware::class]);
$router->post('/transactions/delete/{id}', [TransactionController::class, 'destroy'], [AuthMiddleware::class]);

// Analitik & Laporan Keuangan
$router->get('/reports', [ReportController::class, 'index'], [AuthMiddleware::class]);
$router->get('/reports/export-csv', [ReportController::class, 'exportCsv'], [AuthMiddleware::class]);
$router->get('/reports/export-pdf', [ReportController::class, 'exportPdf'], [AuthMiddleware::class]);

// Pengelolaan Akun Keuangan & Dompet Kas
$router->get('/accounts', [AccountController::class, 'index'], [AuthMiddleware::class]);
$router->post('/accounts/store', [AccountController::class, 'store'], [AuthMiddleware::class]);
$router->post('/accounts/update/{id}', [AccountController::class, 'update'], [AuthMiddleware::class]);
$router->post('/accounts/delete/{id}', [AccountController::class, 'destroy'], [AuthMiddleware::class]);

// Perencanaan: Utang & Piutang
$router->get('/debts', [DebtController::class, 'index'], [AuthMiddleware::class]);
$router->post('/debts/store', [DebtController::class, 'store'], [AuthMiddleware::class]);
$router->post('/debts/update/{id}', [DebtController::class, 'update'], [AuthMiddleware::class]);
$router->post('/debts/pay/{id}', [DebtController::class, 'pay'], [AuthMiddleware::class]);
$router->post('/debts/delete/{id}', [DebtController::class, 'destroy'], [AuthMiddleware::class]);

// Perencanaan: Target Tabungan & Impian
$router->get('/savings', [SavingsController::class, 'index'], [AuthMiddleware::class]);
$router->post('/savings/store', [SavingsController::class, 'store'], [AuthMiddleware::class]);
$router->post('/savings/contribute', [SavingsController::class, 'contribute'], [AuthMiddleware::class]);
$router->get('/savings/detail/{id}', [SavingsController::class, 'detail'], [AuthMiddleware::class]);
$router->post('/savings/delete/{id}', [SavingsController::class, 'destroy'], [AuthMiddleware::class]);

// Perencanaan: Pengingat Tagihan & Utilitas
$router->get('/bills', [BillController::class, 'index'], [AuthMiddleware::class]);
$router->post('/bills/store', [BillController::class, 'store'], [AuthMiddleware::class]);
$router->post('/bills/pay/{id}', [BillController::class, 'pay'], [AuthMiddleware::class]);
$router->post('/bills/delete/{id}', [BillController::class, 'destroy'], [AuthMiddleware::class]);

// Perencanaan: Transaksi Berulang Rutin
$router->get('/recurring', [RecurringController::class, 'index'], [AuthMiddleware::class]);
$router->post('/recurring/store', [RecurringController::class, 'store'], [AuthMiddleware::class]);
$router->post('/recurring/toggle/{id}', [RecurringController::class, 'toggle'], [AuthMiddleware::class]);
$router->post('/recurring/run', [RecurringController::class, 'triggerRun'], [AuthMiddleware::class]);
$router->post('/recurring/delete/{id}', [RecurringController::class, 'destroy'], [AuthMiddleware::class]);

// Pusat Notifikasi
$router->get('/notifications', [NotificationController::class, 'index'], [AuthMiddleware::class]);
$router->get('/notifications/read/{id}', [NotificationController::class, 'markAsRead'], [AuthMiddleware::class]);
$router->get('/notifications/view/{id}', [NotificationController::class, 'open'], [AuthMiddleware::class]);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], [AuthMiddleware::class]);

// Profil & Pengaturan Keamanan
$router->get('/profile', [ProfileController::class, 'index'], [AuthMiddleware::class]);
$router->post('/profile/update', [ProfileController::class, 'update'], [AuthMiddleware::class]);
$router->post('/profile/password', [ProfileController::class, 'changePassword'], [AuthMiddleware::class]);
$router->post('/profile/avatar', [ProfileController::class, 'updateAvatar'], [AuthMiddleware::class]);
$router->get('/api/categories/{id}', [ProfileController::class, 'viewCategory'], [AuthMiddleware::class]);

// Pengelolaan Kategori Transaksi Pribadi
$router->post('/categories/store', [CategoryController::class, 'store'], [AuthMiddleware::class]);
$router->post('/categories/update/{id}', [CategoryController::class, 'update'], [AuthMiddleware::class]);
$router->post('/categories/delete/{id}', [CategoryController::class, 'destroy'], [AuthMiddleware::class]);

// ─── FITUR PROMPT 8: Kecerdasan Finansial, Simulasi & Pusat Privasi ───
$router->get('/intelligence', [IntelligenceController::class, 'index'], [AuthMiddleware::class]);
$router->get('/intelligence/simulation', [IntelligenceController::class, 'simulation'], [AuthMiddleware::class]);
$router->post('/intelligence/simulation/run', [IntelligenceController::class, 'runSimulation'], [AuthMiddleware::class]);
$router->post('/intelligence/simulation/save', [IntelligenceController::class, 'saveSimulation'], [AuthMiddleware::class]);
$router->post('/intelligence/simulation/delete/{id}', [IntelligenceController::class, 'deleteSimulation'], [AuthMiddleware::class]);

// Pusat Privasi & Personalisasi
$router->get('/privacy', [PrivacyController::class, 'index'], [AuthMiddleware::class]);
$router->post('/privacy/update', [PrivacyController::class, 'updatePreferences'], [AuthMiddleware::class]);
$router->post('/privacy/delete-account', [PrivacyController::class, 'deleteAccount'], [AuthMiddleware::class]);

// ─── FITUR PROMPT 9: Pusat Keamanan, Sesi Perangkat & Log Aktivitas ───
$router->get('/security', [SecurityController::class, 'index'], [AuthMiddleware::class]);
$router->get('/security/sessions', [SecurityController::class, 'sessions'], [AuthMiddleware::class]);
$router->get('/security/activity', [SecurityController::class, 'activity'], [AuthMiddleware::class]);
$router->post('/security/sessions/revoke-all', [SecurityController::class, 'revokeAll'], [AuthMiddleware::class]);
$router->post('/security/sessions/revoke/{id}', [SecurityController::class, 'revokeSession'], [AuthMiddleware::class]);
