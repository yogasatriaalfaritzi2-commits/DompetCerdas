<?php
/**
 * Halaman cadangan saat server database tidak bisa dihubungi.
 * Sengaja berdiri sendiri (tanpa layout main.php) karena layout menyentuh
 * model, dan model tidak akan berfungsi kalau database-nya memang mati.
 */
$appName = \App\Config\App::name();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sedang tidak dapat diakses - <?= htmlspecialchars($appName) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #0f1115;
            color: #e8eaed;
            font-family: "Segoe UI", Roboto, system-ui, -apple-system, sans-serif;
            line-height: 1.6;
        }
        .wrap { max-width: 520px; width: 100%; text-align: center; }
        .kode { font-size: 56px; font-weight: 700; color: #f5a5a5; margin: 0; }
        h1 { font-size: 22px; margin: 4px 0 12px; }
        p { color: #b6bcc6; margin: 0 0 14px; }
        .catatan {
            text-align: left;
            background: #171a21;
            border: 1px solid #262b34;
            border-radius: 12px;
            padding: 14px 16px;
            margin: 0 0 20px;
            font-size: 14px;
            color: #c9ced8;
        }
        .catatan strong { color: #e8eaed; display: block; margin-bottom: 6px; }
        .catatan ol { margin: 0; padding-left: 20px; }
        .btn {
            display: inline-block;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            border-radius: 999px;
            padding: 11px 26px;
            font-weight: 600;
        }
        .btn:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="wrap">
        <p class="kode">503</p>
        <h1>Layanan sementara tidak dapat diakses</h1>
        <p>
            Data keuangan Anda aman, tetapi server penyimpanan aplikasi sedang tidak
            bisa dihubungi, jadi masuk dan daftar akun belum dapat diproses.
        </p>
        <div class="catatan">
            <strong>Untuk pemilik aplikasi</strong>
            Server MySQL belum terhubung. Periksa variabel berikut pada konfigurasi
            hosting, lalu muat ulang halaman ini:
            <ol>
                <li><code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code></li>
                <li><code>DB_USER</code>, <code>DB_PASS</code></li>
                <li><code>DB_SSL_CA</code> (diisi bila server MySQL mewajibkan TLS)</li>
            </ol>
            Detail error tercatat di <code>storage/logs/app.log</code>.
        </div>
        <a class="btn" href="<?= htmlspecialchars(\App\Config\App::url()) ?>">Coba lagi</a>
    </div>
</body>
</html>
