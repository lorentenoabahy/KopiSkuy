# Kedai Kopi Djambu — AI E-Service & Self-Order Prototype

Purwarupa web terpadu berbasis **PHP 8+ (PDO)**, **Tailwind CSS**, dan **MySQL/MariaDB (XAMPP)** dengan dukungan **SQLite fallback otomatis** untuk pengujian lokal mandiri.

## Struktur Ruang Kerja
```text
kedaikopidjambu/
├── api/                    # Endpoint JSON (cart, payment, order_poll, table, ai_query)
├── assets/
│   ├── css/style.css       # Design tokens (Terracotta, Espresso, Warm Oat)
│   ├── img/                # Logo & 16 ilustrasi menu SVG lokal (offline-safe)
│   └── js/                 # main.js, order_status.js, ai_assistant.js
├── config/
│   ├── config.php          # Konstanta operasional kedai (10.00-02.00, last order 01.30 WIB)
│   └── database.php        # Koneksi PDO singleton (MySQL utama + auto fallback SQLite)
├── database/
│   ├── schema.sql          # DDL MySQL/MariaDB XAMPP
│   ├── seed.sql            # Data awal menu, meja, order contoh, akun staf/admin
│   ├── schema_sqlite.sql   # DDL SQLite untuk pengujian lokal tanpa daemon MySQL
│   └── seed_sqlite.sql     # Data awal SQLite
├── docs/                   # Dokumentasi PRD, RBAC, ERD, Alur Prototipe, Laporan Uji
├── includes/               # header.php, navbar.php, footer.php, helper.php, auth_check.php
├── modules/
│   ├── customer/           # SCR-01 s/d SCR-08b + Prototype Hub
│   ├── kitchen/            # SCR-10 Kitchen/Barista Order Board
│   └── admin/              # SCR-11 Manajemen Menu & Stok, SCR-12 Reservasi
├── tests/                  # Suite pengujian terstruktur (CLI & HTTP E2E)
├── index.php               # Front router pelanggan
├── login.php               # SCR-09 Autentikasi staf & pemilik
└── logout.php
```

## Menjalankan di XAMPP (MySQL + Apache)
1. Impor `database/schema.sql` lalu `database/seed.sql` di phpMyAdmin atau MySQL CLI.
2. Pastikan folder proyek berada di `htdocs` dan akses `http://localhost/.../kedaikopidjambu/index.php?page=prototype`.
3. Login Staf (`barista` / `password123`) atau Pemilik (`admin` / `password123`) melalui `login.php`.

## Menjalankan Pengujian Lokal Terstruktur
```powershell
C:\xampp\php\php.exe tests\run_tests.php
```
Skrip pengujian akan memverifikasi sintaks seluruh file PHP, skema & seed database, seluruh API & alur prototipe end-to-end melalui server HTTP lokal PHP (`127.0.0.1`), validasi keamanan (CSRF, RBAC, anti-double-submit, last order), serta integritas alur antar layar.
