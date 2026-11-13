<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan DompetCerdas</title>
    <style>
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 11px;
            color: #333333;
            line-height: 1.4;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #0d6efd;
            margin: 0;
        }
        .meta-info {
            font-size: 10px;
            color: #666666;
            margin-top: 4px;
        }
        .summary-box {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .summary-box td {
            width: 33.33%;
            padding: 10px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            text-align: center;
        }
        .summary-title {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
        }
        .text-income { color: #198754; }
        .text-expense { color: #dc3545; }
        .text-net { color: #0d6efd; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10px;
            padding: 8px 6px;
            text-align: left;
        }
        table.data-table td {
            padding: 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-income { background-color: #d1e7dd; color: #0f5132; }
        .badge-expense { background-color: #f8d7da; color: #842029; }
        .badge-transfer { background-color: #e2e3e5; color: #41464b; }
        .footer {
            margin-top: 30px;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <h1 class="brand-title">DompetCerdas</h1>
                    <div class="meta-info">Laporan Transaksi &amp; Arus Kas Keuangan Pribadi</div>
                </td>
                <td class="text-end">
                    <div style="font-weight: bold;"><?= htmlspecialchars($user['name'] ?? 'Pengguna') ?></div>
                    <div class="meta-info"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                    <div class="meta-info">Dicetak: <?= $printed_at ?></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Kotak Ringkasan -->
    <table class="summary-box">
        <tr>
            <td>
                <div class="summary-title">Total Pemasukan</div>
                <div class="summary-value text-income"><?= \App\Helpers\Format::rupiah($report['total_income']) ?></div>
            </td>
            <td>
                <div class="summary-title">Total Pengeluaran</div>
                <div class="summary-value text-expense"><?= \App\Helpers\Format::rupiah($report['total_expense']) ?></div>
            </td>
            <td>
                <div class="summary-title">Surplus / Selisih Bersih</div>
                <div class="summary-value text-net"><?= \App\Helpers\Format::rupiah($report['net_savings']) ?></div>
            </td>
        </tr>
    </table>

    <div style="font-size: 11px; font-weight: bold; margin-bottom: 6px;">
        Daftar Mutasi Transaksi (<?= $report['count'] ?> data)
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 15%;">Tanggal</th>
                <th style="width: 10%;">Tipe</th>
                <th style="width: 20%;">Kategori</th>
                <th style="width: 18%;">Akun Kas</th>
                <th style="width: 22%;">Keterangan</th>
                <th class="text-end" style="width: 15%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($report['transactions'])): ?>
                <tr>
                    <td colspan="6" class="text-center" style="padding: 20px; color: #94a3b8;">
                        Tidak ada transaksi pada filter periode ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($report['transactions'] as $t): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></td>
                        <td>
                            <?php if ($t['type'] === 'income'): ?>
                                <span class="badge badge-income">Masuk</span>
                            <?php elseif ($t['type'] === 'expense'): ?>
                                <span class="badge badge-expense">Keluar</span>
                            <?php else: ?>
                                <span class="badge badge-transfer">Transfer</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($t['category_name'] ?? ($t['type'] === 'transfer' ? 'Transfer Antarakun' : '-')) ?></td>
                        <td>
                            <?php if ($t['type'] === 'transfer'): ?>
                                <?= htmlspecialchars($t['account_name'] ?? '-') ?> &rarr; <?= htmlspecialchars($t['to_account_name'] ?? '-') ?>
                            <?php else: ?>
                                <?= htmlspecialchars($t['account_name'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($t['description'] ?? '-') ?></td>
                        <td class="text-end" style="font-weight: bold;">
                            <?= ($t['type'] === 'income' ? '+ ' : ($t['type'] === 'expense' ? '- ' : '')) . \App\Helpers\Format::rupiah($t['amount']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini diterbitkan secara otomatis oleh sistem <strong>DompetCerdas</strong> &bull; Rahasia &amp; Eksklusif untuk Pemilik Akun.
    </div>
</body>
</html>
