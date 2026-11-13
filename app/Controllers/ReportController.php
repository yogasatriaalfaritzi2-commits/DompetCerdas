<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ReportService;
use App\Models\Account;
use App\Models\Category;
use App\Models\Debt;
use App\Models\SavingsGoal;
use App\Models\Bill;
use App\Helpers\Session;
use App\Helpers\Format;
use Dompdf\Dompdf;
use Dompdf\Options;

class ReportController extends BaseController
{
    private ReportService $reportService;
    private Account $accountModel;
    private Category $categoryModel;

    public function __construct()
    {
        $this->reportService = new ReportService();
        $this->accountModel = new Account();
        $this->categoryModel = new Category();
    }

    /**
     * Halaman Analitik & Laporan Keuangan Interaktif.
     */
    public function index(): void
    {
        $userId = (int)Session::get('user_id');

        $filters = [
            'start_date'  => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date'    => $_GET['end_date'] ?? date('Y-m-d'),
            'type'        => $_GET['type'] ?? '',
            'account_id'  => $_GET['account_id'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
        ];

        // 1. Data Transaksi & Ringkasan Berdasarkan Filter
        $reportData = $this->reportService->getFilteredReport($userId, $filters);

        // 2. Data Grafik Pengeluaran per Kategori (Pie Chart)
        $expenseCategoryData = $this->reportService->getExpenseByCategory(
            $userId, 
            $filters['start_date'] ?: null, 
            $filters['end_date'] ?: null
        );

        // 3. Data Tren Saldo & Arus Kas 12 Bulan (Line Chart)
        $balanceTrendData = $this->reportService->getBalanceTrend12Months($userId);

        // 4. Perbandingan Antarperiode (Bulan ini vs Bulan lalu)
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        $comparison = $this->reportService->getPeriodComparison($userId, $currentMonth, $currentYear);

        // 5. Ringkasan Utang & Piutang, Tabungan, & Tagihan
        $debtModel = new Debt();
        $debtSummary = $debtModel->getSummary($userId);

        $goalModel = new SavingsGoal();
        $goals = $goalModel->getAllForUser($userId);
        $totalSavingsTarget = array_sum(array_column($goals, 'target_amount'));
        $totalSavingsCollected = array_sum(array_column($goals, 'current_amount'));

        $billModel = new Bill();
        $bills = $billModel->getAllForUser($userId);
        $unpaidBillsCount = count(array_filter($bills, fn($b) => $b['status'] !== 'paid'));
        $unpaidBillsTotal = array_sum(array_map(fn($b) => $b['status'] !== 'paid' ? (float)$b['amount'] : 0, $bills));

        $accounts = $this->accountModel->getForUser($userId);
        $categories = $this->categoryModel->getForUser($userId);

        $this->view('reports.index', [
            'title'                   => 'Laporan Keuangan & Analitik - DompetCerdas',
            'active_nav'              => 'reports',
            'filters'                 => $filters,
            'report'                  => $reportData,
            'expense_chart'           => $expenseCategoryData,
            'trend_chart'             => $balanceTrendData,
            'comparison'              => $comparison,
            'accounts'                => $accounts,
            'categories'              => $categories,
            'total_debt_outstanding'  => $debtSummary['debt'],
            'total_receivable_outstanding' => $debtSummary['receivable'],
            'active_debts_count'      => $debtSummary['active'],
            'overdue_debts_count'     => $debtSummary['overdue'],
            'total_savings_target'    => $totalSavingsTarget,
            'total_savings_collected' => $totalSavingsCollected,
            'unpaid_bills_count'      => $unpaidBillsCount,
            'unpaid_bills_total'      => $unpaidBillsTotal,
        ]);
    }

    /**
     * Ekspor Laporan ke Format CSV dengan mitigasi Formula Injection.
     */
    public function exportCsv(): void
    {
        $userId = (int)Session::get('user_id');

        $filters = [
            'start_date'  => $_GET['start_date'] ?? '',
            'end_date'    => $_GET['end_date'] ?? '',
            'type'        => $_GET['type'] ?? '',
            'account_id'  => $_GET['account_id'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
        ];

        $reportData = $this->reportService->getFilteredReport($userId, $filters);
        $transactions = $reportData['transactions'];

        $filename = 'Laporan_Keuangan_DompetCerdas_' . date('Ymd_His') . '.csv';

        // Set HTTP Headers untuk Download File CSV
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // Tulis UTF-8 BOM agar Excel membaca karakter khusus dengan baik
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        // Header Tabel CSV
        fputcsv($output, [
            'ID Transaksi',
            'Tanggal',
            'Tipe',
            'Kategori',
            'Akun Kas / Pengirim',
            'Akun Tujuan (Jika Transfer)',
            'Metode Pembayaran',
            'Nominal (IDR)',
            'Deskripsi / Catatan'
        ]);

        foreach ($transactions as $t) {
            $typeLabel = match($t['type']) {
                'income'   => 'Pemasukan',
                'expense'  => 'Pengeluaran',
                'transfer' => 'Transfer Antarakun',
                default    => $t['type']
            };

            fputcsv($output, [
                ReportService::sanitizeCsvCell($t['id']),
                ReportService::sanitizeCsvCell($t['transaction_date']),
                ReportService::sanitizeCsvCell($typeLabel),
                ReportService::sanitizeCsvCell($t['category_name'] ?? '-'),
                ReportService::sanitizeCsvCell($t['account_name'] ?? '-'),
                ReportService::sanitizeCsvCell($t['to_account_name'] ?? '-'),
                ReportService::sanitizeCsvCell(strtoupper($t['payment_method'])),
                ReportService::sanitizeCsvCell((float)$t['amount']),
                ReportService::sanitizeCsvCell($t['description'] ?? ''),
            ]);
        }

        // Tulis Baris Ringkasan Total
        fputcsv($output, []);
        fputcsv($output, ['RINGKASAN TOTAL']);
        fputcsv($output, ['Total Pemasukan', '', '', '', '', '', '', (float)$reportData['total_income']]);
        fputcsv($output, ['Total Pengeluaran', '', '', '', '', '', '', (float)$reportData['total_expense']]);
        fputcsv($output, ['Surplus / Selisih Bersih', '', '', '', '', '', '', (float)$reportData['net_savings']]);

        fclose($output);
        exit;
    }

    /**
     * Ekspor Laporan ke Format PDF menggunakan Dompdf.
     */
    public function exportPdf(): void
    {
        $userId = (int)Session::get('user_id');

        $filters = [
            'start_date'  => $_GET['start_date'] ?? date('Y-m-01'),
            'end_date'    => $_GET['end_date'] ?? date('Y-m-d'),
            'type'        => $_GET['type'] ?? '',
            'account_id'  => $_GET['account_id'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
        ];

        $reportData = $this->reportService->getFilteredReport($userId, $filters);
        $user = (new \App\Models\User())->find($userId);

        // Render HTML template PDF
        ob_start();
        extract([
            'report'       => $reportData,
            'filters'      => $filters,
            'user'         => $user,
            'printed_at'   => Format::tanggalIndo(date('Y-m-d H:i:s'), true),
        ]);
        require dirname(__DIR__) . '/Views/reports/pdf_template.php';
        $html = ob_get_clean();

        // Inisialisasi Dompdf
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->setDefaultFont('Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'Laporan_Keuangan_DompetCerdas_' . date('Ymd_His') . '.pdf';

        // Unduh PDF
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }
}
