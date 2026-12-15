# Rencana Teknis & Arsitektur Sistem (docs/rencana.md)
*Proyek: Kedai Kopi Djambu AI E-Service (XAMPP / PHP PDO + MySQL)*

---

## 1. Daftar Fitur & Modul Sistem

| Modul | Fitur | Pengguna Target |
|---|---|---|
| **Core & Shell** | Deteksi `table_id` via URL/Session, layout adaptif, header meja, bottom nav | Guest |
| **Catalog & Menu** | Filter kategori, live search, slider filter budget harga, varian drawer modal | Guest, Staf |
| **Cart & Ordering** | Manajemen keranjang lokal/session, perhitungan subtotal server-side, validasi last order | Guest |
| **Payment Simulator** | Pembuatan QRIS dinamis, batas kedaluwarsa 10 menit, tombol simulasi pembayaran lunas | Guest, Kasir |
| **Live Order Tracker** | Stepper progress 3 tahap, hitung estimasi waktu tunggu, polling status otomatis | Guest, Barista |
| **AI Assistant** | Penjawab rekomendasi terkurasi berbasis parameter harga/stok, direct add-to-cart card | Guest |
| **Reservation** | Form reservasi grup (AC/Rooftop), validasi tanggal, notifikasi status via WhatsApp link | Guest, Staf |
| **Kitchen / Barista Board** | Papan kendali pesanan dapur, trigger perubahan status pesanan per meja | Staf Barista |
| **Admin Master Data** | CRUD Menu, toggle stok habis/tersedia, rekap status pesanan dan reservasi | Admin Pemilik |

---

## 2. Skema Database (ERD Teks)

### Relasi Entitas (Relationships)
- `menu_categories` (1) ────< (N) `menu_items`
- `menu_items` (1) ────< (N) `menu_variants`
- `tables` (1) ────< (N) `orders`
- `orders` (1) ────< (N) `order_items`
- `menu_items` (1) ────< (N) `order_items`
- `orders` (1) ────< (1) `payments`
- `users` (1) ────< (N) `orders` (staf penanggung jawab / pemroses status)

### Definisi Tabel (DDL Overview)

```sql
-- 1. users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. tables
CREATE TABLE tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number VARCHAR(10) NOT NULL UNIQUE,
    qr_token VARCHAR(64) NOT NULL UNIQUE,
    capacity INT DEFAULT 4,
    location ENUM('indoor_ac', 'rooftop_outdoor', 'garden') DEFAULT 'indoor_ac',
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. menu_categories
CREATE TABLE menu_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. menu_items
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255) NULL,
    label ENUM('none', 'terlaris', 'baru', 'promo') DEFAULT 'none',
    is_available TINYINT(1) DEFAULT 1,
    is_coffee TINYINT(1) DEFAULT 1,
    sweetness_level ENUM('none', 'mild', 'sweet') DEFAULT 'mild',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. menu_variants
CREATE TABLE menu_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_item_id INT NOT NULL,
    variant_name VARCHAR(50) NOT NULL,
    additional_price DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE, -- e.g. DJ-240501
    table_id INT NOT NULL,
    customer_name VARCHAR(100) DEFAULT 'Pelanggan Meja',
    order_status ENUM('pending_payment', 'received', 'processing', 'ready', 'completed', 'cancelled') DEFAULT 'pending_payment',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    service_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    customer_notes TEXT NULL,
    estimated_minutes INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES tables(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. order_items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    variant_id INT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price_snapshot DECIMAL(10,2) NOT NULL,
    item_subtotal DECIMAL(10,2) NOT NULL,
    item_note VARCHAR(255) NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id),
    FOREIGN KEY (variant_id) REFERENCES menu_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    payment_method VARCHAR(20) DEFAULT 'QRIS',
    qris_code_payload TEXT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('unpaid', 'paid', 'expired') DEFAULT 'unpaid',
    expires_at DATETIME NOT NULL,
    paid_at DATETIME NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. reservations
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(20) NOT NULL UNIQUE,
    pic_name VARCHAR(100) NOT NULL,
    whatsapp_number VARCHAR(20) NOT NULL,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    party_size INT NOT NULL DEFAULT 4,
    room_type ENUM('indoor_ac', 'rooftop_outdoor') DEFAULT 'indoor_ac',
    special_request TEXT NULL,
    status ENUM('pending', 'confirmed', 'rejected', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 3. Struktur Direktori Proyek (`kedaikopidjambu/`)

```text
kedaikopidjambu/
├── assets/
│   ├── css/
│   │   ├── style.css         # Theme tokens: Terracotta, Espresso, Warm Oat
│   │   └── tailwind.min.css  # Komponen pendukung offline
│   ├── js/
│   │   ├── main.js           # Cart handler, modal drawer, dynamic totals
│   │   ├── order_status.js   # Live polling progress status pesanan
│   │   └── ai_assistant.js   # Asisten interaktif query
│   └── img/
│       ├── logo-djambu.svg   # Brand icon
│       └── menu/             # Foto produk nyata
├── config/
│   ├── database.php          # Koneksi PDO singleton aman
│   └── config.php            # Konstanta app, jam buka, timezone WIB
├── database/
│   ├── schema.sql            # Skema lengkap DDL
│   └── seed.sql              # Data sampel menu riil & akun demo
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── rencana.md
│   ├── pertanyaan-terbuka.md
│   └── laporan-pengujian.md
├── includes/
│   ├── header.php            # Top meta, styles, top table bar
│   ├── footer.php            # Footer scripts & copyright
│   ├── navbar.php            # Bottom navigation bar (Mobile First)
│   ├── auth_check.php        # Guard session role staf/admin
│   └── helper.php            # Format rupiah, sanitasi input, CSRF token
├── modules/
│   ├── customer/
│   │   ├── home.php          # SCR-01
│   │   ├── menu.php          # SCR-02 & SCR-03
│   │   ├── cart.php          # SCR-04
│   │   ├── payment.php       # SCR-05
│   │   ├── order_status.php  # SCR-06
│   │   ├── assistant.php     # SCR-07
│   │   └── reservation.php   # SCR-08
│   ├── kitchen/
│   │   ├── board.php         # SCR-10 Board pesanan aktif barista
│   │   └── update_status.php # Endpoint update status order
│   └── admin/
│       ├── menu_manage.php   # SCR-11 Kelola menu & toggle stok
│       └── reservations.php  # SCR-12 Validasi reservasi rombongan
├── api/
│   ├── cart_action.php       # API tambah/kurang item
│   ├── order_poll.php        # API status realtime pesanan
│   └── ai_query.php          # AI logic engine terkurasi
├── index.php                 # Front router pelanggan
├── login.php                 # Login staf & pemilik
├── logout.php
└── README.md
```

---

## 4. Pola Arsitektur Keamanan Minimum
1. **Prepared Statements (PDO):** 100% interaksi query MySQL menggunakan parameter binding PDO (`$stmt->execute([':id' => $id])`) untuk mencegah SQL Injection.
2. **Output Sanitization:** Semua string yang dirender ke browser dibungkus fungsi helper `e($str)` (`htmlspecialchars($str, ENT_QUOTES, 'UTF-8')`) untuk mencegah XSS.
3. **CSRF Protection:** Setiap form mutasi data (`POST`) dilengkapi token `$_SESSION['csrf_token']` yang divalidasi ketat di sisi server.
4. **Session Hardening:** Penggunaan `session_regenerate_id(true)` saat login staf dan cookie bertribut `HttpOnly`.
