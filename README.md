# Simple Profile - Implementasi & Modernisasi Yii 2

Aplikasi **Simple Profile** merupakan sistem manajemen profil perusahaan dan emiten terdaftar di Bursa Efek Indonesia (IDX). Dokumen ini berfokus pada arsitektur, implementasi teknis, dan rencana pengembangan aplikasi berbasis **Yii 2** (`yii2app/`), yang dikembangkan sebagai modernisasi dari versi Proof-of-Concept (PoC) berbasis Yii 1.

> [!NOTE]
> - Untuk dokumentasi lengkap mengenai versi PoC Yii 1, silakan merujuk ke **[README-Yii1.md](README-Yii1.md)**.
> - Untuk catatan rinci keputusan teknis & arsitektur, lihat **[DEVELOPMENT.md](DEVELOPMENT.md)**.
> - Untuk laporan pengujian fungsional & verifikasi endpoint, lihat **[TESTING.md](TESTING.md)**.
> - Untuk daftar tugas, perbaikan teknis, dan rencana lanjutan, lihat **[TODO.md](TODO.md)**.

---

## Daftar Isi
1. [Latar Belakang & Rujukan dari Yii 1](#1-latar-belakang--rujukan-dari-yii-1)
2. [Perbandingan Arsitektur: Yii 1 vs Yii 2](#2-perbandingan-arsitektur-yii-1-vs-yii-2)
3. [Struktur Direktori Aplikasi Yii 2 (`yii2app/`)](#3-struktur-direktori-aplikasi-yii-2-yii2app)
4. [Konfigurasi & Dependensi Modern](#4-konfigurasi--dependensi-modern)
5. [Desain Pemetaan & Porting Model (ActiveRecord)](#5-desain-pemetaan--porting-model-activerecord)
6. [Alur Master-Detail Emiten di Yii 2](#6-alur-master-detail-emiten-di-yii-2)
7. [Panduan Instalasi & Menjalankan Aplikasi](#7-panduan-instalasi--menjalankan-aplikasi)
8. [Pengujian Otomatis (Testing)](#8-pengujian-otomatis-testing)
9. [RESTful API (`/api/v1/companies`)](#9-restful-api-apiv1companies)
10. [Hybrid Importer Emiten IDX (Web UI & CLI)](#10-hybrid-importer-emiten-idx-web-ui--cli)
11. [Roadmap Pengembangan](#11-roadmap-pengembangan)

---

## 1. Latar Belakang & Rujukan dari Yii 1

Pada versi awal (PoC), aplikasi dibangun menggunakan Yii 1.1.15 yang terletak di direktori `www/` dengan framework ter-bundle lokal di `framework/`. Meskipun telah berhasil mengimplementasikan alur master-detail profil emiten beserta data anak (pemegang saham, komisaris, direksi), versi tersebut memiliki batasan:
- Tidak memiliki manajemen dependensi otomatis (belum menggunakan Composer).
- Masih menggunakan UI Blueprint CSS klasik.
- Menggunakan query manual di view karena ketiadaan relasi deklaratif ActiveRecord.
- Skema tabel lama masih berbasis engine MyISAM.

Aplikasi versi **Yii 2** (`yii2app/`) dibangun untuk memodernisasi fondasi tersebut dengan mengadopsi standar PHP modern (PSR-4, namespaces, Composer), arsitektur modular, komponen keamanan bawaan, dan Bootstrap 4.

Rujukan komprehensif implementasi lama: **[README-Yii1.md](README-Yii1.md)**.

---

## 2. Perbandingan Arsitektur: Yii 1 vs Yii 2

| Aspek | Implementasi Yii 1 (`www/`) | Modernisasi Yii 2 (`yii2app/`) | Peningkatan & Alasan |
| :--- | :--- | :--- | :--- |
| **Framework Base** | Yii 1.1.15 (bundled di `framework/`) | Yii 2.0.48+ via Composer | Kemudahan update dependensi & patch keamanan. |
| **Dukungan PHP** | PHP 5.4 - 7.4 (tanpa namespace) | PHP 7.4 / 8.0+ (PSR-4 compliant) | Ekosistem modern dan performa tinggi. |
| **Manajemen Paket** | Manual copy file | Composer (`composer.json`, `composer.lock`) | Standar dependensi modern. |
| **ORM / Query** | `CActiveRecord` & `CDbCriteria` | `yii\db\ActiveRecord` & `yii\db\ActiveQuery` | Relasi deklaratif `hasOne`/`hasMany` & eager loading. |
| **UI & Layout** | Blueprint CSS framework (custom) | Bootstrap 4 (`yii2-bootstrap4`) | Desain responsif, mobile-friendly, dan bersih. |
| **Email Component** | SwiftMailer (deprecated) | Symfony Mailer (`yii2-symfonymailer`) | Kompatibilitas jangka panjang. |
| **Otentikasi** | In-memory array (`UserIdentity.php`) | `app\models\User` + interface `IdentityInterface` | Siap integrasi DB & RBAC. |
| **Keamanan** | MD5 / plaintext password | `Yii::$app->security` (bcrypt/Argon2) | Standar keamanan industri. |

---

## 3. Struktur Direktori Aplikasi Yii 2 (`yii2app/`)

Aplikasi Yii 2 menggunakan struktur **Yii 2 Basic Project Template**:

```text
yii2app/
├── assets/             # Definisi bundle aset (AppAsset.php, Bootstrap, jQuery)
├── commands/           # Console controllers (HelloController, IdxController)
├── config/             # Konfigurasi aplikasi
│   ├── web.php         # Konfigurasi web application, urlManager REST & modul API
│   ├── console.php     # Konfigurasi console application
│   ├── db.php          # Konfigurasi koneksi DB berbasis env var (utf8mb4)
│   ├── params.php      # Parameter global aplikasi
│   └── test*.php       # Konfigurasi lingkungan testing Codeception
├── controllers/        # Web Controllers (Site, Company, Profile, Shareholder, Commissioner, Director, IdxImport)
├── mail/               # Layout & view template untuk pengiriman email
├── migrations/         # Database migrations (users idempotent & pelebaran kolom emiten IDX)
├── models/             # ActiveRecord models & form models (LoginForm, IdxImportForm, dll.)
├── modules/            # Modul berversi
│   └── api/            # Modul RESTful API (/api/v1/companies)
├── runtime/            # Log aplikasi, cache file, debug runtime
├── services/           # Business & integration services (IdxImporter.php)
├── tests/              # Test suite Codeception v5 (unit, functional, bin/codecept wrapper)
├── vagrant/            # Skrip provisioning Vagrant / VM
├── views/              # Template tampilan web (layouts, site, company tabs + Pjax, idx-import, dll.)
├── web/                # Webroot publik (index.php, .htaccess, CSS, favicon)
├── widgets/            # Widget kustom antarmuka (Alert.php)
├── composer.json       # Definisi dependensi & skrip Composer (`composer test`)
├── docker-compose.yml  # Definisi container Docker bawaan template
├── requirements.php    # Skrip pemeriksa kompatibilitas server PHP
└── yii                 # CLI executable Yii 2
```

---

## 4. Konfigurasi & Dependensi Modern

### A. Dependensi Utama (`yii2app/composer.json`)
- **PHP**: `^7.4 || ^8.0`
- **yiisoft/yii2**: `^2.0.48`
- **yiisoft/yii2-bootstrap4**: `^2.0`
- **yiisoft/yii2-symfonymailer**: `^2.0.3`
- **Testing & Dev**: `codeception/codeception: ^5.0`, `yiisoft/yii2-gii: ^2.2`, `yiisoft/yii2-debug: ^2.1`.

### B. Konfigurasi Database (`yii2app/config/db.php`)
Menghubungkan ke basis data `simple_profile` dengan dukungan environment variables (kompatibel untuk lokal maupun Docker Compose):
```php
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'simple_profile';
$dbUser = getenv('DB_USER') ?: 'sp';
$dbPass = getenv('DB_PASS') ?: 'sp';

return [
    'class' => 'yii\db\Connection',
    'dsn' => "mysql:host={$dbHost};port={$dbPort};dbname={$dbName}",
    'username' => $dbUser,
    'password' => $dbPass,
    'charset' => 'utf8mb4',
];
```

---

## 5. Desain Pemetaan & Porting Model (ActiveRecord)

Berdasarkan analisis implementasi Yii 1 pada [README-Yii1.md](README-Yii1.md), model-model di Yii 2 ditransformasikan dengan konvensi PSR-4 dan PascalCase singular:

```mermaid
classDiagram
    direction LR
    class Company {
        +int id
        +string code
        +string name
        +getProfile() ActiveQuery
        +getShareholders() ActiveQuery
        +getCommissioners() ActiveQuery
        +getDirectors() ActiveQuery
    }

    class Profile {
        +int id
        +int comp_id
        +string hq_address
        +string hq_phone
        +string hq_fax
        +string website
        +string started_operation
        +string associated_companies
        +getCompany() ActiveQuery
    }

    class Shareholder {
        +int id
        +int comp_id
        +string name
        +float shares
        +getCompany() ActiveQuery
    }

    class Commissioner {
        +int id
        +int comp_id
        +string name
        +string job_desc
        +getCompany() ActiveQuery
    }

    class Director {
        +int id
        +int comp_id
        +string name
        +string job_desc
        +getCompany() ActiveQuery
    }

    Company "1" -- "0..1" Profile : hasOne
    Company "1" -- "0..*" Shareholder : hasMany
    Company "1" -- "0..*" Commissioner : hasMany
    Company "1" -- "0..*" Director : hasMany
```

### Implementasi Relasi Deklaratif di `app\models\Company`
Berbeda dengan Yii 1 yang method `relations()`-nya kosong, di Yii 2 setiap relasi didefinisikan secara ekspresif:

```php
namespace app\models;

use yii\db\ActiveRecord;

class Company extends ActiveRecord
{
    public static function tableName()
    {
        return 'companies';
    }

    public function rules()
    {
        return [
            [['code', 'name'], 'required'],
            [['code'], 'string', 'max' => 4],
            [['name'], 'string', 'max' => 200],
            [['code'], 'unique'],
        ];
    }

    public function getProfile()
    {
        return $this->hasOne(Profile::class, ['comp_id' => 'id']);
    }

    public function getShareholders()
    {
        return $this->hasMany(Shareholder::class, ['comp_id' => 'id']);
    }

    public function getCommissioners()
    {
        return $this->hasMany(Commissioner::class, ['comp_id' => 'id']);
    }

    public function getDirectors()
    {
        return $this->hasMany(Director::class, ['comp_id' => 'id']);
    }
}
```

---

## 6. Alur Master-Detail Emiten di Yii 2

Pada implementasi Yii 2, alur master-detail ditingkatkan dengan pemanfaatan **Eager Loading** untuk menghindari masalah query $N+1$:

### Action di Controller (`CompanyController::actionView`)
```php
public function actionView($id)
{
    // Eager loading seluruh relasi terkait sekaligus dalam 1 batch query
    $model = Company::find()
        ->where(['id' => $id])
        ->with(['profile', 'shareholders', 'commissioners', 'directors'])
        ->one();

    if ($model === null) {
        throw new \yii\web\NotFoundHttpException('Perusahaan tidak ditemukan.');
    }

    return $this->render('view', [
        'model' => $model,
    ]);
}
```

### View (`views/company/view.php`)
Di Yii 2, tampilan menggunakan komponen bawaan yang lebih kaya:
- **`yii\widgets\DetailView`**: Untuk data perusahaan dan profil.
- **`yii\grid\GridView` + `yii\widgets\Pjax` + `yii\bootstrap4\LinkPager`**: Untuk data daftar pemegang saham, dewan komisaris, dan dewan direksi, dengan parameter pagination & sorting terisolasi per tab (`sh-page`/`sh-sort`, `cm-page`/`cm-sort`, `dr-page`/`dr-sort`) sehingga perpindahan halaman tetap berada di tab aktif tanpa reload seluruh halaman.
- **Bootstrap 4 Tabs / Cards**: Mengorganisir data anak menjadi tab terpisah ("Profil Perusahaan", "Pemegang Saham", "Dewan Komisaris", "Dewan Direksi") agar antarmuka lebih rapi dan informatif dibandingkan tampilan linear vertikal Yii 1.
- **Beranda & Tentang**: Halaman beranda (`/`) menampilkan ringkasan statistik langsung dari database (jumlah emiten, profil, pemegang saham, komisaris & direksi), kartu fitur utama, serta daftar akses cepat emiten; halaman Tentang (`/site/about`) menyajikan profil proyek dan stack teknologi; halaman Contact bawaan template telah dihapus.

---

## 7. Panduan Instalasi & Menjalankan Aplikasi

### A. Prasyarat Sistem
- PHP 8.4+ (diperlukan oleh dependensi Composer saat ini; gunakan `phpbrew` bila PHP bawaan sistem versi lebih lama)
- Composer 2.x
- MySQL / MariaDB Server

### B. Langkah Instalasi Dependensi
Masuk ke direktori `yii2app/` dan jalankan composer:
```bash
cd yii2app
composer install
```

### C. Konfigurasi Basis Data & Migrasi
1. Pastikan database `simple_profile` sudah diinisialisasi menggunakan [`db/create-database.sql`](db/create-database.sql) (sudah menggunakan engine `InnoDB` & `utf8mb4`).
2. Jalankan migrasi Yii 2 untuk tabel `users` dan pelebaran kolom detail emiten IDX:
   ```bash
   cd yii2app
   ./yii migrate
   ```
3. Sesuaikan akun database melalui environment variables (`.env`) atau [`yii2app/config/db.php`](yii2app/config/db.php).

### D. Menjalankan Server Pengembangan

Tersedia beberapa cara untuk menjalankan aplikasi:

**1. Menggunakan CLI bawaan Yii:**
```bash
cd yii2app
./yii serve --port=8080
```

**2. Menggunakan Built-in PHP Server:**
```bash
php -S localhost:8080 -t yii2app/web
```

**3. Menggunakan Docker Compose (PHP 8.4 + MariaDB):**
```bash
# Opsional: salin .env.example menjadi .env untuk menyesuaikan kredensial/port
cp .env.example .env

# Jalankan container PHP 8.4 (Apache + GD + pdo_mysql) dan MariaDB 10.11
docker compose up -d --build

# Jalankan test Codeception di dalam container
docker compose exec php ./vendor/bin/codecept run
```

Akses aplikasi pada peramban melalui alamat: `http://localhost:8080`.

---

## 8. Pengujian Otomatis (Testing)

Aplikasi Yii 2 terintegrasi dengan framework pengujian **Codeception v5** (pastikan service MariaDB aktif). Wrapper [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept) otomatis mendeteksi dan menggunakan PHP 8.4 dari `phpbrew` (atau fallback ke `php` di `PATH` saat berjalan di Docker/CI):

```bash
cd yii2app
# Menjalankan seluruh unit test dan functional test (otomatis via phpbrew)
./tests/bin/codecept run
# atau via Composer script:
composer test

# Menjalankan unit test saja
./tests/bin/codecept run unit

# Menjalankan functional test
./tests/bin/codecept run functional

# Build ulang actor classes bila konfigurasi suite berubah
./tests/bin/codecept build
```

> [!NOTE]
> `ContactFormCest` membutuhkan ekstensi PHP `gd` (dengan FreeType) atau `imagick` untuk merender widget Captcha.

---

## 9. RESTful API (`/api/v1/companies`)

Aplikasi menyediakan endpoint RESTful API berversi untuk konsumsi data emiten oleh pihak ketiga dengan otentikasi **HTTP Bearer Token** menggunakan kolom `users.access_token`.

### Otentikasi
Sertakan header berikut pada setiap permintaan:
```http
Authorization: Bearer <access_token>
Accept: application/json
```
Token bawaan hasil migrasi (`m230101_000000_create_users_table`): `token-admin-1234567890` (`admin`) dan `token-demo-1234567890` (`demo`).

### Daftar Endpoint

| Method | Endpoint | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/api/v1/companies` | Daftar emiten (mendukung `?q=`, `?code=`, `?name=`, `?sort=`, `?page=`, `?per-page=`, `?expand=`) |
| `POST` | `/api/v1/companies` | Membuat data emiten baru (`code`, `name`) |
| `GET` | `/api/v1/companies/{id}` | Detail emiten berdasarkan ID (mendukung `?expand=profile,shareholders,commissioners,directors`) |
| `PUT` / `PATCH` | `/api/v1/companies/{id}` | Memperbarui data emiten |
| `DELETE` | `/api/v1/companies/{id}` | Menghapus data emiten |
| `GET` | `/api/v1/companies/code/{code}` | Detail emiten berdasarkan kode ticker (mis. `BBCA`) |
| `GET` | `/api/v1/companies/{id}/profile` | Profil perusahaan emiten |
| `GET` | `/api/v1/companies/{id}/shareholders` | Daftar pemegang saham emiten |
| `GET` | `/api/v1/companies/{id}/commissioners` | Daftar dewan komisaris emiten |
| `GET` | `/api/v1/companies/{id}/directors` | Daftar dewan direksi emiten |

### Format Respon & Header
- **Envelope koleksi**: Endpoint daftar (`GET /api/v1/companies` dan sub-resource koleksi) mengembalikan objek `{ "items": [...], "_links": {...}, "_meta": { "totalCount", "pageCount", "currentPage", "perPage" } }`.
- **HATEOAS (`_links`)**: Setiap entitas emiten menyertakan tautan `self`, `byCode`, `profile`, `shareholders`, `commissioners`, `directors`, dan `collection`.
- **CORS & Pagination Headers**: Mendukung preflight `OPTIONS` serta mengekspos header `X-Pagination-Current-Page`, `X-Pagination-Page-Count`, `X-Pagination-Per-Page`, dan `X-Pagination-Total-Count`.
- **Error JSON**: Seluruh error (`401`, `404`, `422`, `500`) pada path `/api/*` otomatis diformat dalam JSON.

### Contoh Penggunaan (cURL)
```bash
# 1. Daftar emiten dengan pencarian, sorting, pagination, dan ekspansi relasi
curl -H "Authorization: Bearer token-admin-1234567890" \
     -H "Accept: application/json" \
     "http://localhost:8080/api/v1/companies?q=BCA&sort=code&page=1&per-page=20&expand=profile,shareholders"

# 2. Detail emiten berdasarkan kode ticker
curl -H "Authorization: Bearer token-admin-1234567890" \
     -H "Accept: application/json" \
     "http://localhost:8080/api/v1/companies/code/BBCA?expand=profile,shareholders,commissioners,directors"

# 3. Tambah emiten baru (POST)
curl -X POST \
     -H "Authorization: Bearer token-admin-1234567890" \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"code":"BBRI","name":"PT Bank Rakyat Indonesia (Persero) Tbk."}' \
     "http://localhost:8080/api/v1/companies"

# 4. Perbarui sebagian data emiten (PATCH)
curl -X PATCH \
     -H "Authorization: Bearer token-admin-1234567890" \
     -H "Content-Type: application/json" \
     -d '{"name":"PT Bank Central Asia Tbk"}' \
     "http://localhost:8080/api/v1/companies/1"
```

---

## 10. Hybrid Importer Emiten IDX (Web UI & CLI)

Untuk mengisi atau memperbarui data emiten secara otomatis dan transaksional ke 5 tabel (`companies`, `profiles`, `shareholders`, `commisioners`, `directors`), tersedia dua antarmuka yang sama-sama menggunakan service [`IdxImporter`](yii2app/services/IdxImporter.php):
- **Web UI (`/idx-import/index`)**: Halaman **Import IDX** berbasis Bootstrap 4 Tabs (dilindungi `AccessControl` untuk pengguna yang sudah login), menyediakan tab **Upload File (JSON / CSV)** (maks. 5 MB) dan **Sync via HTTP** (maks. 10 kode per request web) lengkap dengan checkbox *Dry-Run* dan tabel ringkasan hasil.
- **Console CLI (`./yii idx/...`)**: Controller [`IdxController`](yii2app/commands/IdxController.php) untuk impor lokal maupun sinkronisasi massal.

### Format Input yang Didukung
| Format | Keterangan |
| :--- | :--- |
| **Native IDX JSON** | Payload `GetCompanyProfilesDetail` (`Profiles`, `PemegangSaham`, `Komisaris`, `Direktur`, `AnakPerusahaan`), sampel real IDX tersedia di direktori [`data/`](data/) (`BBCA`, `BBNI`, `BBRI`, `BBTN`, `BMRI`) |
| **Simplified JSON** | Single object, list, atau wrapper (`items`, `data`, `companies`, `Results`) dengan key `code`, `name`, `profile`, `shareholders`, `commissioners`, `directors` |
| **CSV** | Daftar emiten dengan header fleksibel (ID/EN), mis. `Kode Emiten`, `Nama Emiten`, `Alamat`, `Telepon`, `Fax`, `Website`, `Tahun Operasi`, `Anak Perusahaan` |

### Opsi CLI & Contoh Penggunaan
1. **Jalankan migration pelebaran kolom** (agar data asli IDX tidak terpotong):
   ```bash
   cd yii2app
   ./yii migrate
   ```
2. **Mode Import File Lokal (JSON/CSV)** — direkomendasikan bila `idx.co.id` memblokir request HTTP CLI dengan Cloudflare:
   ```bash
   # Simulasi (dry-run) tanpa menulis ke database
   ./yii idx/import-file ../data/idx-BBCA-20261202-1400.json --dry-run=1

   # Import & upsert ke database
   ./yii idx/import-file ../data/idx-BBCA-20261202-1400.json
   ```
3. **Mode HTTP Sync per Kode Emiten** (mendukung `--delay` ms, `--timeout` detik, `--base-url` untuk proxy/mirror, dan `--dry-run=1`):
   ```bash
   ./yii idx/sync BBCA,BBRI,TLKM --delay=1500 --dry-run=1
   ./yii idx/sync BBCA,BBRI,TLKM --delay=1500
   ```
4. **Menjalankan via Web UI (Docker Compose)**:
   - Login di `http://localhost:8080/site/login` (`admin` / `admin`), lalu buka menu **Import IDX** (`http://localhost:8080/idx-import/index`) dan unggah file dari folder [`data/`](data/).

---

## 11. Roadmap Pengembangan

- [x] Evaluasi dan dokumentasi perbandingan arsitektur Yii 1 ([README-Yii1.md](README-Yii1.md)).
- [x] Pembaruan dependensi modern Yii 2 (Yii 2.0.54, Symfony Mailer, Bootstrap 4).
- [x] Porting lengkap model ActiveRecord Yii 2 (`Company`, `Profile`, `Shareholder`, `Commissioner`, `Director`).
- [x] Implementasi UI Master-Detail interaktif berbasis Bootstrap 4 Tabs + Pjax pagination terisolasi per tab.
- [x] Pembaruan branding & halaman Beranda (statistik DB langsung), Tentang, serta penghapusan halaman Contact bawaan.
- [x] Integrasi otentikasi pengguna berbasis basis data dengan hashing password.
- [x] Penyusunan catatan arsitektur & pengembangan komprehensif ([DEVELOPMENT.md](DEVELOPMENT.md)).
- [x] Verifikasi penuh seluruh test suite Codeception v5 (28 tests, 111 assertions) + wrapper otomatis `phpbrew` ([`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept)) ([TESTING.md](TESTING.md)).
- [x] Containerisasi lokal Docker Compose (PHP 8.4 + Apache + GD + MariaDB 10.11).
- [x] Penyediaan RESTful API endpoint (`/api/v1/companies`) untuk konsumsi data pihak ketiga.
- [x] Hybrid Importer IDX (Web UI `/idx-import` & CLI `./yii idx/...`), migration pelebaran kolom, dan sample data real 5 bank IDX ([`data/`](data/)).
- [ ] Pengumpulan & penyajian data indeks emiten Bursa Efek Indonesia:
  - Data emiten konstituen **IDX30**.
  - Data emiten konstituen **IDX45**.
  - Data emiten konstituen **IDX80**.
