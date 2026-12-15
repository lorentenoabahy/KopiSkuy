# Ringkasan Knowledge Base: Kedai Kopi Djambu AI E-Service
*Dokumen Rujukan: PRD Kedai Kopi Djambu (LK-12) & Design Brief UI Terpadu*
*File path target: `docs/ringkasan-kb.md`*

---

## 1. Aturan Bisnis Inti (Business Rules)
1. **Identifikasi Meja Tanpa Hambatan (Zero-Friction Table Context):**
   - Pelanggan di tempat tidak diwajibkan registrasi akun atau login.
   - Sesi pemesanan terikat pada parameter `table_id` yang didapat otomatis dari pemindaian stiker QR di atas meja (misal: `http://localhost/kedaikopidjambu/?table=07`).
   - Apabila parameter meja tidak terbaca atau rusak, sistem menyediakan fallback input manual nomor meja dengan validasi ke tabel master meja (`tables`).

2. **Jadwal Operasional & Aturan Last Order:**
   - Kedai beroperasi hingga pukul 01.30 WIB dini hari.
   - Sistem menampilkan countdown dinamis menuju batas *last order* (01.30 WIB).
   - Melewati pukul 01.30 WIB, pembuatan pesanan baru (`Checkout / Bayar`) otomatis dinonaktifkan oleh sistem secara otomatis di sisi klien maupun server.

3. **Integritas Harga & Ketersediaan Stok:**
   - Kalkulasi total pembayaran dihitung mutlak berdasarkan data harga di database saat checkout (bukan dari cache browser klien).
   - Item dengan status `is_available = 0` (Habis) ditandai tidak dapat dipesan, dan bila ada di keranjang maka checkout diblokir hingga item tersebut dihapus.
   - `unit_price_snapshot` wajib disimpan pada setiap baris item pesanan untuk melindungi riwayat transaksi jika terjadi fluktuasi harga menu di kemudian hari.

4. **Alur Pembayaran QRIS Dinamis & Status Pesanan:**
   - Pembayaran dilakukan melalui QRIS dinamis dengan masa berlaku transaksi (timeout) 10 menit.
   - Pesanan berstatus `pending_payment` dan baru berstatus `received` (Diterima) setelah pembayaran diverifikasi (via simulasi pelunasan instan / konfirmasi kasir).
   - Siklus status pesanan: `pending_payment` → `received` (Diterima Dapur) → `processing` (Sedang Diracik Barista) → `ready` (Siap Diantar) → `completed` (Selesai).

5. **Batasan Asisten AI Terkurasi (Fallback-First):**
   - Asisten AI hanya berhak menjawab informasi yang berakar pada basis pengetahuan resmi kedai (daftar menu, harga valid, jam buka, ketersediaan WiFi & colokan).
   - Asisten AI dilarang berspekulasi/halusinasi harga atau menu fiktif. Jika data tidak ada, AI wajib memberikan jawaban sopan dan menyediakan tautan fallback ke menu manual atau WhatsApp kasir.

6. **Ketentuan Reservasi Rombongan:**
   - Reservasi ditujukan untuk pelanggan rombongan (mahasiswa, komunitas, rapat).
   - Data wajib: Nama pemesan, kontak WhatsApp, tanggal (tidak boleh lampau), jam, estimasi jumlah orang (minimal 4 orang), dan pilihan ruang (`AC Indoor` / `Rooftop Outdoor`).
   - Status pengajuan default adalah `pending` dan membutuhkan verifikasi/konfirmasi staf sebelum meja dialokasikan.

---

## 2. Entitas Data Utama
1. **User (Staf & Admin):** Kredensial staf/kasir/pemilik kedai dengan otentikasi aman password hash.
2. **Table (Meja):** Nomor fisik meja, token QR valid, status aktif.
3. **MenuCategory:** Kelompok menu (Classic Coffee, Flavour Coffee, Coffee Mocktail, Non-Coffee, Food).
4. **MenuItem:** Item produk, deskripsi rasa, harga dasar, status ketersediaan, label (Terlaris/Baru).
5. **MenuVariant:** Pilihan varian/suplemen (contoh: Indomie kuah/goreng + telur).
6. **Order:** Header transaksi meja, status pesanan, subtotal, estimasi menit tunggu.
7. **OrderItem:** Rincian item pesanan, varian terpilih, catatan (e.g. less sugar), snapshot harga.
8. **Payment:** Catatan pembayaran QRIS, kode transaksi, batas kedaluwarsa, status lunas.
9. **Reservation:** Pengajuan booking meja/ruang komunitas, status persetujuan staf.

---

## 3. Matriks Hak Akses & Peran (Role Matrix)

| Aksi / Modul | Pelanggan Meja (Guest) | Kasir / Barista (Staf) | Admin / Pemilik |
|---|---|---|---|
| Scan QR & Deteksi Meja | Ya | Ya | Ya |
| Lihat Menu & Rekomendasi | Ya | Ya | Ya |
| Checkout & Bayar QRIS | Ya | Ya | Ya |
| Pantau Status Meja Aktif | Ya (meja sendiri) | Ya (seluruh antrean) | Ya (seluruh antrean) |
| Konsultasi Asisten AI | Ya | Ya | Ya |
| Ajukan Formulir Reservasi | Ya | Ya | Ya |
| Update Status Pesanan (Dapur) | Tidak | **Ya (Diterima/Racik/Antar)** | Ya |
| Toggle Menu Habis/Tersedia | Tidak | **Ya** | Ya |
| Verifikasi / Batal Reservasi | Tidak | **Ya** | Ya |
| Kelola Master Menu & Harga | Tidak | Tidak | **Ya (CRUD Penuh)** |
| Kelola Akun Staf & Sistem | Tidak | Tidak | **Ya** |
