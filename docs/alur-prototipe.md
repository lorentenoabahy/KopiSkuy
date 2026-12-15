# Alur Prototipe Terpadu (`docs/alur-prototipe.md`)
*Kedai Kopi Djambu AI E-Service*

---

## 1. Peta Alur Utama (End-to-End Prototype Flow)

```mermaid
flowchart LR
    QR["Scan QR Meja<br/>(?table=07)"] --> SCR01["SCR-01 Beranda<br/>Sapaan + Countdown 01.30 WIB"]
    SCR01 -->|Fallback QR Rusak| TBL["Modal Ganti Meja<br/>(api/table_action.php)"]
    SCR01 --> SCR02["SCR-02 Katalog Menu<br/>Search + Budget Slider"]
    SCR01 --> SCR07["SCR-07 Djambu AI<br/>Tanya Menu / WiFi / Harga"]
    SCR01 --> SCR08["SCR-08 Reservasi<br/>Grup Min. 4 Orang"]

    SCR02 -->|Pilih Item| SCR03["SCR-03 Drawer Varian<br/>Opsi + Catatan"]
    SCR03 -->|api/cart_action.php| SCR04["SCR-04 Keranjang<br/>Validasi Stok & Harga Server"]
    SCR07 -->|+ Tambah dari AI| SCR04

    SCR04 -->|Checkout| SCR05["SCR-05 QRIS Dinamis<br/>Timer 10 Menit"]
    SCR05 -->|Simulasi Bayar Lunas| SCR06["SCR-06 Live Tracker<br/>Polling 5 Detik"]

    SCR05 -->|Update DB: received| SCR10["SCR-10 Kitchen KDS<br/>(Login Staf SCR-09)"]
    SCR10 -->|Terima -> Diracik -> Siap| SCR06

    SCR08 -->|Submit Form| SCR08B["SCR-08b Status Terkirim<br/>Link WA Admin"]
    SCR08B -->|Approve/Reject| SCR12["SCR-12 Admin Reservasi"]
    SCR11["SCR-11 Menu & Stok<br/>Toggle Habis/Tersedia"] -->|Blokir Checkout| SCR04
```

---

## 2. Rincian Skenario Alur & Titik Masuk Uji Coba

### Alur A: Self-Order Pelanggan Meja (Zero-Friction)
1. **Deteksi Meja (`SCR-01`)**: Buka `index.php?page=home&table=07&sim_time=20:30` (simulasi jam buka 20:30 WIB, atau tanpa `sim_time` sesuai jam WIB aktual).
   - Jika QR invalid (`?table=99`), banner peringatan muncul dan mengarahkan ke Modal Pilih Meja (`api/table_action.php`).
2. **Eksplorasi Menu & Kustomisasi (`SCR-02` & `SCR-03`)**: Buka `index.php?page=menu`, gunakan live search, slider budget harga, lalu klik `+ Tambah` untuk membuka drawer varian (misal *Indomie + Telur* atau *Kopi Susu Aren Upsize Large*) dan catatan dapur.
3. **Keranjang & Validasi Server (`SCR-04`)**: Buka `index.php?page=cart`.
   - Total dihitung ulang dari database (`calculate_cart_summary()`), biaya layanan meja `Rp0`.
   - Jika item berstatus *Habis* (`is_available = 0`) ada di keranjang atau waktu melewati `01:30 WIB`, tombol checkout diblokir.
   - Tombol checkout menyertakan `idempotency_key` untuk mencegah duplikasi pesanan akibat double-click.
4. **Pembayaran QRIS Dinamis (`SCR-05`)**: `index.php?page=payment&code=DJ-...`
   - Menampilkan nominal eksak, kode QRIS SVG dinamis, dan hitung mundur 10 menit.
   - Klik **Bayar Sekarang (Simulasi QRIS Lunas)** -> `api/payment_action.php` mengubah status pembayaran menjadi `paid` dan status order menjadi `received`.
5. **Live Tracker (`SCR-06`)**: `index.php?page=order-status&code=DJ-...`
   - Melakukan polling otomatis setiap 5 detik ke `api/order_poll.php` untuk memperbarui stepper 3 tahap (*Pesanan Diterima → Sedang Diracik → Siap Diantar*) dan estimasi waktu tunggu dinamis (`8 menit + 2 menit x antrean`).

### Alur B: Asisten AI Terkurasi (`SCR-07`)
- Buka `index.php?page=assistant`.
- Prompt diproses oleh `api/ai_query.php` dengan prinsip *Fallback-First*:
  - Kueri harga/kategori (contoh: *"Kopi segar di bawah 18rb"*) memfilter tabel `menu_items` dengan `is_available = 1` dan mengembalikan micro-card dengan tombol `+ Tambah` langsung ke keranjang.
  - Kueri fasilitas (*WiFi / colokan*) dan jam buka dijawab dari konstanta resmi `config/config.php`.
  - Topik di luar domain kedai kopi ditolak sopan tanpa halusinasi.

### Alur C: Reservasi Rombongan (`SCR-08` & `SCR-08b`)
- Buka `index.php?page=reservation`.
- Validasi server-side menolak tanggal lampau dan jumlah peserta `< 4`.
- Setelah tersimpan (`status = pending`), halaman `SCR-08b` menampilkan kode booking (`RSV-...`) dan tombol konfirmasi cepat via WhatsApp.

### Alur D: Operasional Staf & Admin (`SCR-09` s/d `SCR-12`)
- Login melalui `login.php`:
  - **Staff Barista/Kasir:** `barista` / `password123` (akses `SCR-10` Kitchen Order Board, toggle stok `SCR-11`, verifikasi reservasi `SCR-12`; dilarang menambah/mengubah harga menu).
  - **Admin Pemilik:** `admin` / `password123` (akses penuh termasuk tambah menu & edit harga di `SCR-11`).
- Perubahan status di `modules/kitchen/board.php` langsung terlihat oleh pelanggan di `SCR-06` pada siklus polling berikutnya.

---

## 3. Prototype Hub
Halaman khusus `index.php?page=prototype` menyediakan ringkasan metrik langsung dan tautan satu klik ke seluruh layar `SCR-01` s/d `SCR-12` untuk keperluan demo dan evaluasi.
