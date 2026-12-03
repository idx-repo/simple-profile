# TODO - Simple Profile

Daftar pekerjaan, perbaikan teknis, dan roadmap pengembangan untuk aplikasi **Simple Profile** (`yii2app/`).

---

## 1. Keamanan & Validasi Data (Prioritas Tinggi)
- [ ] **Tambahkan `AccessControl` pada Controller Bisnis**
  Saat ini controller hanya memiliki `VerbFilter` sehingga pengguna tamu (*guest*) dapat mengakses aksi `create`, `update`, dan `delete` pada:
  - `yii2app/controllers/CompanyController.php`
  - `yii2app/controllers/ProfileController.php`
  - `yii2app/controllers/ShareholderController.php`
  - `yii2app/controllers/CommissionerController.php`
  - `yii2app/controllers/DirectorController.php`
- [x] **Selaraskan Validasi Panjang `Company::$code`**
  Di `yii2app/models/Company.php`, rule `code` sudah diselaraskan ke `'max' => 4` agar cocok dengan skema tabel `companies` (`char(4)`), serta ditambahkan migration `m261202_000000_widen_company_detail_columns` untuk memperlebar kolom detail emiten IDX.

---

## 2. Pengujian & Environment (Codeception / PHP 8.4)
- [x] **Verifikasi Penuh Test Suite dengan MariaDB Aktif**
  Seluruh 28 test (11 Functional + 17 Unit, 111 assertions) termasuk `CompanyApiCest`, `LoginFormCest`, `LoginFormTest`, `UserTest`, `CompanyResourceTest`, `IdxImportFormTest`, dan `IdxImporterTest` telah diverifikasi lulus 100% via Docker Compose (`docker compose exec -T php ./vendor/bin/codecept run`).
- [x] **Penghapusan `ContactFormCest` (Halaman Contact Dihapus)**
  Halaman kontak bawaan template (`site/contact`, `ContactForm`, `ContactFormCest`, `ContactFormTest`) telah dihapus dari aplikasi sehingga tidak ada lagi ketergantungan Captcha pada test suite.
- [ ] **Tambahkan Unit & Functional Test untuk Modul Emiten**
  Buat test coverage untuk `Company`, `CompanySearch`, `Profile`, `Shareholder`, `Commissioner`, dan `Director` (CRUD, relasi ActiveRecord, dan validasi).
- [ ] **Pisahkan Database Testing**
  Konfigurasikan database khusus testing (mis. `simple_profile_test`) beserta hak akses user di `db/create-user.sql` dan `yii2app/config/test_db.php` agar pengujian tidak menyentuh database development (`simple_profile`).

---

## 3. Roadmap Fitur (dari `README.md`)
- [ ] **Data Indeks Emiten Bursa Efek Indonesia (IDX)**
  - Pengumpulan & penyajian data emiten konstituen **IDX30**.
  - Pengumpulan & penyajian data emiten konstituen **IDX45**.
  - Pengumpulan & penyajian data emiten konstituen **IDX80**.
- [x] **RESTful API (`/api/v1/companies`)**
  Penyediaan endpoint API untuk konsumsi data pihak ketiga (memanfaatkan `User::$access_token` yang sudah disiapkan untuk Bearer Token auth).

---

## 4. Catatan Legacy (`www/` - Yii 1)
- Di direktori `www/protected/models/` masih terdapat komentar `@todo` bawaan generator Gii (`companies.php`, `profiles.php`, `shareholders.php`, `commisioners.php`, `directors.php`). Karena pengembangan aktif sudah berpindah ke `yii2app/`, item tersebut bersifat arsip/opsional.
