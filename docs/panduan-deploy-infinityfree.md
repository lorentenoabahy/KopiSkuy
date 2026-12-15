# Panduan Integrasi InfinityFree (`kedaikopidjambu.free.je`) & GitHub (`KopiSkuy`)

Proyek **Kedai Kopi Djambu AI E-Service** sudah terintegrasi antara:
- **Domain Produksi:** `https://kedaikopidjambu.free.je`
- **Google Gemini AI API:** `api/ai_query.php` (menggunakan `GEMINI_API_KEY` dari `config/secrets.php`)
- **Repositori GitHub:** `https://github.com/lorentenoabahy/KopiSkuy.git`

---

## Langkah 1: Buat Database & Impor SQL di InfinityFree
1. Login ke **InfinityFree Client Area** → buka Control Panel domain **`kedaikopidjambu.free.je`**.
2. Buka menu **MySQL Databases**, buat database baru (misal `kedaikopidjambu`), lalu catat 4 nilai berikut:
   - **MySQL Hostname** (contoh: `sql305.infinityfree.com`)
   - **MySQL Database Name** (contoh: `if0_38XXXXXX_kedaikopidjambu`)
   - **MySQL Username** (contoh: `if0_38XXXXXX`)
   - **MySQL Password** (password akun hosting InfinityFree Anda)
3. Klik **phpMyAdmin** pada database tersebut → tab **Import** → unggah file `database/infinityfree_import.sql` → klik **Go**.
   *(File `infinityfree_import.sql` sudah disesuaikan tanpa statement `CREATE DATABASE` / `USE` agar bebas error `#1044 Access denied` di InfinityFree).*

---

## Langkah 2: Pilih Cara Sinkronisasi GitHub → InfinityFree

### Opsi A: Otomatis via GitHub Actions (Direkomendasikan)
Workflow `.github/workflows/deploy-infinityfree.yml` sudah tersedia di repositori `https://github.com/lorentenoabahy/KopiSkuy.git`.
1. Buka repositori GitHub Anda → **Settings** → **Secrets and variables** → **Actions** → **New repository secret**.
2. Tambahkan seluruh *Repository Secrets* berikut:
   - `FTP_SERVER`: Host FTP dari panel InfinityFree (biasanya `ftpupload.net`)
   - `FTP_USERNAME`: Username FTP InfinityFree (`if0_38XXXXXX`)
   - `FTP_PASSWORD`: Password FTP InfinityFree
   - `DB_HOST`: MySQL Hostname InfinityFree (`sqlXXX.infinityfree.com`)
   - `DB_NAME`: Nama Database InfinityFree (`if0_38XXXXXX_kedaikopidjambu`)
   - `DB_USER`: Username MySQL InfinityFree (`if0_38XXXXXX`)
   - `DB_PASS`: Password MySQL InfinityFree
   - `GEMINI_API_KEY`: Google API Key Anda (`AQ.Ab8RN6Jm...`)
3. Setiap kali Anda melakukan `git push origin main`, GitHub Actions akan menjalankan pengujian otomatis (`tests/run_tests.php`) lalu mengunggah seluruh aplikasi dan menghasilkan `config/secrets.php` secara aman ke `/htdocs/` di `kedaikopidjambu.free.je`.

### Opsi B: Upload Manual via FTP / File Manager
1. Salin `config/secrets.example.php` menjadi `config/secrets.php`, lalu isi `GEMINI_API_KEY`, `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` sesuai panel InfinityFree Anda.
2. Unggah seluruh isi folder `kedaikopidjambu/` (termasuk `.htaccess` dan `config/secrets.php`) ke direktori `/htdocs/` pada `kedaikopidjambu.free.je` melalui FileZilla atau Online File Manager InfinityFree.

---

## Langkah 3: Verifikasi Produksi
Setelah deploy selesai, buka URL berikut di browser:
1. **Diagnostik Integrasi:** `https://kedaikopidjambu.free.je/api/health.php`
   Pastikan `"ok": true`, `"database.connected": true`, `"database.driver": "mysql"`, dan `"gemini_ai.configured": true`.
2. **Halaman Utama Pelanggan:** `https://kedaikopidjambu.free.je/?table=07`
3. **Asisten AI (Gemini):** `https://kedaikopidjambu.free.je/index.php?page=assistant`
4. **Portal Staf / Admin:** `https://kedaikopidjambu.free.je/login.php` (`admin` / `password123` dan `barista` / `password123`).
