# Catatan Pertanyaan Terbuka & Asumsi Operasional (docs/pertanyaan-terbuka.md)
*Proyek: Kedai Kopi Djambu AI E-Service*

---

## 1. Daftar Temuan & Asumsi Terbuka (Open Questions Resolution)

| ID | Isu / Pertanyaan pada PRD (LK-12) | Asumsi Logis yang Diterapkan pada Sistem |
|---|---|---|
| **OQ-2** | Apakah staf/pemilik kedai dilayani dalam antarmuka terintegrasi? | **Ya.** Dibuat modul autentikasi `login.php` dengan 2 role internal: **Staf Barista** (akses kitchen order board & toggle menu habis) dan **Admin Pemilik** (akses kelola master menu & verifikasi reservasi). |
| **OQ-4** | Pembayaran QRIS asli vs simulasi & kebutuhan offline? | **Simulasi Terpadu Berbasis QRIS Standar.** Sistem menghasilkan QR code dinamis dengan nilai pembayaran presisi sesuai tagihan meja, timer 10 menit, dan tombol simulasi "Bayar Sekarang (Mode Uji Coba / Demo)" yang langsung memperbarui status ke `received` agar dapat diuji tuntas di XAMPP lokal. |
| **OQ-7** | Batas jam tiap sapaan dinamis di beranda? | Ditetapkan waktu WIB: Pagi (06.00 - 11.59), Siang (12.00 - 15.29), Sore (15.30 - 18.29), Malam (18.30 - 05.59). |
| **OQ-8** | Jam operasional dan hari libur? | Kedai beroperasi setiap hari pukul 10.00 s/d 02.00 WIB, dengan batas pemesanan terakhir (*last order*) pukul 01.30 WIB. Setelah 01.30 WIB, pembuatan pesanan baru ditutup. |
| **OQ-9** | Format harga pada varian (misal "Indomie 10/13")? | Diterjemahkan sebagai nilai harga dalam ribuan rupiah: `Rp10.000` (Indomie Polos kuah/goreng) dan `Rp13.000` (Indomie + Telur). |
| **OQ-11** | Jika QR meja tidak terbaca oleh pelanggan? | Sistem menyediakan input manual nomor meja di header beranda dengan validasi nomor meja aktif di tabel `tables`. |
| **OQ-13** | Cara menghitung estimasi waktu tunggu pesanan? | Dihitung dengan rumus dinamis: `Base Time (8 Menit)` + `(2 Menit x Jumlah Antrean Pesanan Aktif di Dapur)`. |
| **OQ-15** | Apakah ada biaya pajak / service charge? | Untuk mempertahankan prinsip *Zero Friction* & ramah mahasiswa, tidak ada biaya layanan meja (Service fee = Rp0) dan harga menu di database sudah merupakan harga bersih (*nett*). |
| **OQ-17** | Batasan reservasi rombongan? | Minimal jumlah pemesan adalah 4 orang. Status reservasi masuk sebagai `pending` dan dapat disetujui oleh staf dengan aksi pengiriman pesan WhatsApp terformat otomatis. |
| **OQ-18** | Apakah pelanggan butuh akun login? | **Tidak (Guest Order).** Sesuai Design Principle 1 (*Zero Friction Order*), pelanggan tidak perlu login. Data pesanan diikat pada nomor meja dan disimpan pada session browser aktif. |

---

## 2. Kesimpulan Fase 0
Seluruh dokumen fondasi analisis bisnis, inventaris layar, arsitektur teknis, skema relasional database, dan penanganan pertanyaan terbuka telah selesai disinkronkan. Proyek siap beralih ke **Fase 1 (Slicing UI & Setup Layout Reusable)** dan **Fase 2 (Backend & Database)**.
