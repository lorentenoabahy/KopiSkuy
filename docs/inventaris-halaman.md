# Inventaris Layar & Komponen UI (docs/inventaris-halaman.md)
*Dokumen Rujukan: Design Brief Kedai Kopi Djambu & PRD (LK-12)*

---

## 1. Inventaris Halaman Pelanggan (Customer Web/PWA)

### SCR-01: Beranda & Quick Order (`index.php` atau `?page=home`)
- **Fungsi:** Orientasi meja pelanggan, sapaan dinamis waktu, kartu hitungan mundur last order, rekomendasi menu cepat, shortcut asisten AI.
- **Komponen Utama:**
  - Header Bar: Logo Kedai Kopi Djambu, Pill Badge Meja Aktif (misal: "Meja 07"), Indikator Buka/Tutup.
  - Hero Status Card: Sapaan waktu ("Selamat Malam..."), Banner countdown menuju 01.30 WIB.
  - Quick Action Buttons: "Tanya AI Menu Rekomendasi" (Terracotta Glow), "Ganti / Input Meja".
  - Horizontal Scroll Kategori: Tab filter (Semua, Classic, Mocktail, Non-Coffee, Food).
  - Grid Menu Terlaris: Kartu menu 2 kolom dengan foto, badge "Terlaris", harga, tombol (+).
  - Sticky Bottom Navigation Bar & FAB AI Chat.
- **Data Dinamis:** Nomor meja aktif (dari query param / session), jam operasional, list menu berlabel "terlaris".

### SCR-02: Katalog Menu Interaktif (`?page=menu`)
- **Fungsi:** Eksplorasi katalog menyeluruh dengan fitur pencarian teks instan dan filter kategori.
- **Komponen Utama:**
  - Sticky Search Bar & Filter Range Harga (Rp10.000 - Rp35.000).
  - Category Pills (Sticky scrollspy navigation).
  - List Menu Item (Horizontal Card): Thumbnail foto 80x80px rounded, judul item, deskripsi komposisi, badge status ketersediaan, tag harga terracotta, tombol `+ Tambah` atau badge abu-abu `Habis`.
  - Floating Cart Pill (tampil jika ada minimal 1 item di keranjang).
- **Data Dinamis:** Seluruh entitas `menu_items` yang dikelompokkan berdasarkan `menu_categories`.

### SCR-03: Drawer Varian & Catatan Pesanan (Modal/Sheet Komponen)
- **Fungsi:** Konfigurasi kustomisasi item (level gula, es, varian) dan catatan khusus dapur sebelum masuk keranjang.
- **Komponen Utama:**
  - Bottom Sheet Slide-up (mobile) / Centered Modal (desktop).
  - Ringkasan foto dan deskripsi menu.
  - Radio Button pilihan opsi varian (misal: Regular / Large, Normal / Less Sugar).
  - Textarea Catatan Tambahan (misal: "jangan terlalu manis").
  - Stepper Quantity `[-] [ 1 ] [+]`.
  - CTA Button: `Tambah ke Pesanan - RpXX.000`.
- **Data Dinamis:** Varian terikat dari tabel `menu_variants`.

### SCR-04: Keranjang & Konfirmasi Checkout (`?page=cart`)
- **Fungsi:** Meninjau daftar pesanan sebelum pembuatan nota dan pembayaran QRIS.
- **Komponen Utama:**
  - Alert Konfirmasi Meja: Kotak penegas *"Pesanan ini akan diantar langsung ke: MEJA 07"*.
  - List Item Keranjang: Nama menu, varian, catatan, tombol pengatur kuantitas, icon hapus sampah.
  - Textarea Catatan Khusus untuk Kasir/Barista.
  - Card Rincian Biaya: Subtotal, Biaya Meja (Rp0/Gratis), Total Bayar.
  - CTA Button: *"Bayar Sekarang via QRIS • RpXX.000"*.
- **Data Dinamis:** Data session keranjang (`$_SESSION['cart']`) yang divalidasi ulang ke database.

### SCR-05: Pembayaran QRIS Dinamis (`?page=payment&order_id=...`)
- **Fungsi:** Antarmuka pembayaran non-tunai QRIS instan satu layar.
- **Komponen Utama:**
  - Timer Countdown Kedaluwarsa (10 menit hitungan mundur).
  - Container Kode QR QRIS resolusi tinggi (dengan simulasi auto-check / tombol simulasi bayar lunas).
  - Total Tagihan Eksak Rupiah.
  - Petunjuk Cara Pembayaran (GoPay, OVO, ShopeePay, BCA, Livin).
  - Tombol Unduh QR & Bantuan Kasir.
- **Data Dinamis:** Record pesanan dari tabel `orders` dan `payments`.

### SCR-06: Live Tracker Status Pesanan Dapur (`?page=order-status&order_id=...`)
- **Fungsi:** Memantau kemajuan pembuatan minuman/makanan tanpa perlu bertanya ke barista.
- **Komponen Utama:**
  - Header Tag Meja & Nomor Nota Digital (e.g. `#DJ-2405`).
  - Card Estimasi Waktu Tunggu: `~ 9 Menit Lagi` dengan teks penjelasan antrean.
  - Progress Stepper 3 Tahap (dengan badge warna & animasi halus):
    1. *Pesanan Diterima* (Tiket tercetak di kitchen).
    2. *Sedang Diracik* (Barista sedang menyeduh).
    3. *Siap Diantar* (Pelayan membawa pesanan ke meja).
  - Accordion Rincian Item Pesanan.
  - Tombol Refresh Status & Tombol Hubungi Barista.
- **Data Dinamis:** Query status realtime dari tabel `orders` via AJAX polling / refresh.

### SCR-07: Asisten AI Rekomendasi Menu (`?page=assistant`)
- **Fungsi:** Pelayan cerdas virtual untuk tanya jawab menu, rekomendasi budget, info fasilitas, dan direct add-to-cart.
- **Komponen Utama:**
  - Header Asisten Virtual "Djambu AI".
  - Quick Action Prompt Pills: *"Kopi segar di bawah 18rb"*, *"Menu nugas manis"*, *"Ada colokan & WiFi?"*.
  - Chat Bubble Stream (Bubble Bot putih bersih, Bubble User Terracotta).
  - Micro-Card Rekomendasi: Menampilkan rekomendasi produk terkurasi di dalam chat dengan tombol `+ Pesan`.
- **Data Dinamis:** Log percakapan sesi dan filter database menu berdasarkan parameter query pelanggan.

### SCR-08: Formulir Reservasi Rombongan (`?page=reservation`)
- **Fungsi:** Formulir pemesanan meja rombongan / kegiatan komunitas.
- **Komponen Utama:**
  - Formulir input: Nama PIC, No WhatsApp, Tanggal & Jam Kedatangan, Jumlah Orang, Pilihan Area (AC Indoor / Rooftop Outdoor), Catatan Khusus.
  - Kotak Ketentuan & Syarat Reservasi (Batas pembatalan H-1, aturan pre-order).
  - Tombol Kirim Permintaan Reservasi.
  - Feedback Status Card jika reservasi berhasil dikirim dengan link konfirmasi ke WhatsApp admin kedai.
- **Data Dinamis:** Tersimpan ke tabel `reservations`.

---

## 2. Inventaris Halaman Staf & Manajemen (Internal Web)

### SCR-09: Login Staf / Admin (`login.php`)
- Form autentikasi username & password untuk Kasir/Barista dan Pemilik Kedai dengan token CSRF.

### SCR-10: Kitchen / Barista Order Board (`modules/orders/kitchen.php`)
- Papan pemantau pesanan aktif real-time per meja.
- Tombol aksi cepat: Ubah status pesanan (`Terima` → `Sedang Diracik` → `Siap Diantar` → `Selesai`).

### SCR-11: Manajemen Ketersediaan Menu (`modules/menu/index.php`)
- Daftar seluruh menu dengan toggle cepat status aktif/habis (*Available / Sold Out*).
- Form tambah dan ubah data menu (nama, kategori, harga, label promo) khusus hak akses Admin.

### SCR-12: Manajemen Reservasi (`modules/reservations/index.php`)
- Daftar pengajuan reservasi masuk dengan aksi persetujuan (*Approve / Reject*) dan tombol chat WhatsApp pelanggan.
