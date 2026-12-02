# Catatan Pengembangan (Development Notes)
**Proyek: Simple Profile (Modernisasi Yii 1 ke Yii 2)**

Dokumen ini mencatat secara terperinci keputusan teknis, arsitektur perangkat lunak, struktur modul, dan tahapan implementasi dalam pengembangan aplikasi **Simple Profile** berbasis **Yii 2.0.54** (`yii2app/`).

---

## 1. Latar Belakang & Tujuan Pengembangan

Aplikasi Simple Profile berawal dari Proof-of-Concept (PoC) berbasis Yii 1.1.15 yang berfokus pada pencatatan data ringkas profil emiten Bursa Efek Indonesia (IDX). Tujuan dari fase pengembangan ini adalah:

1. **Modernisasi Arsitektur**: Mengadopsi standar PHP modern (PHP 8.4, namespaces, PSR-4, Composer autoloader).
2. **Peningkatan ORM (ActiveRecord)**: Menggantikan query manual Yii 1 dengan relasi deklaratif `hasOne` dan `hasMany` serta mendukung *eager loading*.
3. **Pembaruan Antarmuka (UI/UX)**: Mengganti tampilan Blueprint CSS dengan Bootstrap 4 interaktif berbasis Tabs.
4. **Keamanan & Otentikasi Terintegrasi**: Mengganti otentikasi hardcoded array menjadi otentikasi basis data dengan enkripsi kata sandi aman (bcrypt).
5. **Standarisasi Skema Basis Data**: Mengonversi tabel dari `MyISAM` ke `InnoDB` dengan charset `utf8mb4` untuk integritas foreign key.

---

## 2. Arsitektur Model & Desain Relasi ActiveRecord

Seluruh model bisnis ditempatkan pada namespace `app\models` dan mewarisi `yii\db\ActiveRecord`.

```mermaid
classDiagram
    direction TB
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

    class User {
        +int id
        +string username
        +string password_hash
        +string auth_key
        +string access_token
        +string email
        +int status
        +int created_at
        +int updated_at
        +validatePassword(string) bool
        +setPassword(string) void
    }

    Company "1" -- "0..1" Profile : hasOne (comp_id)
    Company "1" -- "0..*" Shareholder : hasMany (comp_id)
    Company "1" -- "0..*" Commissioner : hasMany (comp_id)
    Company "1" -- "0..*" Director : hasMany (comp_id)
```

### Transformasi Entitas dari Yii 1 ke Yii 2
- `companies` $\rightarrow$ `app\models\Company` ([`Company.php`](yii2app/models/Company.php))
- `profiles` $\rightarrow$ `app\models\Profile` ([`Profile.php`](yii2app/models/Profile.php))
- `shareholders` $\rightarrow$ `app\models\Shareholder` ([`Shareholder.php`](yii2app/models/Shareholder.php))
- `commisioners` $\rightarrow$ `app\models\Commissioner` ([`Commissioner.php`](yii2app/models/Commissioner.php))
- `directors` $\rightarrow$ `app\models\Director` ([`Director.php`](yii2app/models/Director.php))
- *User Identity* $\rightarrow$ `app\models\User` ([`User.php`](yii2app/models/User.php))

### Strategi Query Eager Loading
Untuk mencegah bottleneck performa query $N+1$, pengambilan data profil dan entitas anak dilakukan dalam satu instruksi query terpadu:
```php
$model = Company::find()
    ->where(['id' => $id])
    ->with(['profile', 'shareholders', 'commissioners', 'directors'])
    ->one();
```

---

## 3. Implementasi Antarmuka Master-Detail (Bootstrap 4 Tabs)

Tampilan detail emiten dirombak total dari tampilan vertikal panjang di Yii 1 menjadi tampilan tabular interaktif di Yii 2:

### Komponen View ([`yii2app/views/company/view.php`](yii2app/views/company/view.php))
1. **Header Card Emiten**: Menampilkan badge kode saham IDX (misal `BBCA`), nama lengkap perusahaan, ID internal, serta navigasi aksi (*Kembali*, *Edit Perusahaan*, *Hapus*).
2. **Interactive Tab Widget (`yii\bootstrap4\Tabs`)**:
   - **Tab 1: Profil Perusahaan (`_profile_tab.php`)**:
     - Memanfaatkan `DetailView` untuk menampilkan alamat, telepon, fax, tahun pendirian, dan afiliasi.
     - Deteksi otomatis protokol link situs web (`http://` / `https://`) yang terbuka di tab baru (`target="_blank"`).
     - *Empty State*: Menampilkan alert informatif dengan tombol `+ Tambah Profil` jika belum ada profil.
   - **Tab 2–4 (`_shareholders_tab.php`, `_commissioners_tab.php`, `_directors_tab.php`)**:
     - `GridView` dibungkus `yii\widgets\Pjax` dengan `yii\bootstrap4\LinkPager`.
     - Setiap `ActiveDataProvider` di [`CompanyController::actionView()`](yii2app/controllers/CompanyController.php) memakai parameter pagination & sorting terisolasi (`sh-page`/`sh-sort`, `cm-page`/`cm-sort`, `dr-page`/`dr-sort`) plus parameter `tab` agar perpindahan halaman tetap berada di tab aktif.

### Branding, Beranda & Tentang
- `Yii::$app->name` disetel ke `'Simple Profile'` pada [`web.php`](yii2app/config/web.php) dan [`test.php`](yii2app/config/test.php).
- Halaman Beranda ([`views/site/index.php`](yii2app/views/site/index.php)) menampilkan ringkasan statistik basis data secara langsung dari `SiteController::actionIndex()`, 3 kartu fitur utama, serta daftar emiten terdaftar.
- Halaman Tentang ([`views/site/about.php`](yii2app/views/site/about.php)) menyajikan profil proyek IDX-Repo, daftar fitur, dan ringkasan teknologi.
- Halaman Contact bawaan template (`site/contact`, `ContactForm`, `ContactFormCest`, `ContactFormTest`) telah dihapus.

### Controller Anak (Sub-Entity Controllers)
Untuk menjaga modularitas kode, setiap entitas anak memiliki controller khusus:
- [`ProfileController.php`](yii2app/controllers/ProfileController.php)
- [`ShareholderController.php`](yii2app/controllers/ShareholderController.php)
- [`CommissionerController.php`](yii2app/controllers/CommissionerController.php)
- [`DirectorController.php`](yii2app/controllers/DirectorController.php)

Setiap aksi pembuatan dan pengeditan entitas anak menerima parameter `$comp_id`, otomatis mengisinya via `hiddenInput`, dan mengalihkan pengguna kembali ke tab emiten terkait (`['company/view', 'id' => $model->comp_id]`).

---

## 4. Sistem Otentikasi & Keamanan (Password Hashing)

### Model `app\models\User`
Otentikasi telah dipindahkan ke basis data melalui tabel `users`:
- **Implementasi Interface**: `yii\web\IdentityInterface`
- **Algoritma Hashing**: Menggunakan `Yii::$app->security->generatePasswordHash($password)` berbasis bcrypt.
- **Validasi Password**: `Yii::$app->security->validatePassword($password, $this->password_hash)`.
- **Fitur Remember Me**: Menggunakan `auth_key` sepanjang 32 karakter acak yang dibuat otomatis via event `beforeSave()`.
- **Dukungan API**: Field `access_token` disiapkan untuk otentikasi Bearer Token RESTful API.
- **Otomatisasi Timestamp**: Menggunakan `yii\behaviors\TimestampBehavior` untuk mengelola `created_at` dan `updated_at`.

---

## 5. Modernisasi Skema Basis Data

File DDL basis data [`db/create-database.sql`](db/create-database.sql) diperbarui dengan ketentuan:
1. **Engine**: Menggunakan `ENGINE=InnoDB` di semua tabel untuk mendukung constraint `FOREIGN KEY ... ON UPDATE CASCADE ON DELETE RESTRICT`.
2. **Karakter Set**: Menggunakan `utf8mb4` untuk kepatuhan standar penyimpanan data modern.
3. **Migration Yii 2**:
   - [`m230101_000000_create_users_table.php`](yii2app/migrations/m230101_000000_create_users_table.php): Membuat tabel `users` beserta seed akun bawaan (`admin` dan `demo`) lengkap dengan `access_token`.
   - [`m261202_000000_widen_company_detail_columns.php`](yii2app/migrations/m261202_000000_widen_company_detail_columns.php): Memperlebar kolom detail emiten agar data asli IDX tidak terpotong:
     - `companies.name` (`100` → `200`), sekaligus menyelaraskan validasi `Company::$code` menjadi `max => 4`
     - `profiles.hq_phone` & `hq_fax` (`40` → `100`), `website` (`100` → `255`), `started_operation` (`char(4)` → `varchar(20)`), `associated_companies` (`100` → `text`)
     - `shareholders.name`, `commisioners.name`, `directors.name` (`100` → `200`)
     - `commisioners.job_desc` (`30` → `100`) & `directors.job_desc` (`40` → `100`)

---

## 6. Konfigurasi Lingkungan Lokal (PHPbrew 8.4)

Untuk mendukung dependensi modern Yii 2 (Yii 2.0.54, Codeception 5, Symfony Mailer 2) di openSUSE Leap 15.6:
1. **PHPbrew Build**:
   ```bash
   sudo zypper install oniguruma-devel libzip-devel
   phpbrew install 8.4 +default +mysql --no-patch
   ```
2. **Koneksi Database TCP**:
   Pada [`yii2app/config/db.php`](yii2app/config/db.php), DSN disetel ke `mysql:host=127.0.0.1;port=3306;dbname=simple_profile` untuk portabilitas koneksi tanpa ketergantungan path socket unix lokal.

---

## 7. Migrasi Test Suite ke Codeception v5

Konfigurasi pengujian di `yii2app/` telah diperbarui agar kompatibel dengan **Codeception 5.3.x** dan **PHP 8.4**:
1. **Skema Konfigurasi Codeception v5**:
   - [`yii2app/codeception.yml`](yii2app/codeception.yml): Mengganti `paths.log` menjadi `paths.output` dan `paths.helpers` menjadi `paths.support`, serta menambahkan `paths.envs`.
   - [`unit.suite.yml`](yii2app/tests/unit.suite.yml) & [`functional.suite.yml`](yii2app/tests/functional.suite.yml): Mengganti `class_name` menjadi `actor`.
2. **Pembaruan Assertion & Helper Test**:
   - Menghapus ketergantungan fungsi global `expect_that()`/`expect_not()`/`expect()` (yang dihapus di Codeception v5) pada `ContactFormTest`, `LoginFormTest`, dan `UserTest`, digantikan dengan assertion standar PHPUnit (`$this->assertTrue()`, `$this->assertNotNull()`, dll.).
   - Mengubah `$I->amOnPage(['site/contact'])` menjadi `$I->amOnRoute('site/contact')` pada [`ContactFormCest.php`](yii2app/tests/functional/ContactFormCest.php) agar sesuai tipe parameter `string` di Codeception v5.
3. **Penyelarasan Data User & Database Test**:
   - [`yii2app/config/test_db.php`](yii2app/config/test_db.php) mendukung override via env (`TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_NAME`) dengan fallback ke `simple_profile`.
   - [`UserTest.php`](yii2app/tests/unit/models/UserTest.php) dan [`LoginFormCest.php`](yii2app/tests/functional/LoginFormCest.php) diselaraskan dengan seed akun database (`id = 1`, `access_token`, dan `auth_key`).
   - Wrapper [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept) dan skrip Composer (`composer test`, `composer test:unit`, `composer test:functional`) otomatis mendeteksi PHP 8.4 dari `phpbrew` (atau fallback ke `php` di `PATH` untuk Docker/CI).
   - Daftar item perbaikan lanjutan dicatat pada [`TODO.md`](TODO.md).

---

## 8. Arsitektur RESTful API v1 (`/api/v1/companies`)

Untuk konsumsi data pihak ketiga secara stateless, aplikasi menyediakan modul API berversi di bawah `yii2app/modules/api/`:
1. **Struktur Modul**:
   - [`yii2app/modules/api/Module.php`](yii2app/modules/api/Module.php): Modul root `api` yang mendaftarkan sub-modul `v1`.
   - [`yii2app/modules/api/v1/Module.php`](yii2app/modules/api/v1/Module.php): Menonaktifkan sesi web (`enableSession = false`, `loginUrl = null`) agar permintaan tak terotentikasi mengembalikan HTTP `401` JSON (bukan redirect HTML).
2. **Resource Serialization & HATEOAS**:
   - [`CompanyResource.php`](yii2app/modules/api/v1/models/CompanyResource.php) mewarisi `Company` dan mengimplementasikan `yii\web\Linkable`.
   - Mendefinisikan `fields()` (`id`, `code`, `name`), `extraFields()` (`profile`, `shareholders`, `commissioners`, `directors`), serta `_links` (`self`, `byCode`, `profile`, `shareholders`, `commissioners`, `directors`, `collection`).
3. **Controller & Keamanan**:
   - [`BaseApiController.php`](yii2app/modules/api/v1/controllers/BaseApiController.php): Mengatur `ContentNegotiator` (JSON default & XML), `Cors` filter (dijalankan sebelum authenticator agar preflight `OPTIONS` lolos), `HttpBearerAuth` (memanfaatkan `User::findIdentityByAccessToken()`), dan `Serializer` dengan `collectionEnvelope => 'items'`.
   - [`CompanyController.php`](yii2app/modules/api/v1/controllers/CompanyController.php): Menyediakan CRUD penuh, pencarian (`?q=`, `?code=`, `?name=`), pagination (`?page=`, `?per-page=`), sorting (`?sort=`), eager loading otomatis untuk `?expand=...`, lookup kode ticker (`GET /api/v1/companies/code/{code}`), serta sub-resource (`profile`, `shareholders`, `commissioners`, `directors`).
4. **Routing & Error Handling**:
   - [`web.php`](yii2app/config/web.php) dan [`test.php`](yii2app/config/test.php) mengaktifkan `urlManager` dengan `yii\rest\UrlRule`, menambahkan `yii\web\JsonParser`, serta hook `on beforeRequest` untuk memastikan seluruh error pada path `api/*` dikembalikan sebagai JSON.

---

## 9. Arsitektur Hybrid CLI Importer Emiten IDX

Untuk mengimpor data emiten IDX secara andal meski situs `idx.co.id` dilindungi Cloudflare/WAF:
1. **Service Layer ([`yii2app/services/IdxImporter.php`](yii2app/services/IdxImporter.php))**:
   - **Parser Multi-Format**: Mendukung JSON native IDX (`GetCompanyProfilesDetail`), JSON sederhana (object/list/wrapper), dan CSV ber-header fleksibel.
   - **Normalisasi**: Mengekstrak tahun 4 digit dari `TanggalPencatatan`, menggabungkan `AnakPerusahaan` ke `associated_companies`, menambahkan suffix `(Independen)` untuk komisaris independen, memotong string sesuai batas kolom, serta clamping persentase saham `0.00–100.00`.
   - **Transactional Upsert**: Setiap emiten disimpan dalam transaksi DB (`beginTransaction()`/`commit()`/`rollBack()`), melakukan upsert `Company` dan `Profile`, serta sinkronisasi entitas anak hanya bila key-nya tersedia di payload.
   - **Deteksi WAF**: Pada mode HTTP (`fetchCompanyDetail()`), respon HTTP 403/503 atau HTML Cloudflare dideteksi dan menghasilkan pesan error yang mengarahkan ke mode file lokal.
2. **Console Controller ([`yii2app/commands/IdxController.php`](yii2app/commands/IdxController.php))**:
   - `./yii idx/import-file <path> [--dry-run=1]`
   - `./yii idx/sync <codes> [--delay=1000] [--base-url=...] [--timeout=20] [--dry-run=1]`
3. **Web UI Controller & Form ([`IdxImportController.php`](yii2app/controllers/IdxImportController.php), [`IdxImportForm.php`](yii2app/models/IdxImportForm.php))**:
   - Dilindungi `AccessControl` (hanya user login) dan validasi CSRF.
   - Mendukung tab **Upload File (JSON/CSV)** (maks. 5 MB) dan tab **Sync via HTTP** (maks. 10 kode per request web) dengan opsi *dry-run* serta tabel ringkasan hasil.
4. **Sample Data Real IDX ([`data/`](data/))**:
   - Berisi 5 file JSON detail real dari IDX: `BBCA`, `BBNI`, `BBRI`, `BBTN`, dan `BMRI`.

---

## 10. Containerisasi Docker Compose

Untuk menyamakan lingkungan development dan testing tanpa instalasi manual di host:
- [`docker-compose.yml`](docker-compose.yml): Menjalankan service `php` (PHP 8.4 + Apache + `mod_rewrite` + `pdo_mysql` + `gd` FreeType + `zip` + `intl` + `opcache`) dan `mariadb` (MariaDB 10.11 dengan inisialisasi otomatis `db/create-database.sql` dan healthcheck).
- [`docker/php/Dockerfile`](docker/php/Dockerfile): Mengatur `APACHE_DOCUMENT_ROOT=/var/www/html/web` dan memasang Composer 2.
- [`.env.example`](.env.example): Template konfigurasi port, environment Yii, dan kredensial database.
