# Laporan Pengujian Lokal Terstruktur (`docs/laporan-pengujian.md`)
*Proyek: Kedai Kopi Djambu AI E-Service*
*Tanggal Uji: 2026-12-07*

---

## 1. Lingkungan & Cakupan Pengujian
- **Runtime PHP:** PHP 8.2.12 (CLI & `php-cgi.exe` SAPI) dengan ekstensi `PDO`, `pdo_sqlite`, `pdo_mysql`, `json`, `mbstring`, `openssl`.
- **Skrip Uji:** `tests/run_tests.php`
- **Perintah Eksekusi:**
  ```powershell
  C:\xampp\php\php.exe c:\xampp\htdocs\kopsjam\stitch_senior_pm_prd_generator\kedaikopidjambu\tests\run_tests.php
  ```
- **Mode Database Pengujian:** SQLite terisolasi sementara (`DJAMBU_DB_DRIVER=sqlite` dengan `database/schema_sqlite.sql` dan `database/seed_sqlite.sql`). *Catatan: Koneksi MySQL XAMPP (`localhost:3306`) tidak dijalankan pada lingkungan pengujian terisolasi ini; skema dan seed MySQL tersedia di `database/schema.sql` dan `database/seed.sql` untuk impor XAMPP.*

---

## 2. Matriks Hasil Pengujian (11/11 Lulus)

| ID Uji | Cakupan & Layar | Kondisi & Skenario yang Diuji | Hasil Aktual | Status |
|---|---|---|---|---|
| **TC-00-LINT** | Seluruh File PHP | Pemeriksaan sintaks (`php -l`) pada 28 file `.php` di ruang kerja proyek. | 28 file bersih tanpa syntax error. | **LULUS** |
| **TC-01-DB** | Skema & Seed DB | Verifikasi seluruh tabel (`users`, `tables`, `menu_categories`, `menu_items`, `menu_variants`, `orders`, `order_items`, `payments`, `reservations`), jumlah seed (3 user, 8 meja, 5 kategori, 16 menu, 12 varian), dan validasi hash Bcrypt `'password123'` untuk `admin` & `barista`. | Seluruh relasi, jumlah data, dan `password_verify()` valid. | **LULUS** |
| **TC-02-RULES** | Aturan Bisnis Inti | Unit test `get_store_status()` pada jam `20:30`, `01:25`, `01:35` (lewat last order), `08:15` (tutup), sapaan dinamis, dan rumus estimasi waktu tunggu `8 + 2 * active_queue`. | Semua batas waktu & rumus antrean (`active_queue=2`, `est=12m`) akurat. | **LULUS** |
| **TC-03-HOME** | `SCR-01` Beranda | `GET index.php?page=home&table=07&sim_time=20:30`. | HTTP 200, menampilkan `Meja 07`, sapaan `Selamat Malam`, dan token CSRF. | **LULUS** |
| **TC-04-TABLE** | Fallback Meja | QR tidak dikenal (`?table=99`), penolakan API meja `99` (HTTP 404), dan pergantian manual ke `Meja 04` via `api/table_action.php`. | Alert QR invalid tampil, API mengganti konteks meja ke `04`. | **LULUS** |
| **TC-05-CART** | `SCR-02/03/04` | Blokir tambah item habis (#16 `Kentang Goreng Krispi` -> HTTP 409), tambah 2x `Indomie` + varian `+ Telur` (+Rp3.000) dengan kalkulasi server-side. | Subtotal tepat `Rp26.000`, item habis terblokir. | **LULUS** |
| **TC-06-CHECKOUT-QRIS** | `SCR-04/05` | Penolakan checkout saat lewat last order (`01:40` -> HTTP 403), checkout idempoten (`idempotency_key` sama mengembalikan kode order identik), dan simulasi pelunasan QRIS via `api/payment_action.php`. | Order terbuat dan berstatus `received` setelah simulasi QRIS lunas. | **LULUS** |
| **TC-07-KDS-POLL** | `SCR-09/10/06` | Redirect tamu tak terautentikasi ke `login.php` (302), login `barista`, pembatasan role (`barista` ditolak membuat menu baru), transisi status KDS `received -> processing -> ready`, dan verifikasi `api/order_poll.php`. | Polling mengembalikan `order_status=ready` dan `step=3`. | **LULUS** |
| **TC-08-ADMIN-RESV** | `SCR-11/08/08b/12` | Login `admin`, tambah menu baru (`Kopi Klepon Uji`), penolakan reservasi tanggal lampau (`2020-01-01`), pengajuan reservasi valid (`SCR-08b`), dan persetujuan admin (`confirmed`). | Menu tersimpan, tanggal lampau ditolak, reservasi terkonfirmasi. | **LULUS** |
| **TC-09-AI-ENGINE** | `SCR-07` Djambu AI | Kueri budget (`"Kopi segar di bawah 18rb"`), info fasilitas (`"Ada WiFi dan colokan?"`), dan penolakan topik di luar domain (`"Bagaimana prediksi saham kripto besok?"`). | Hanya mengembalikan menu tersedia `<= Rp18.000`, info WiFi akurat, dan topik luar domain ditolak sopan. | **LULUS** |
| **TC-10-CSRF-HUB** | Keamanan & Hub | Penolakan token CSRF tidak valid pada `api/cart_action.php` (HTTP 403) dan akses halaman `index.php?page=prototype`. | Token invalid ditolak (403), Prototype Hub tampil (200). | **LULUS** |

---

## 3. Temuan & Perbaikan Selama Pengujian
- **Temuan 1 (Hash Seed Awal):** Pada dokumen `database_seed.sql.txt` sumber, hash password akun demo berupa string placeholder yang tidak dapat diverifikasi oleh `password_verify()`. **Perbaikan:** Dihasilkan hash Bcrypt asli untuk `'password123'` pada `database/seed.sql` dan `database/seed_sqlite.sql`.
- **Temuan 2 (Redirect setelah Output Header):** Pengujian HTTP `SCR-08` menemukan bahwa `header('Location: ...')` di `modules/customer/reservation.php` dipanggil setelah `includes/header.php` mulai mengirim HTML. **Perbaikan:** Ditambahkan `ob_start()` / `ob_end_flush()` di `index.php` dan `ob_end_clean()` sebelum `header('Location: ...')` pada `modules/customer/reservation.php`.
- **Hasil Akhir:** `11 LULUS, 0 GAGAL` (`exit code 0`).
