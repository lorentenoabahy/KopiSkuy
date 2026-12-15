# PRD: AI E-Service Kedai Kopi Djambu

| Item | Isi |
|---|---|
| Kelompok | Kelompok 5 (STMM Yogyakarta) |
| Domain | E-Service UMKM |
| Unit layanan | Kedai Kopi Djambu |
| Sumber | LK-12 Persiapan Purwarupa AI E-Service Terpadu |
| Status | Draft v0.1, belum ada jawaban klarifikasi |
| Konvensi | **[OQ-x]** = Open Question, lihat bagian 10. Item bertanda OQ tidak boleh diimplementasikan sebelum dijawab. |

---

## 1. Problem Statement

**Siapa yang dirugikan**

1. **Pelanggan di tempat** (mahasiswa, pekerja, pelanggan umum): harus bertanya ke staf untuk menu, harga, dan rekomendasi; mengantre untuk memesan dan membayar; tidak tahu estimasi waktu tunggu.
2. **Pemesan rombongan** (komunitas, panitia, kelompok mahasiswa): info kuota, ruang (AC/rooftop), harga, dan syarat pre-order tidak terpusat; reservasi bergantung chat manual.
3. **Pemilik/staf kedai**: pertanyaan berulang menyita waktu staf, pesanan manual rawan salah catat, dan tidak ada ringkasan kritik/saran yang terstruktur.

**Kenapa**

Informasi layanan tersebar (brosur, Instagram, tanya langsung) dan tidak ada kanal tunggal untuk menjawab, memesan, membayar, dan reservasi. Bukti kuantitatif masalah (durasi antre, jumlah pertanyaan berulang, tingkat salah catat) tidak ada di worksheet. **[OQ-1]**

---

## 2. Target User dan Persona

**Segmen (dari worksheet C1):** mahasiswa, pekerja, pelanggan umum, komunitas/panitia acara, kelompok mahasiswa, pemilik kedai.

### Persona 1: Rani, mahasiswa pelanggan di tempat
- Datang untuk nongkrong atau mengerjakan tugas, sering bertiga/berempat.
- Budget terbatas dan sering bingung memilih menu.
- Ingin memesan dari meja tanpa antre, bayar sekali scan QRIS.
- Pain point: tidak tahu menu murah dan cocok selera; tidak tahu pesanan jadi kapan.

### Persona 2: Bima, panitia acara komunitas
- Mengurus reservasi untuk rombongan.
- Perlu tahu kuota, ruang, harga, ketentuan pre-order, dan batas pembatalan.
- Pain point: harus chat berulang untuk konfirmasi; syarat tidak jelas.

> Persona pemilik/staf tidak dibuat karena worksheet tidak memuat kebutuhan sisi staf. **[OQ-2]**

---

## 3. Goals dan Non-Goals

### Goals
- G1. Pelanggan menemukan menu, harga, dan rekomendasi tanpa bertanya ke staf.
- G2. Pelanggan memesan dari meja via scan QR, membayar via QRIS, dan melihat status pesanan serta estimasi waktu tunggu.
- G3. Pemesan rombongan mengajukan reservasi (tanggal, jam, jumlah orang) dan menerima konfirmasi.
- G4. Asisten AI (chat, suara) menjawab pertanyaan menu/harga/jam buka dan menambahkan menu ke keranjang, hanya berdasarkan data terkurasi.
- G5. Kritik dan saran pelanggan terkumpul terstruktur untuk pemilik.
- G6. Purwarupa siap didemokan pada Pertemuan 13. Definisi lolos: **[OQ-3]**.

### Non-Goals (versi ini)
- NG1. Tidak menggantikan sistem kasir/POS kedai, kecuali ada keputusan integrasi **[OQ-4]**.
- NG2. Tidak mendukung pesan-antar/delivery (tidak ada di worksheet).
- NG3. Tidak ada program loyalitas/poin (kategori "Loyalitas" ada, fiturnya tidak dirinci di worksheet).
- NG4. Tidak mendukung bahasa selain Indonesia **[OQ-5]**.
- NG5. Asisten AI tidak menjawab di luar domain kedai dan tidak memproses data pribadi sensitif.

---

## 4. User Stories

**Menu dan rekomendasi**
- US-01. Sebagai pelanggan, saya ingin menelusuri menu per kategori, supaya cepat menemukan minuman/makanan yang saya mau.
- US-02. Sebagai pelanggan, saya ingin mencari menu dengan saran otomatis dan filter harga, supaya sesuai budget.
- US-03. Sebagai pelanggan, saya ingin menjawab kuis 3 pertanyaan, supaya mendapat rekomendasi menu yang cocok.
- US-04. Sebagai pelanggan berkelompok, saya ingin melihat paket hemat untuk 3-4 orang, supaya patungan lebih mudah.

**Pemesanan dan pembayaran**
- US-05. Sebagai pelanggan, saya ingin scan QR di meja dan nomor meja terdeteksi otomatis, supaya tidak perlu mengetik nomor meja.
- US-06. Sebagai pelanggan, saya ingin memilih jumlah, varian, dan catatan (misal less sugar), supaya pesanan sesuai selera.
- US-07. Sebagai pelanggan, saya ingin membayar lewat QRIS sekali scan, supaya tidak antre di kasir.
- US-08. Sebagai pelanggan, saya ingin melihat status dan estimasi menit pesanan, supaya tahu kapan pesanan datang.

**Asisten AI**
- US-09. Sebagai pelanggan, saya ingin bertanya "kopi apa di bawah Rp18 ribu?" lewat chat, supaya dapat jawaban tanpa menelusuri menu.
- US-10. Sebagai pelanggan, saya ingin menambah menu ke keranjang lewat perintah suara, supaya pesan tanpa mengetik.

**Reservasi**
- US-11. Sebagai pemesan rombongan, saya ingin mengisi tanggal, jam, dan jumlah orang, supaya meja/ruang terjamin.
- US-12. Sebagai pemesan rombongan, saya ingin melihat ketentuan pre-order, pembatalan, dan perubahan jadwal, supaya tidak kena aturan yang tidak saya ketahui.

**Info dan umpan balik**
- US-13. Sebagai pelanggan, saya ingin melihat status buka/tutup dan batas last order, supaya tidak datang saat tutup.
- US-14. Sebagai pelanggan, saya ingin mengirim kritik dan saran, supaya masukan saya sampai ke pemilik.
- US-15. Sebagai pemilik, saya ingin ringkasan kritik/saran mingguan, supaya bisa memperbaiki layanan. *(Menunya ada di worksheet C1, sumber data ulasan: OQ-6.)*

---

## 5. Daftar Fitur

Pembagian di bawah adalah **usulan**, karena prioritas dari tim belum ada. **[OQ-3]**

### MVP
| ID | Fitur |
|---|---|
| F-01 | Beranda: sapaan sesuai waktu, status buka/tutup + hitungan mundur last order (01.30 WIB), tombol ke asisten AI |
| F-02 | Jelajah Menu: tab kategori, pencarian, filter harga, varian/ukuran harga |
| F-03 | Alur Pesan Sekarang: scan QR meja → pilih menu → keranjang → bayar QRIS → status pesanan |
| F-04 | Asisten AI chat (tanya jawab menu/harga/jam, rekomendasi) |
| F-05 | Info, Reservasi, Lokasi: formulir reservasi, peta, tombol rute, tautan Instagram |

### v2
| ID | Fitur |
|---|---|
| F-06 | Kuis "Pilih Sesuai Selera", "Acak menu untukku", "Paket hemat" |
| F-07 | Asisten AI suara + tambah ke keranjang via suara |
| F-08 | Rekomendasi AI menu pendamping di alur pesan |
| F-09 | Favorit, filter label Terlaris/Baru, kartu geser Terlaris/Menu Baru |
| F-10 | Kirim keranjang ke WhatsApp kafe |
| F-11 | Pre-order rombongan (pesanan per peserta) |
| F-12 | Kritik dan saran + ringkasan mingguan untuk pemilik |

### Nanti
| ID | Fitur |
|---|---|
| F-13 | Dasbor admin/staf (kelola menu, harga, pesanan, reservasi) *(bisa naik ke MVP, lihat OQ-2)* |
| F-14 | Kuota reservasi real-time dengan ketersediaan ruang |
| F-15 | Integrasi POS |
| F-16 | Notifikasi pager/status ke perangkat pelanggan |

---

## 6. Functional Requirements (MVP)

### F-01 Beranda
- FR-01.1 Menampilkan sapaan berdasarkan waktu perangkat (pagi/siang/sore/malam). Batas jam tiap sapaan: **[OQ-7]**.
- FR-01.2 Menampilkan status Buka/Tutup berdasarkan jadwal operasional. Jam buka dan hari libur: **[OQ-8]**.
- FR-01.3 Menampilkan hitungan mundur ke last order 01.30 WIB saat kedai buka.
- FR-01.4 Setelah last order lewat, tombol "Pesan Sekarang" nonaktif dan menampilkan pesan batas pemesanan.
- FR-01.5 Tombol melayang asisten AI muncul di semua halaman.

### F-02 Jelajah Menu
- FR-02.1 Tab kategori: Classic Coffee, Flavour Coffee, Coffee Mocktail, Non Coffee, Food.
- FR-02.2 Setiap item menampilkan nama, harga, dan varian/ukuran jika ada (contoh: Indomie 10/13; arti angka: **[OQ-9]**).
- FR-02.3 Pencarian dengan saran otomatis mulai dari input teks (jumlah karakter minimum: tentukan saat desain).
- FR-02.4 Filter harga berupa slider; rentang mengikuti harga min/maks data menu.
- FR-02.5 Item yang tidak tersedia (habis) ditampilkan nonaktif dan tidak bisa ditambah ke keranjang. Siapa yang menandai habis: **[OQ-2]**.
- FR-02.6 Data menu dan harga berasal dari satu sumber tunggal (Menu table). Sumber awal dan pemiliknya: **[OQ-10]**.

### F-03 Pesan Sekarang
- FR-03.1 Scan QR meja membuka aplikasi dengan `table_id` terisi otomatis. QR yang tidak valid menampilkan error dan opsi input meja manual **[OQ-11]**.
- FR-03.2 Pelanggan memilih item, jumlah (min 1), varian, dan catatan teks bebas (panjang maks: **[OQ-12]**).
- FR-03.3 Keranjang menampilkan ringkasan item, subtotal per item, total, serta ubah jumlah dan hapus item.
- FR-03.4 Total dihitung dari harga di Menu table saat checkout, bukan dari harga yang tersimpan di klien.
- FR-03.5 Pembayaran lewat QRIS dengan satu kali scan. Pesanan baru berstatus "Diterima" setelah pembayaran terkonfirmasi. Penyedia pembayaran, QRIS statis/dinamis, dan simulasi vs asli: **[OQ-4]**.
- FR-03.6 Status pesanan: Diterima → Diproses → Siap Diantar. Perubahan status dilakukan oleh staf; mekanisme dan antarmukanya: **[OQ-2]**.
- FR-03.7 Estimasi waktu tunggu ditampilkan dalam menit. Cara menghitung (tetap per item, per antrean, atau input staf): **[OQ-13]**.
- FR-03.8 Status diperbarui otomatis tanpa reload manual (mekanisme: polling/push, tentukan saat desain).
- FR-03.9 Pembatalan pesanan setelah dibayar: kebijakan **[OQ-14]**.
- FR-03.10 Pajak, service charge, dan pembulatan: **[OQ-15]**.

### F-04 Asisten AI (chat)
- FR-04.1 Menjawab pertanyaan hanya berdasarkan basis pengetahuan terkurasi (menu, harga, jam, fasilitas, aturan reservasi).
- FR-04.2 Mendukung kueri berparameter, misal filter harga ("di bawah Rp18 ribu") dengan hasil sesuai data Menu table.
- FR-04.3 Jika informasi tidak ada di basis pengetahuan, asisten menjawab bahwa ia tidak tahu dan mengarahkan ke staf/WhatsApp; tidak menebak.
- FR-04.4 Menolak topik di luar domain kedai dengan jawaban singkat.
- FR-04.5 Rekomendasi hanya memuat menu yang tersedia saat ini.
- FR-04.6 Tidak meminta atau menyimpan data pribadi sensitif dalam percakapan.
- FR-04.7 Penyedia/model LLM, batas latensi, dan penyimpanan log percakapan: **[OQ-4], [OQ-16]**.

### F-05 Info, Reservasi, Lokasi
- FR-05.1 Formulir reservasi: tanggal, jam, jumlah orang, nama, kontak. Kolom wajib dan validasi: tanggal tidak boleh di masa lalu, jumlah orang ≥ 1.
- FR-05.2 Batas minimal/maksimal jumlah orang, kuota per hari/jam, pilihan ruang (AC/rooftop), dan harga/biaya reservasi: **[OQ-17]**.
- FR-05.3 Setelah submit, pemesan menerima ringkasan reservasi dan status "Menunggu konfirmasi". Siapa dan lewat kanal apa mengonfirmasi: **[OQ-2], [OQ-17]**.
- FR-05.4 Menampilkan peta Google Maps, tombol rute, dan tautan Instagram @kedaikopidjambu.
- FR-05.5 Aturan pre-order, pembatalan, ubah jadwal, dan batas waktu: **[OQ-17]** (worksheet hanya menyebut kata kunci, tanpa nilai).

---

## 7. Sketsa Data Model

| Entitas | Field kunci |
|---|---|
| **MenuCategory** | id, name (5 kategori), sort_order |
| **MenuItem** | id, category_id, name, description, base_price, is_available, label (terlaris/baru/none), tags (kopi/non-kopi, manis/pahit), updated_at, updated_by |
| **MenuVariant** | id, menu_item_id, label, price |
| **Table** | id, number, qr_code_token, is_active |
| **Order** | id, table_id, status (paid/received/processing/ready/cancelled), total, estimated_minutes, created_at, paid_at |
| **OrderItem** | id, order_id, menu_item_id, variant_id, qty, unit_price_snapshot, note |
| **Payment** | id, order_id, method (QRIS), provider_ref, amount, status, paid_at |
| **Reservation** | id, name, contact, date, time, party_size, room_type, status (pending/confirmed/rejected/cancelled), note, created_at |
| **ReservationPreorderItem** | id, reservation_id, menu_item_id, qty, participant_name *(v2)* |
| **Feedback** | id, type (kritik/saran/keluhan), message, rating, source, created_at *(v2)* |
| **OperatingHours** | id, day_of_week, open_time, close_time, last_order_time |
| **KnowledgeAsset** | id, code (KM-xx), title, type (explicit/tacit), owner, validity_status (approved/recheck), valid_until, updated_by |
| **AIConversation** | id, session_id, messages, created_at, retention_until |
| **StaffUser** | id, name, role *(bergantung OQ-2)* |

Catatan: `unit_price_snapshot` menyimpan harga saat transaksi agar riwayat tidak berubah ketika harga diperbarui. Identitas pelanggan (akun/login atau anonim): **[OQ-18]**.

---

## 8. Edge Case dan Failure State

| # | Skenario | Perilaku yang diharapkan |
|---|---|---|
| E-01 | QR meja tidak valid/kedaluwarsa | Tampilkan error + input nomor meja manual atau panggil staf **[OQ-11]** |
| E-02 | Item habis saat sudah di keranjang | Tandai item, blokir checkout sampai dihapus/diganti |
| E-03 | Harga berubah saat pelanggan di keranjang | Hitung ulang saat checkout, tampilkan notifikasi perubahan |
| E-04 | Pembayaran QRIS gagal/timeout | Pesanan tidak masuk antrean; tawarkan coba lagi |
| E-05 | Pembayaran berhasil tapi aplikasi tertutup/koneksi putus | Status dapat dipulihkan dari QR meja/ID pesanan; tidak ada double charge |
| E-06 | Double submit (klik dua kali) | Satu pesanan saja (idempotent) |
| E-07 | Order dibuat setelah last order 01.30 WIB | Blokir checkout, tampilkan pesan |
| E-08 | Dua pelanggan memesan dari meja yang sama | Perilaku: **[OQ-19]** |
| E-09 | Estimasi waktu tunggu tidak tersedia | Tampilkan "Estimasi belum tersedia", bukan angka palsu |
| E-10 | AI menjawab dengan harga/menu yang salah | Jawaban harga wajib diambil dari Menu table, bukan dari ingatan model; ada log untuk audit |
| E-11 | Pertanyaan di luar basis pengetahuan | Jawab "tidak tahu" + arahkan ke staf (FR-04.3) |
| E-12 | Perintah suara salah dikenali | Tampilkan teks hasil pengenalan dan minta konfirmasi sebelum menambah ke keranjang |
| E-13 | Izin mikrofon ditolak/tidak didukung | Fallback ke input teks |
| E-14 | Layanan LLM down/lambat | Tampilkan pesan gagal; menu dan pemesanan tetap berfungsi tanpa AI |
| E-15 | Tidak ada internet di kedai | Pesan error jelas; tidak ada mode offline pada MVP **[OQ-4]** |
| E-16 | Reservasi melebihi kuota/bentrok | Tolak atau waitlist: **[OQ-17]** |
| E-17 | Reservasi tanggal lampau/jumlah tidak valid | Validasi formulir menolak |
| E-18 | Staf tidak merespons konfirmasi reservasi | Batas waktu respons dan eskalasi: **[OQ-17]** |
| E-19 | Dokumen sumber basis pengetahuan memuat data sensitif | Lihat OQ-20 |

---

## 9. Success Metrics

Target angka tidak ditetapkan karena baseline tidak ada di worksheet **[OQ-1]**. Yang ditetapkan di sini adalah definisi pengukurannya.

| Metrik | Definisi | Target |
|---|---|---|
| Checkout completion rate | Order terbayar ÷ sesi yang membuka keranjang | TBD |
| Waktu pesan sampai bayar | Median detik dari scan QR sampai pembayaran sukses | TBD |
| Akurasi estimasi waktu tunggu | Selisih estimasi vs waktu aktual siap diantar | TBD |
| Akurasi jawaban AI | % jawaban benar pada set uji pertanyaan (menu, harga, jam) | TBD; set uji dibuat dari data terkurasi |
| Rasio "tidak tahu" yang benar | % pertanyaan di luar basis yang ditolak dengan benar, bukan dijawab ngawur | TBD |
| Pemakaian asisten AI | % sesi yang memakai AI | TBD |
| Reservasi terkonfirmasi | Reservasi dikonfirmasi ÷ reservasi diajukan | TBD |
| Waktu respons konfirmasi reservasi | Median jam dari pengajuan sampai konfirmasi | TBD |
| Volume pertanyaan berulang ke staf | Perbandingan sebelum vs sesudah (butuh baseline) | TBD |
| Kelengkapan praktikum | Fitur MVP yang berjalan saat demo Pertemuan 13 | Mengikuti **[OQ-3]** |

---

## 10. Open Questions

| ID | Pertanyaan | Memblokir |
|---|---|---|
| OQ-1 | Ada data baseline masalah (durasi antre, jumlah pertanyaan berulang, salah catat) dan target perbaikannya? | Bagian 1, 9 |
| OQ-2 | Apakah staf/pemilik user yang harus dilayani (terima pesanan, ubah status, tandai habis, konfirmasi reservasi, update menu)? Jika ya, apakah dasbor staf masuk MVP? | F-03, F-05, F-13 |
| OQ-3 | Fitur mana yang wajib jalan di praktikum Pertemuan 13, dan apa kriteria lolos serta tenggat? Demo klik atau end-to-end? | Pembagian MVP/v2, definisi selesai |
| OQ-4 | Batasan teknis: platform (web/PWA/native), LLM yang dipakai, payment gateway (QRIS asli atau simulasi), kebutuhan offline, integrasi POS/WhatsApp, anggaran? | F-03, F-04, F-10 |
| OQ-5 | Apakah bahasa produk hanya Indonesia? | NG4, F-04 |
| OQ-6 | Dari mana data ulasan untuk ringkasan mingguan (input langsung di aplikasi, Google Maps, Instagram, TikTok)? | F-12 |
| OQ-7 | Batas jam tiap sapaan (pagi/siang/sore/malam)? | FR-01.1 |
| OQ-8 | Jam operasional per hari dan hari libur? (Hanya last order 01.30 WIB yang diketahui.) | FR-01.2 |
| OQ-9 | Arti varian "Indomie 10/13" (ukuran, jenis, atau harga dalam ribuan)? Menu lain yang bervarian? | FR-02.2 |
| OQ-10 | Siapa pemilik data menu dan harga, dalam format apa daftar menu valid tersedia, dan siapa yang berhak memperbarui saat harga berubah? (B2 worksheet kosong.) | FR-02.6, KnowledgeAsset |
| OQ-11 | Jika QR meja tidak terbaca, pelanggan memesan lewat jalur apa? | E-01 |
| OQ-12 | Batas panjang dan aturan catatan pesanan? | FR-03.2 |
| OQ-13 | Cara menghitung estimasi waktu tunggu? | FR-03.7 |
| OQ-14 | Kebijakan pembatalan dan refund setelah pembayaran QRIS? | FR-03.9 |
| OQ-15 | Apakah ada pajak/service charge/pembulatan pada total? | FR-03.10 |
| OQ-16 | Berapa lama log percakapan AI disimpan, dan apakah pelanggan diberi tahu? | FR-04.7 |
| OQ-17 | Aturan reservasi: kuota, min/maks peserta, ruang AC/rooftop, harga, syarat pre-order, batas pembatalan/ubah jadwal, kanal dan batas waktu konfirmasi? | FR-05.2-05.5, F-11, F-14 |
| OQ-18 | Apakah pelanggan perlu akun/login, atau pemakaian anonim? Bagaimana "favorit" disimpan tanpa akun? | Data model, F-09 |
| OQ-19 | Jika dua pelanggan memesan dari meja yang sama, apakah satu pesanan bersama atau terpisah? | E-08 |
| OQ-20 | Bagaimana mencegah data sensitif warga/pengurus ikut terunggah ke basis pengetahuan AI? (B2 worksheet kosong.) | Tata kelola KnowledgeAsset |
| OQ-21 | Tabel KM-01 s.d. KM-04 belum terisi: dokumen sumber apa yang sudah divalidasi pemilik kedai? | Seluruh F-04 |
