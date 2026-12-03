# Catatan Pengujian (Testing Notes & Report)
**Proyek: Simple Profile (Yii 2 Implementation)**

Dokumen ini mencatat metodologi, matriks pengujian, log eksekusi, serta hasil verifikasi fungsional dari aplikasi **Simple Profile** berbasis **Yii 2** (`yii2app/`).

---

## 1. Lingkungan Pengujian (Test Environment)

| Komponen | Spesifikasi / Versi |
| :--- | :--- |
| **Sistem Operasi** | openSUSE Leap 15.6 (x86_64) |
| **PHP Runtime** | PHP 8.4.28 (cli) (built via phpbrew, NTS) |
| **Ekstensi PHP Aktif** | `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `dom`, `xml`, `zip`, `bcmath` |
| **Basis Data** | MariaDB Server 10.x / MySQL Protocol |
| **Nama Database** | `simple_profile` |
| **Framework Web** | Yii Framework v2.0.54 |
| **UI Framework** | Bootstrap 4 (`yiisoft/yii2-bootstrap4`) |
| **Web Server** | PHP Built-in Development Server (`127.0.0.1:8080`) |

---

## 2. Matriks Kasus Uji & Hasil (Test Cases & Results)

| ID Kasus Uji | Modul / Fitur yang Diuji | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :---: | :--- | :--- | :--- | :---: |
| **TC-01** | **Linting Sintaks PHP** | Validasi seluruh file model, controller, view, dan migration via `php -l`. | Tidak ditemukan syntax error pada seluruh file. | **PASS** |
| **TC-02** | **Koneksi Database PDO** | Pengujian koneksi PDO ke database `simple_profile` via TCP `127.0.0.1:3306`. | Koneksi berhasil dan 6 tabel teridentifikasi (`companies`, `profiles`, `shareholders`, `commisioners`, `directors`, `users`). | **PASS** |
| **TC-03** | **Otentikasi Pengguna & Password Hashing** | Verifikasi pencarian user aktif `admin` dan validasi kata sandi terenkripsi (bcrypt). | Kata sandi benar (`admin`) diterima; kata sandi salah (`wrong`) ditolak. | **PASS** |
| **TC-04** | **CRUD Emiten & Relasi Eager Loading** | Pembuatan record master `Company` [BBCA] dan relasi anak (`Profile`, `Shareholder`, `Commissioner`, `Director`). | Seluruh entitas tersimpan dan berhasil di-load via query `with([...])` tanpa N+1 query. | **PASS** |
| **TC-05** | **Endpoint HTTP - Halaman Utama** | Akses `GET /index.php?r=site/index` via cURL. | Respon `HTTP 200 OK`, navbar Bootstrap 4 termuat lengkap dengan menu "Perusahaan". | **PASS** |
| **TC-06** | **Endpoint HTTP - Halaman Login** | Akses `GET /index.php?r=site/login` via cURL. | Respon `HTTP 200 OK`, form login dan token CSRF ter-render. | **PASS** |
| **TC-07** | **Endpoint HTTP - Daftar Perusahaan** | Akses `GET /index.php?r=company/index` via cURL. | Respon `HTTP 200 OK`, tabel GridView menampilkan daftar emiten dengan tombol aksi. | **PASS** |
| **TC-08** | **Endpoint HTTP - Master-Detail Tabs** | Akses `GET /index.php?r=company/view&id=1` via cURL. | Respon `HTTP 200 OK`, 4 tab Bootstrap aktif dan seluruh rincian data emiten ter-render. | **PASS** |
| **TC-09** | **Unit Test - REST API `CompanyResource`** | Uji `CompanyResourceTest` (`fields()`, `extraFields()`, HATEOAS `_links`) via `yii2app/tests/bin/codecept`. | `2 tests, 14 assertions` lulus tanpa error. | **PASS** |
| **TC-10** | **Unit Test - Hybrid `IdxImporter`** | Uji `IdxImporterTest` (JSON native IDX, JSON wrapper, normalisasi, CSV, dry-run) via `yii2app/tests/bin/codecept`. | `3 tests, 29 assertions` lulus tanpa error. | **PASS** |
| **TC-11** | **CLI Dry-Run - Importer IDX** | Eksekusi `./yii idx/import-file data/idx-sample.json --dry-run=1` via PHP 8.4 (`phpbrew`). | Output menampilkan ringkasan `[DRY-RUN] BBCA` (1 profil, 2 pemegang saham, 2 komisaris, 2 direksi) dengan exit code `0`. | **PASS** |
| **TC-12** | **Functional Test - REST API `CompanyApiCest`** | Uji 401 unauthorized/invalid token, validasi 422, siklus CRUD, `?expand`, `?q`, lookup kode ticker, dan sub-resource di Docker. | Seluruh 5 skenario lulus. | **PASS** |
| **TC-13** | **Unit Test - Web Form `IdxImportFormTest`** | Uji validasi skenario `file` dan `sync` (batas maks 10 kode, format kode, URL opsional) via `yii2app/tests/bin/codecept`. | `5 tests, 11 assertions` lulus tanpa error. | **PASS** |
| **TC-14** | **Pagination & Tab Isolation (`Pjax`)** | Uji `GET /company/view?id=2&sh-page=2&tab=shareholders` dan `dr-page=2&tab=directors` di Docker. | Tab aktif tetap berada di Pemegang Saham / Dewan Direksi tanpa kembali ke Profil. | **PASS** |
| **TC-15** | **Full Codeception Suite (Docker)** | Eksekusi `docker compose exec -T php ./vendor/bin/codecept run` (11 Functional + 17 Unit). | `OK (28 tests, 111 assertions)` — seluruh test lulus 100%. | **PASS** |

---

## 3. Log Eksekusi Aktual

### A. Log Eksekusi Uji Integrasi Model & Otentikasi CLI
Perintah eksekusi:
```bash
/home/asep/.phpbrew/php/php-8.4.28/bin/php -r "
require 'yii2app/vendor/autoload.php';
require 'yii2app/vendor/yiisoft/yii2/Yii.php';
\$config = require 'yii2app/config/console.php';
new yii\console\Application(\$config);
...
"
```

**Output Log Aktual:**
```text
=== TEST USER AUTHENTICATION ===
Admin user found (ID: 1)
Password validation (admin): PASS
Password validation (wrong): PASS
=== TEST COMPANY CRUD ===
Created company BBCA (ID: 1)
Created profile for BBCA
Created 2 shareholders for BBCA
Created 2 commissioners for BBCA
Created 2 directors for BBCA
=== VERIFY RELATIONS VIA EAGER LOADING ===
Company: [BBCA] PT Bank Central Asia Tbk.
Profile HQ Address: Menara BCA, Grand Indonesia, Jl. M.H. Thamrin No. 1, Jakarta 10310
Shareholders count: 2
Commissioners count: 2
Directors count: 2
=== ALL TESTS PASSED SUCCESSFULLY! ===
```

---

### B. Log Eksekusi Uji Permintaan HTTP (cURL)

#### 1. Uji Rute Daftar Perusahaan (`/index.php?r=company/index`)
```text
HTTP/1.1 200 OK
Host: 127.0.0.1:8080
X-Powered-By: PHP/8.4.28
Content-Type: text/html; charset=UTF-8
<title>Daftar Perusahaan &amp; Emiten</title>
```

#### 2. Uji Rute Master-Detail Tabs (`/index.php?r=company/view&id=1`)
```text
HTTP/1.1 200 OK
Host: 127.0.0.1:8080
X-Powered-By: PHP/8.4.28
Content-Type: text/html; charset=UTF-8
<title>[BBCA] PT Bank Central Asia Tbk.</title>
```

**Verifikasi Struktur Tab Bootstrap 4 yang Dihasilkan:**
```html
<ul id="w4" class="nav-tabs mb-3 font-weight-bold nav" role="tablist">
    <li class="nav-item"><a class="nav-link active" href="#w4-tab0" data-toggle="tab">Profil Perusahaan</a></li>
    <li class="nav-item"><a class="nav-link" href="#w4-tab1" data-toggle="tab">Pemegang Saham (2)</a></li>
    <li class="nav-item"><a class="nav-link" href="#w4-tab2" data-toggle="tab">Dewan Komisaris (2)</a></li>
    <li class="nav-item"><a class="nav-link" href="#w4-tab3" data-toggle="tab">Dewan Direksi (2)</a></li>
</ul>
```

---

### C. Log Eksekusi Codeception v5 & Hybrid IDX Importer (via `phpbrew`)

#### 1. Unit Test REST API Resource (`CompanyResourceTest`)
```text
$ yii2app/tests/bin/codecept run unit models/CompanyResourceTest
Codeception PHP Testing Framework v5.3.4
Unit Tests (2) -----------------------------------------------------------------
✔ CompanyResourceTest: Fields and extra fields (0.02s)
✔ CompanyResourceTest: Links (0.00s)
--------------------------------------------------------------------------------
OK (2 tests, 14 assertions)
```

#### 2. Unit Test Hybrid IDX Importer (`IdxImporterTest`)
```text
$ yii2app/tests/bin/codecept run unit services/IdxImporterTest
Codeception PHP Testing Framework v5.3.4
Unit Tests (3) -----------------------------------------------------------------
✔ IdxImporterTest: Parse native idx sample file and dry run (0.01s)
✔ IdxImporterTest: Parse simplified wrapped json with normalization (0.00s)
✔ IdxImporterTest: Parse csv file (0.00s)
--------------------------------------------------------------------------------
OK (3 tests, 29 assertions)
```

#### 3. Uji Dry-Run Console Command IDX Importer
```text
$ /home/asep/.phpbrew/php/php-8.4.28/bin/php yii2app/yii idx/import-file data/idx-sample.json --dry-run=1
Mengimpor 1 emiten dari /home/asep/Github/asepkcakep/simple-profile/yii2app/data/idx-sample.json [DRY-RUN]...
[DRY-RUN] BBCA - PT Bank Central Asia Tbk. (profile: 1, shareholders: 2, commissioners: 2, directors: 2)
Selesai: 1 berhasil, 0 gagal.
```

#### 4. Full Codeception Test Suite di Docker Compose
```text
$ docker compose exec -T php ./vendor/bin/codecept run
Codeception PHP Testing Framework v5.3.4
Functional Tests (11): CompanyApiCest (5/5), LoginFormCest (6/6) -> PASS
Unit Tests (17): CompanyResourceTest (2/2), IdxImportFormTest (5/5), LoginFormTest (3/3), UserTest (4/4), IdxImporterTest (3/3) -> PASS
------------------------------------------------------------
OK (28 tests, 111 assertions)
```

---

## 4. Panduan Menjalankan Pengujian Secara Mandiri

### 1. Menjalankan Codeception Test Suite (Otomatis via `phpbrew`)
Wrapper [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept) otomatis memilih PHP 8.4 dari `phpbrew` (atau fallback ke `php` di `PATH` saat berjalan di Docker/CI):
```bash
cd yii2app
# Semua suite (pastikan MariaDB aktif untuk test berbasis DB)
./tests/bin/codecept run
# atau via Composer:
composer test

# Unit test khusus API & IDX Importer (bisa jalan tanpa DB)
./tests/bin/codecept run unit models/CompanyResourceTest
./tests/bin/codecept run unit services/IdxImporterTest

# Functional test REST API (membutuhkan MariaDB aktif)
./tests/bin/codecept run functional CompanyApiCest
```

### 2. Menjalankan Pengujian di Docker Compose
```bash
docker compose up -d --build
docker compose exec php ./yii migrate --interactive=0
docker compose exec php ./vendor/bin/codecept run
```

### 3. Menjalankan Server Web & Uji Manual di Browser / cURL
```bash
phpbrew use php-8.4.28
cd yii2app
./yii serve --port=8080
```
Buka browser atau uji endpoint:
- **Halaman Utama**: `http://localhost:8080/`
- **Halaman Login**: `http://localhost:8080/site/login` (Login: `admin` / `admin`)
- **Modul Perusahaan**: `http://localhost:8080/company/index`
- **Detail Emiten**: `http://localhost:8080/company/view?id=1`
- **RESTful API Emiten**: `http://localhost:8080/api/v1/companies` (dengan header `Authorization: Bearer token-admin-1234567890`)
