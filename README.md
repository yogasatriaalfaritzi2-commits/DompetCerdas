# DompetCerdas - Sistem Pengelolaan Keuangan Pribadi

**DompetCerdas** adalah aplikasi web modern dan responsif untuk pencatatan dan pengelolaan keuangan pribadi. Dibangun menggunakan arsitektur **Native MVC (Model-View-Controller)** yang bersih, ringan, dan terstruktur tanpa framework berat, menjamin kinerja optimal dan pemahaman arsitektur yang solid.

---

## 🚀 Fitur Fondasi Utama

- **Arsitektur MVC Bersih**:
  - `Models/`: Abstraksi basis data dengan PDO.
  - `Views/`: Template layout modular, halaman error (404, 500), responsif mobile-first.
  - `Controllers/`: Penanganan logika HTTP request dan respon JSON/View.
  - `Routes/`: Custom Regex Router dengan dukungan middleware dan parameter dinamis.
  - `Middleware/`: Otentikasi dan proteksi route (`AuthMiddleware`, `GuestMiddleware`).
  - `Services/`: Logika bisnis dan health-check sistem terpisah dari controller.
  - `Config/`: Penanganan environment variables (`.env`) dan koneksi database PDO yang aman.
  - `Helpers/`: Format mata uang Rupiah (`Format::rupiah`), format tanggal Indonesia (`Format::tanggalIndo`), CSRF, dan Session management.
- **Tampilan Premium & Responsif**:
  - Bootstrap 5.3 + Bootstrap Icons.
  - Tipografi Google Fonts Inter.
  - UI Berbahasa Indonesia dan standar mata uang Rupiah (IDR).
- **Visualisasi Data Interaktif**:
  - Terintegrasi dengan **Chart.js** untuk grafik tren arus kas bulanan.
- **Fondasi PWA (Progressive Web App)**:
  - Tersedia file `manifest.json` dan Service Worker `sw.js` untuk caching & kemampuan offline dasar.
- **Keamanan Terjamin**:
  - Konfigurasi rahasia dikelola melalui file `.env`.
  - File `.env` dikecualikan oleh `.gitignore` sehingga tidak akan bocor ke repositori publik.
  - Skrip sanitasi input XSS dan proteksi token CSRF.

---

## 📋 Persyaratan Sistem

1. **Web Server**: Apache (dengan modul `mod_rewrite` aktif) atau Nginx.
2. **PHP**: Versi **8.2.0** atau lebih baru.
   - Ekstensi PHP yang dibutuhkan: `pdo`, `pdo_mysql`, `mbstring`, `json`, `session`, `gd` (untuk ikon & grafis).
3. **Database**: MySQL 8.0+ atau MariaDB 10.4+ kompatibel.
4. **Browser**: Google Chrome, Mozilla Firefox, Microsoft Edge, atau Safari modern.
5. **Kebutuhan Hosting (Hosting Requirements)**:
   - **Wajib LAMP / LEMP Stack** (Apache/Nginx dengan PHP 8.2+ dan MySQL/MariaDB).
   - **PENTING**: DompetCerdas adalah aplikasi backend dinamis berbasis PHP MVC dengan koneksi basis data MySQL. **Aplikasi ini TIDAK DAPAT di-hosting pada layanan hosting statis murni** seperti Netlify Drop, GitHub Pages, Vercel Static, atau Cloudflare Pages tanpa compute backend PHP/MySQL yang memadai.

---

## 🛠️ Instalasi & Konfigurasi Bersih (Clean Install)

### 1. Letak Proyek (XAMPP / VPS)
Pastikan folder proyek berada di dalam direktori web server Anda, contohnya:
```text
C:\xampp\htdocs\DompetCerdas
atau
/var/www/html/DompetCerdas
```

### 2. Konfigurasi File Environment
Salin berkas `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Sesuaikan kredensial basis data pada berkas `.env`.

### 3. Migrasi Database Awal

**Instalasi baru cukup satu berkas.** `database/migrations/schema_full.sql` sudah berisi skema produksi lengkap (17 tabel, seluruh kolom termasuk `users.avatar` dan `users.last_login_at`, tabel sesi perangkat `user_sessions`, tabel sesi PHP `php_sessions`, seluruh index optimasi, dan seluruh foreign key):
```bash
mysql -u root -p dompet_cerdas < database/migrations/schema_full.sql
```
Berkas ini tidak lagi memuat `CREATE DATABASE` maupun `USE`, jadi bisa diimpor ke **nama database apa pun** yang diberikan hosting, dan seluruh statement memakai `IF NOT EXISTS` atau pengecekan `information_schema` sehingga aman dijalankan ulang. Blok index dibungkus `PREPARE`/`EXECUTE` bersyarat, oleh karena itu perintah yang sama tidak gagal saat index sudah ada.

Untuk server MySQL eksternal (hosting), jalankan perintah yang sama memakai kredensial dari konsol provider:
```bash
mysql -h <host> -P <port> -u <user> -p<password> --ssl-ca=<path-ca-cert> <db_name> < database/migrations/schema_full.sql
```

#### Menyambungkan MySQL/MariaDB eksternal ke hosting (mis. Wasmer Edge)

Runtime hosting seperti Wasmer Edge tidak menyediakan MySQL lokal, jadi aplikasi butuh database eksternal yang mengizinkan koneksi dari internet. Urutannya:

1. **Buat database** di provider pilihan (MySQL atau MariaDB — keduanya kompatibel; aplikasi ini diuji pada MariaDB 10.4). Catat dari konsol provider: host, port, nama database, user, dan password. Pastikan akses remote diaktifkan, bukan hanya `localhost`.
2. **Impor skema sekali** dari komputer Anda (atau lewat web console SQL provider):
   ```bash
   mysql -h <host> -P <port> -u <user> -p <db_name> < database/migrations/schema_full.sql
   ```
   Tambahkan `--ssl-ca=<berkas-ca.pem>` hanya bila provider mewajibkan TLS dengan CA privat. Hasil yang benar: **16 tabel** (`SHOW TABLES;`). Berkas ini aman dijalankan ulang.
3. **Isi environment variable di konsol hosting** (bukan di `.env` lokal — env platform selalu menang):
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, plus `APP_ENV=production` dan `SESSION_SECURE=true`.
   `DB_SSL_CA` diisi **path absolut** berkas CA di server hanya bila provider memakai CA privat; untuk CA publik kosongkan saja. `DB_SSL_VERIFY=false` hanya bila provider memang memintanya. Jangan pernah menaruh password di chat, repositori, atau berkas yang ter-commit.
4. **Muat ulang / deploy ulang** aplikasi bila konsol meminta, lalu buka `https://<domain-anda>/api/health`. Yang benar: `"database": {"connected": true}`. Selama masih `false`, halaman lain membalas 503 dengan daftar variabel yang perlu diperiksa.
5. **Uji dari HP**: daftar akun baru → langsung masuk dashboard. Bila gagal, baca `storage/logs/app.log` di hosting untuk pesan koneksi persisnya.

Berkas `add_prompt8_intelligence_and_optimization.sql` dan `add_user_avatar.sql` hanya diperlukan untuk **menaikkan versi basis data lama** yang sudah terisi data. Pada database baru jangan menjalankannya setelah `schema_full.sql` (isinya sudah termasuk). `rollback_prompt8_intelligence.sql` menghapus tabel, jadi hanya dipakai bila memang ingin mundur dari fitur prompt 8.

Untuk penguatan keamanan (sesi multi-perangkat `user_sessions`, kolom `users.last_login_at`, dan index audit), jalankan `add_prompt9_security_sessions.sql` pada database lama. Berkas ini idempoten dan **tidak menghapus data existing**; perubahan yang sama juga diterapkan otomatis setiap kali aplikasi boot melalui `Database::ensureSecuritySchema()`, sehingga hosting dengan MySQL terkelola tidak perlu impor manual. Rinciannya ada di bagian [Keamanan, Privasi & Audit Sistem](#keamanan-privasi--audit-sistem).

### 4. Menjalankan Demo Seeder (Opsional)
Jika ingin mengisi data demonstrasi awal untuk keperluan presentasi atau pengujian UI:
```bash
php -r "require 'app/Config/Env.php'; require 'app/Config/Database.php'; require 'database/DemoSeeder.php'; App\Config\Env::load(__DIR__ . '/.env'); Database\Seeders\DemoSeeder::run();"
```
- **Email Demo**: `demo@dompetcerdas.local`
- **Password Demo**: `Demo12345!`
*(Catatan: Data demo ini sepenuhnya opsional dan jangan dijalankan di basis data produksi riil).*

### 5. Menjalankan Backup dan Restore Basis Data

#### Pencadangan (Backup Database):
```bash
mysqldump -u root -p --single-transaction --routines --triggers dompet_cerdas > backup_dompet_cerdas_$(date +%Y%m%d_%H%M%S).sql
```

#### Pemulihan (Restore Database):
```bash
mysql -u root -p dompet_cerdas < backup_dompet_cerdas_xxxx.sql
```

---

## 🚀 Panduan Deployment ke Production & Pengamanan HTTPS

1. **Ubah Environment Variables di `.env`**:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://dompetcerdas.anda.com
   SESSION_SECURE=true
   ```
   Environment variable yang diset platform hosting (Railway, Render, Wasmer Edge, Apache `SetEnv`, dll.) **selalu mengalahkan** nilai di dalam `.env`.

   Selain itu, `APP_URL` tidak lagi wajib diganti saat memindahkan aplikasi. Domain yang sedang diakses pengunjung dideteksi otomatis: kalau host pada `APP_URL` berbeda dengan host yang dibuka (misalnya `.env` masih berisi `http://localhost/DompetCerdas` sementara situs diakses lewat `https://dompetcerdas.wasmer.app` atau `http://192.168.1.10/DompetCerdas` dari HP satu jaringan), seluruh tautan CSS/JS/form/redirect dibuat relatif terhadap root situs hosting itu. Tanpa mekanisme ini, tautan menunjuk ke `localhost` milik pengunjung sehingga di HP muncul "Kesalahan jaringan - Tidak dapat membuka halaman web". Menyetel `APP_URL` yang benar di konsol hosting tetap dianjurkan karena URL yang dihasilkan menjadi absolut.
2. **Perilaku Mode Production**:
   - `display_errors` dan `display_startup_errors` otomatis dimatikan.
   - Stack trace dan pesan error detail **hanya ditampilkan bila situs diakses dari host lokal atau jaringan pribadi** (`localhost`, `127.x`, `192.168.x`, `*.local`, `*.test`, `*.lan`). Di domain publik pengunjing hanya melihat halaman error umum; jejak lengkapnya tetap tercatat di `storage/logs/app.log`. Karena itu `APP_DEBUG=true` boleh dibiarkan untuk pengembangan tanpa membocorkan isi server.
   - Jika database tidak dapat dihubungi (hosting yang belum dipasangi MySQL, kredensial salah, server mati), seluruh halaman membalas **HTTP 503** dengan halaman "Layanan sementara tidak dapat diakses" plus header `Retry-After: 300`, bukan error `Call to a member function prepare() on null`. Percobaan koneksi dibatasi 5 detik (`PDO::ATTR_TIMEOUT`) supaya halaman tidak menggantung saat port database diblokir firewall. Endpoint `/api/*` menerima bentuk JSON. Halaman `/api/health` sengaja tetap hidup supaya status koneksi bisa diperiksa.
   - Seluruh error dan uncaught exception dicatat ke berkas log aman di `storage/logs/app.log`.
   - Cookie sesi dikunci dengan flag `Secure`, `HttpOnly`, dan `SameSite=Lax`.
3. **Proteksi Akses Berkas Sensitif (`storage/`)**:
   - Direktori `storage/` dilindungi oleh berkas `storage/.htaccess` dengan aturan `Require all denied` sehingga sesi, log, dan lockfile tidak dapat diunduh langsung lewat peramban.
4. **Pengaturan HTTPS Otomatis**:
   - Gunakan SSL/TLS (Let's Encrypt / Certbot).
   - Pastikan VirtualHost Apache / Blok Nginx mengarahkan DocumentRoot ke folder `public/`.
   Contoh Nginx:
   ```nginx
   server {
       listen 443 ssl http2;
       server_name dompetcerdas.anda.com;
       root /var/www/html/DompetCerdas/public;
       index index.php;

       location / {
           try_files $uri $uri/ /index.php?url=$uri&$args;
       }

       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.2-fpm.sock;
       }
   }
   ```
```

### 2. Konfigurasi Environment (`.env`)
Salin file `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Sesuaikan parameter database dan URL dasar di dalam file `.env`:
```ini
APP_NAME="DompetCerdas"
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/DompetCerdas

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=dompet_cerdas
DB_USER=root
DB_PASS=
```

### 3. Inisialisasi Database
Impor skema database yang telah disediakan di:
```text
database/migrations/init_schema.sql
```
Dapat dijalankan melalui **phpMyAdmin** atau terminal MySQL:
```bash
mysql -u root -p < database/migrations/init_schema.sql
```

---

## 💻 Cara Menjalankan Aplikasi

### Opsi A: Menggunakan Apache XAMPP (Direkomendasikan)
1. Buka **XAMPP Control Panel**.
2. Jalankan modul **Apache** dan **MySQL**.
3. Buka browser dan akses alamat:
   ```text
   http://localhost/DompetCerdas/
   ```
   *(Folder `public/` disembunyikan lewat `.htaccess` root sehingga URL tetap bersih. Akses lama `http://localhost/DompetCerdas/public/` juga masih berfungsi.)*

### Opsi B: Menggunakan PHP Built-in Server
Jalankan perintah berikut di direktori root `DompetCerdas`:
```bash
php -S localhost:8000 -t public
```
Lalu buka browser Anda di:
```text
http://localhost:8000
```

---

## 🧪 Rute & Pengujian Fondasi

| Metode | URL Path | Middleware | Handler | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | - | `HomeController@index` / Redirect | Dashboard jika sudah login, atau beranda umum |
| `GET` | `/home` | - | `HomeController@index` | Showcase fondasi MVC, Rupiah, Chart.js, & PWA |
| `GET` | `/api/health` | - | `HomeController@healthCheck` | Status kesehatan sistem, PHP, dan status koneksi database (JSON) |
| `GET` | `/login` | `GuestMiddleware` | `AuthController@showLogin` | Halaman form login dengan proteksi CSRF |
| `POST` | `/login` | `GuestMiddleware` | `AuthController@processLogin` | Proses autentikasi & throttling 5x percobaan gagal |
| `GET` | `/register` | `GuestMiddleware` | `AuthController@showRegister` | Halaman registrasi akun baru |
| `POST` | `/register` | `GuestMiddleware` | `AuthController@processRegister` | Simpan user, seed 13 kategori awal & dompet tunai, lalu **langsung masuk ke dashboard** (tanpa login ulang) |
| `GET` | `/logout` | `AuthMiddleware` | `AuthController@logout` | Hapus sesi pengguna dan redirect ke login |
| `GET` | `/dashboard` | `AuthMiddleware` | `DashboardController@index` | Total saldo, ringkasan bulanan, grafik Chart.js, transaksi terbaru |
| `GET` | `/transactions` | `AuthMiddleware` | `TransactionController@index` | Riwayat transaksi dengan filter, pencarian, & pagination |
| `GET` | `/transactions/create` | `AuthMiddleware` | `TransactionController@create` | Form pencatatan pemasukan & pengeluaran baru |
| `POST` | `/transactions/store` | `AuthMiddleware` | `TransactionController@store` | Simpan transaksi baru secara atomik database |
| `GET` | `/transactions/edit/{id}` | `AuthMiddleware`| `TransactionController@edit` | Form pengubahan data transaksi |
| `POST` | `/transactions/update/{id}` | `AuthMiddleware`| `TransactionController@update` | Simpan revisi transaksi & kompensasi saldo |
| `POST` | `/transactions/delete/{id}` | `AuthMiddleware`| `TransactionController@destroy` | Hapus transaksi & pulihkan saldo rekening |
| `GET` | `/reports` | `AuthMiddleware` | `ReportController@index` | Dashboard analitik, grafik Chart.js, & perbandingan |
| `GET` | `/reports/export-csv` | `AuthMiddleware` | `ReportController@exportCsv` | Ekspor CSV aman dengan mitigasi Formula Injection |
| `GET` | `/reports/export-pdf` | `AuthMiddleware` | `ReportController@exportPdf` | Unduh PDF resmi mutasi keuangan via Dompdf |
| `GET` | `/accounts` | `AuthMiddleware` | `AccountController@index` | Kelola rekening bank, tunai, e-wallet, & penyedia manual |
| `POST` | `/accounts/store` | `AuthMiddleware` | `AccountController@store` | Tambah akun dengan nama bank/dompet yang bisa diketik sendiri |
| `POST` | `/accounts/update/{id}` | `AuthMiddleware`| `AccountController@update` | Ubah nama, penyedia, tipe, nomor rekening, atau warna akun |
| `POST` | `/accounts/delete/{id}` | `AuthMiddleware`| `AccountController@destroy` | Hapus/nonaktifkan akun kas |
| `GET` | `/debts` | `AuthMiddleware` | `DebtController@index` | Daftar utang & piutang, ringkasan sisa, dan riwayat |
| `POST` | `/debts/store` | `AuthMiddleware` | `DebtController@store` | Simpan catatan utang/piutang baru |
| `POST` | `/debts/update/{id}` | `AuthMiddleware` | `DebtController@update` | Ubah data utang/piutang milik pengguna |
| `POST` | `/debts/pay/{id}` | `AuthMiddleware` | `DebtController@pay` | Catat pembayaran/cicilan utang atau piutang |
| `POST` | `/debts/delete/{id}` | `AuthMiddleware` | `DebtController@destroy` | Hapus catatan beserta riwayat pembayaran |
| `GET` | `/savings` | `AuthMiddleware` | `SavingsController@index` | Ringkasan impian & daftar target tabungan |
| `POST` | `/savings/store` | `AuthMiddleware` | `SavingsController@store` | Buat target tabungan dan tanggal target |
| `POST` | `/savings/contribute` | `AuthMiddleware` | `SavingsController@contribute` | Setor dana tabungan (opsi potong rekening) |
| `GET` | `/savings/detail/{id}` | `AuthMiddleware` | `SavingsController@detail` | Riwayat setoran & progres pencapaian impian |
| `POST` | `/savings/delete/{id}` | `AuthMiddleware` | `SavingsController@destroy` | Hapus target tabungan |
| `GET` | `/bills` | `AuthMiddleware` | `BillController@index` | Pengingat tagihan dan status jatuh tempo |
| `POST` | `/bills/store` | `AuthMiddleware` | `BillController@store` | Simpan pengingat tagihan baru |
| `POST` | `/bills/pay/{id}` | `AuthMiddleware` | `BillController@pay` | Bayar tagihan & catat pengeluaran otomatis |
| `POST` | `/bills/delete/{id}` | `AuthMiddleware` | `BillController@destroy` | Hapus pengingat tagihan |
| `GET` | `/recurring` | `AuthMiddleware` | `RecurringController@index` | Jadwal transaksi berulang (harian/mingguan/bulanan) |
| `POST` | `/recurring/store` | `AuthMiddleware` | `RecurringController@store` | Tambah jadwal transaksi rutin |
| `POST` | `/recurring/toggle/{id}` | `AuthMiddleware` | `RecurringController@toggle` | Aktifkan/nonaktifkan jadwal rutin |
| `POST` | `/recurring/run` | `AuthMiddleware` | `RecurringController@triggerRun` | Eksekusi manual runner transaksi hari ini |
| `POST` | `/recurring/delete/{id}` | `AuthMiddleware` | `RecurringController@destroy` | Hapus jadwal transaksi berulang |
| `GET` | `/notifications` | `AuthMiddleware` | `NotificationController@index` | Pusat notifikasi pengingat tagihan |
| `GET` | `/notifications/read/{id}` | `AuthMiddleware` | `NotificationController@markAsRead` | Tandai notifikasi telah dibaca |
| `GET` | `/notifications/view/{id}` | `AuthMiddleware` | `NotificationController@open` | Tandai terbaca lalu buka halaman tujuan notifikasi |
| `POST` | `/notifications/read-all` | `AuthMiddleware` | `NotificationController@markAllRead` | Tandai seluruh notifikasi telah dibaca |
| `GET` | `/profile` | `AuthMiddleware` | `ProfileController@index` | Tampilan profil, kelola kategori keuangan pribadi, dan akun kas |
| `POST` | `/profile/update` | `AuthMiddleware` | `ProfileController@update` | Simpan nama dan telepon |
| `POST` | `/profile/password` | `AuthMiddleware` | `ProfileController@changePassword` | Ganti password terverifikasi |
| `POST` | `/profile/avatar` | `AuthMiddleware` | `ProfileController@updateAvatar` | Unggah atau hapus foto profil (JPG/PNG, ukuran bebas — foto besar diperkecil otomatis di browser) |
| `GET` | `/api/categories/{id}` | `AuthMiddleware` | `ProfileController@viewCategory` | Demonstrasi otorisasi kepemilikan data pengguna |
| `POST` | `/categories/store` | `AuthMiddleware` | `CategoryController@store` | Tambah kategori pemasukan/pengeluaran milik pengguna |
| `POST` | `/categories/update/{id}` | `AuthMiddleware` | `CategoryController@update` | Ubah nama, tipe, ikon, dan warna kategori milik pengguna |
| `POST` | `/categories/delete/{id}` | `AuthMiddleware` | `CategoryController@destroy` | Hapus kategori yang belum dipakai transaksi/tagihan |
| `GET` | `/privacy` | `AuthMiddleware` | `PrivacyController@index` | Pusat Privasi: data tersimpan, preferensi notifikasi & personalisasi, ekspor, hapus akun |
| `POST` | `/privacy/update` | `AuthMiddleware` | `PrivacyController@updatePreferences` | Simpan preferensi privasi & notifikasi |
| `POST` | `/privacy/delete-account` | `AuthMiddleware` | `PrivacyController@deleteAccount` | Hapus akun permanen (CSRF + kata sandi + teks konfirmasi) |
| `GET` | `/security` | `AuthMiddleware` | `SecurityController@index` | Pusat Keamanan: status proteksi, login terakhir, perangkat aktif, aktivitas terbaru |
| `GET` | `/security/sessions` | `AuthMiddleware` | `SecurityController@sessions` | Daftar sesi/perangkat aktif; cabut per-perangkat atau semua |
| `GET` | `/security/activity` | `AuthMiddleware` | `SecurityController@activity` | Log aktivitas akun (audit) dengan filter aksi & pagination |
| `POST` | `/security/sessions/revoke-all` | `AuthMiddleware` | `SecurityController@revokeAll` | Cabut seluruh sesi perangkat lain (sesi berjalan tetap aktif) |
| `POST` | `/security/sessions/revoke/{id}` | `AuthMiddleware` | `SecurityController@revokeSession` | Cabut satu sesi perangkat milik pengguna (ownership + CSRF) |
| `GET` | `/url-tidak-ada` | - | Router Fallback | Halaman penanganan error 404 berdesain serasi |

---

## Keamanan, Privasi & Audit Sistem

Bagian ini menjelaskan lapisan pengamanan yang ditambahkan **di atas** arsitektur MVC yang sudah berjalan. Seluruh perubahan bersifat aditif: tidak ada fitur existing yang dihapus, tidak ada alur utama yang diubah, dan tidak ada data existing yang dimigrasi ulang secara destruktif. Prinsipnya: *sistem existing → penguatan keamanan → integrasi → pengujian → optimasi*.

### 1. Keamanan Autentikasi & Sesi

- **Kata sandi**: disimpan dengan `password_hash()` (bcrypt) dan diverifikasi dengan `password_verify()`. Tidak pernah disimpan atau ditampilkan dalam bentuk teks asli.
- **Throttling brute-force**: 5 kali gagal login berturut-turut mengunci akun selama **15 menit** (`failed_login_attempts`, `locked_until`). Batas ini sengaja tidak agresif agar pengguna normal yang salah ketik tidak mudah terkunci; percobaan berikutnya setelah lock berakhir otomatis diizinkan.
- **Proteksi CSRF**: setiap form POST memakai token `random_bytes(32)` yang dibandingkan dengan `hash_equals()` (timing-safe). Request tanpa token valid ditolak di sisi server.
- **Session fixation**: session ID diregenerasi (`session_regenerate_id(true)`) setiap kali login/registrasi berhasil.
- **Cookie sesi**: `HttpOnly`, `SameSite=Lax`, dan `Secure` (otomatis aktif di HTTPS atau bila `SESSION_SECURE=true`). Masa aktif cookie diatur `SESSION_LIFETIME` (default 7200 detik = 2 jam).
- **Sesi PHP disimpan di database (`php_sessions`)**: data sesi tidak lagi bergantung pada berkas lokal yang bisa hilang saat instance hosting berganti/restart. Akibatnya pengguna tidak tiba-tiba kembali ke halaman login setelah aplikasi didiamkan beberapa menit. Bila database belum siap, aplikasi otomatis kembali memakai berkas sesi di `storage/sessions`.
- **Auto-logout idle pasif**: sesi perangkat yang tidak aktif melewati `SESSION_IDLE_TIMEOUT` (default 7200 detik = 2 jam) dicabut otomatis. Seluruh stempel waktu sesi ditulis dan dibaca memakai **jam PHP (zona waktu aplikasi)**, bukan `NOW()` database, sehingga perhitungan idle tetap benar walaupun MySQL hosting berjalan di zona waktu berbeda (mis. UTC). Ini mencegah logout paksa palsu akibat selisih zona waktu.
- **Validasi server-side**: seluruh input divalidasi di server (nominal > 0, tanggal valid, kepemilikan data), bukan hanya di browser.
- **XSS & SQL Injection**: output di-escape saat dirender ke HTML; seluruh query memakai **PDO prepared statements**. Ekspor CSV sudah memitigasi *formula injection*.
- **Rahasia & berkas sensitif**: kredensial dikelola lewat `.env` (dikecualikan `.gitignore`); direktori `storage/` (sesi, log, lockfile) ditolak akses langsungnya oleh `storage/.htaccess`.

### 2. Manajemen Sesi Multi-Perangkat (`user_sessions`)

- Setiap login mencatat satu baris sesi: **hash SHA-256 dari session ID** (`session_hash`), label perangkat (browser/OS/tipe via `DeviceParser`), alamat IP, `last_activity`, `created_at`, dan `revoked_at`. **Token sesi mentah tidak pernah disimpan** — hanya hash-nya, sehingga kebocoran tabel tidak membocorkan sesi aktif.
- **Pusat Keamanan** (`/security`): menampilkan status proteksi akun, waktu login terakhir, jumlah perangkat aktif, dan aktivitas terbaru. Ikon perisai di navbar membuka halaman ini.
- **Kelola sesi** (`/security/sessions`): daftar perangkat aktif dengan penanda "Perangkat ini", cabut **satu perangkat** tertentu, atau **cabut semua perangkat lain** (sesi yang sedang dipakai tetap aktif). Setiap pencabutan memverifikasi CSRF dan kepemilikan (`user_id`) di server.
- **Notifikasi login baru**: setiap login berhasil mengirim notifikasi "Login baru terdeteksi" berisi label perangkat, IP, dan waktu, serta memperbarui `users.last_login_at`.
- **Degrade dengan anggun**: bila tabel `user_sessions` belum ada atau query pelacakan gagal, alur login/logout utama tetap berjalan normal (tidak mengunci pengguna). Sesi lama yang belum tercatat diadopsi otomatis, tidak dipaksa logout.

### 3. Log Audit (`audit_logs`)

- Mencatat kejadian penting: `REGISTER`, `LOGIN_SUCCESS`/`LOGIN_FAILED`/`LOGIN_BLOCKED`, `LOGOUT`, CRUD transaksi/rekening/kategori/tagihan/tabungan/utang/transaksi berulang, `UPDATE_PROFILE`, `PASSWORD_CHANGED`, `UPDATE_PREFERENCES`, `UPDATE_AVATAR`/`DELETE_AVATAR`, `DELETE_ACCOUNT`, serta `SESSION_REVOKED`/`SESSIONS_REVOKED_ALL`.
- Kolom yang disimpan: `user_id`, `action`, `entity`, `entity_id`, `details` (JSON non-rahasia seperti email/nama/nominal), `ip_address`, `user_agent`, `created_at`. Stempel waktu `created_at` ditulis memakai jam PHP (zona waktu aplikasi), sehingga tampilan waktu aktivitas tetap benar walaupun MySQL hosting berzona waktu UTC.
- **Tidak pernah menyimpan password, token, PIN, atau data rahasia.** Contoh: `PASSWORD_CHANGED` dicatat dengan `details = null`; login hanya menyimpan email, bukan kata sandi.
- **Aktivitas akun** (`/security/activity`): menampilkan log audit milik pengguna sendiri (user-scoped), dengan filter berdasarkan aksi dan pagination 20 baris/halaman. Query memakai index komposit `idx_audit_logs_user_created (user_id, created_at)` agar tetap cepat saat data bertambah.
- Pencatatan audit dibungkus `try/catch`: kegagalan minor pada audit tidak boleh menggagalkan flow utama.

### 4. Pusat Privasi (`/privacy`)

- **Transparansi data**: menjelaskan data apa yang disimpan dan untuk apa digunakan (profil, transaksi, rekening, preferensi, log audit, daftar perangkat), serta bahwa data berada di database yang terlindungi.
- **Preferensi**: pengguna dapat mengatur notifikasi (tagihan jatuh tempo, ringkasan bulanan, target tabungan, lonjakan pengeluaran), personalisasi, dan widget dashboard yang ditampilkan.
- **Ekspor data**: unduh data keuangan sendiri dalam format **CSV** dan **PDF** melalui menu Laporan (seluruh ekspor dibatasi `user_id`).
- **Hapus akun permanen**: dilindungi CSRF + verifikasi kata sandi saat ini + teks konfirmasi `HAPUS AKUN SAYA`. Penghapusan memakai foreign key `CASCADE` sehingga seluruh transaksi, rekening, sesi, dan data terkait ikut terhapus bersih; kejadian `DELETE_ACCOUNT` tetap tercatat di audit.

### 5. Otorisasi Kepemilikan Data

Seluruh query data keuangan (transaksi, rekening, kategori, tagihan, tabungan, utang, sesi, audit) **dibatasi oleh `user_id` di sisi server**. Aksi edit/hapus/cabut memverifikasi bahwa record benar-benar milik pengguna yang sedang login; akses lintas pengguna ditolak. Keamanan ditegakkan di backend, bukan sekadar menyembunyikan tombol di UI.

### 6. Respons Error yang Aman

Di mode production, pengunjung domain publik hanya melihat halaman error umum; stack trace detail hanya muncul untuk host lokal/jaringan pribadi dan tetap dicatat ke `storage/logs/app.log`. Bila database tidak terjangkau, halaman membalas **HTTP 503** + `Retry-After: 300` (endpoint `/api/*` berbentuk JSON), bukan error fatal. `/api/health` sengaja tetap hidup untuk memeriksa status koneksi.

### 7. Monitoring Admin

Prototipe ini **tidak memiliki peran admin** (tidak ada kolom `role`/`is_admin` pada tabel `users`). Sesuai prinsip "tidak mengumpulkan data/membangun permukaan yang tidak diperlukan", fitur monitoring admin sengaja tidak dibuat. Bila kelak peran admin ditambahkan, log audit dan Pusat Keamanan sudah menyediakan fondasi untuk diperluas — dengan batasan tegas: **admin tidak boleh melihat password atau data rahasia pengguna**.

### 8. Migrasi Aditif & Aman

- **Instalasi baru**: `database/migrations/schema_full.sql` sudah memuat tabel `user_sessions`, kolom `users.last_login_at`, dan index komposit audit. Cukup impor satu berkas ini.
- **Database lama yang sudah terisi data**: jalankan `database/migrations/add_prompt9_security_sessions.sql`. Berkas ini idempoten — `CREATE TABLE IF NOT EXISTS` plus `ALTER` bersyarat yang dicek lewat `information_schema`, sehingga aman dijalankan ulang dan **tidak menghapus data existing**.
- **Otomatis saat boot**: `Database::ensureSecuritySchema()` menerapkan perubahan aditif yang sama setiap kali aplikasi boot (dibungkus `try/catch` agar tidak pernah menggagalkan startup). Karena itu hosting terkelola (mis. Wasmer Edge dengan MySQL terkelola) langsung memiliki skema keamanan tanpa impor manual.

### 9. Checklist Pengujian Keamanan (diverifikasi lokal & live)

| Uji | Hasil yang diharapkan | Status |
| :--- | :--- | :--- |
| Edit data milik pengguna lain | Ditolak (redirect, form tidak tampil) | Lulus |
| Hapus transaksi milik pengguna lain | Ditolak, transaksi tetap utuh | Lulus |
| Cabut sesi perangkat milik pengguna lain | Ditolak (ownership + CSRF) | Lulus |
| POST tanpa token CSRF | Ditolak di server | Lulus |
| Nominal transaksi negatif/nol | Ditolak validasi server | Lulus |
| Input SQL Injection | Tidak memicu error/kebocoran (prepared statement) | Lulus |
| Input XSS pada field teks | Di-escape saat dirender (tidak dieksekusi) | Lulus |
| Isi log audit | Tidak memuat password/token/PIN | Lulus |
| Session ID setelah login | Diregenerasi (anti session fixation) | Lulus |
| Dua perangkat: cabut semua perangkat lain | Sesi berjalan tetap aktif, perangkat lain dipaksa login | Lulus |
| Registrasi → dashboard (live) | HTTP 200, tidak ter-logout paksa oleh selisih zona waktu | Lulus |
| Hapus akun → login ulang | Akun terhapus permanen, login ulang gagal | Lulus |
| Modal konfirmasi transaksi | Simpan lewat konfirmasi; Batal tidak membuat data; validasi native tetap berjalan | Lulus |
| Responsif 320/768/1200–1400 px | Tidak ada overflow horizontal | Lulus |

### 10. Catatan Kesiapan Produksi

Lapisan ini menjadikan DompetCerdas **production-ready untuk level prototipe/proyek akademik**: autentikasi aman, otorisasi kepemilikan, audit tanpa rahasia, manajemen sesi multi-perangkat, dan privasi yang transparan. Untuk deployment produksi riil berskala besar, langkah lanjutan yang disarankan (di luar cakupan prototipe): penegakan HTTPS menyeluruh, rate-limiting di edge/WAF, rotasi rahasia terjadwal, backup termonitor, dan tinjauan keamanan berkala.

---

## 📱 Progressive Web App (PWA)

- **Manifest**: `manifest.json` terkonfigurasi dengan nama, display standalone, theme color `#0d6efd`, dan icon maskable.
- **Ikon PWA**: Tersedia file ikon resolusi tinggi `icon-192x192.png` dan `icon-512x512.png` di `public/assets/icons/`.
- **Service Worker Aman (`sw.js`)**:
  - Aset statis (CSS, JS, Fonts, Icons) di-cache untuk performa kilat.
  - **Pemberitahuan Keamanan Offline**: Seluruh endpoint dinamis, halaman transaksi, laporan, akun kas, pusat keamanan, dan pusat privasi sengaja **dikecualikan dari cache lokal** browser untuk mencegah kebocoran data sensitif saat perangkat digunakan bersama.

#### Cara Memasang Aplikasi di HP (Install seperti Aplikasi Native)
Aplikasi ini memenuhi kriteria install PWA (manifest valid, ikon 192 & 512, service worker aktif dengan fetch handler). Status ini diperiksa lewat Chrome DevTools Protocol dan menghasilkan `installabilityErrors: []`.

- **Android / Chrome**: tombol **"Install aplikasi"** muncul sendiri di navbar begitu browser menawarkan pemasangan; ketuk tombol itu lalu pilih *Install*. Bisa juga lewat menu titik tiga → *Tambahkan ke layar utama* / *Install aplikasi*.
- **iPhone / iPad (Safari)**: Safari tidak menyediakan dialog install otomatis, jadi navbar menampilkan petunjuk **"Ketuk Bagikan, lalu Tambahkan ke Layar Utama"**. Ikon `apple-touch-icon` dan meta `apple-mobile-web-app-capable` sudah dipasang sehingga aplikasi terbuka tanpa address bar (mode standalone).
- **Desktop (Chrome / Edge)**: ikon install di address bar, atau tombol "Install aplikasi" di navbar.
- Setelah terpasang, tombol install disembunyikan otomatis (tidak ada tombol mati). Saat berjalan sebagai aplikasi terpasang (`display-mode: standalone`), tombol dan petunjuk tidak ditampilkan sama sekali.

**Syarat pemasangan**: service worker hanya boleh terdaftar pada *secure context*. Artinya pemasangan berfungsi di **HTTPS** (hosting) dan di `http://localhost` untuk pengembangan. Membuka aplikasi lewat **IP LAN dengan HTTP biasa** (mis. `http://192.168.1.10/DompetCerdas`) tetap bisa dipakai di browser, tetapi tombol install tidak akan muncul karena browser menolak mendaftarkan service worker di sana — ini batasan browser, bukan kerusakan aplikasi. Untuk memasang di HP lewat jaringan lokal, sajikan lewat HTTPS.

**Catatan teknis**: URL service worker dihitung dari `href` manifest (`new URL('sw.js', manifestLink.href)`), bukan dari path halaman. Karena itu pendaftarannya tetap benar di halaman bersarang seperti `/transactions/create` maupun saat aplikasi dipasang di subfolder `/DompetCerdas/`. Versi cache dinaikkan ke `dompetcerdas-v8` dan tag `<script>` memakai `filemtime` `app.js` sendiri, supaya perubahan skrip benar-benar sampai ke perangkat yang sudah memasang versi lama.

---

## ⏱️ Pengaturan Scheduler & Background Cron Job

Aplikasi menyediakan script CLI runner `cron.php` untuk memproses otomatisasi transaksi berulang dan mengecek jatuh tempo tagihan.

### Konfigurasi Linux Cron (cPanel / VPS)
Jalankan setiap hari jam 01:00 dini hari:
```bash
0 1 * * * /usr/bin/php /home/username/public_html/DompetCerdas/cron.php >> /home/username/public_html/DompetCerdas/storage/cron.log 2>&1
```

### Mekanisme Anti-Eksekusi Ganda (Idempotency)
1. **File Locking (`flock LOCK_EX | LOCK_NB`)**: Script memeriksa file `storage/cron.lock`. Jika proses cron sebelumnya masih berjalan, eksekusi baru langsung berhenti.
2. **Flag `last_run_date`**: Tabel `recurring_transactions` mencatat tanggal terakhir kali transaksi diproses (`YYYY-MM-DD`). Meskipun cron dipicu berkali-kali pada hari yang sama, transaksi tidak akan dibuat ulang.
3. **Database Transactions**: Pembuatan transaksi dan mutasi saldo berjalan dalam satu transaksi atomik. Jika terjadi kendala di tengah proses, perubahan otomatis di-rollback tanpa sisa data corrupt.
