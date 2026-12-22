<?php
// modules/customer/prototype.php - Peta & Peluncur Alur Prototipe End-to-End
declare(strict_types=1);

$activeOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('received','processing','ready')")->fetchColumn();
$pendingResvCount = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$menuCount = (int)$pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();
$driver = Database::getActiveDriver();
?>
<div class="flex flex-col gap-5">
    <section class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-primary">Interactive Prototype Hub</span>
                <h2 class="text-xl font-extrabold text-text-main mt-0.5">Alur Prototipe Kedai Kopi Djambu</h2>
                <p class="text-xs text-text-muted mt-1">
                    Seluruh layar terhubung langsung ke backend PHP PDO (driver aktif: <strong class="text-text-main uppercase"><?= e($driver) ?></strong>).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="index.php?page=home&table=07&sim_time=20:30" class="px-3.5 py-2 rounded-xl bg-primary text-white text-xs font-bold shadow-xs">
                    Mulai Demo Jam Buka (20:30)
                </a>
                <a href="index.php?page=qr-meja" class="px-3.5 py-2 rounded-xl bg-text-main text-white text-xs font-bold shadow-xs">
                    Lihat QR Meja (01–08)
                </a>
                <a href="index.php?page=home&table=99" class="px-3.5 py-2 rounded-xl bg-surface-subtle text-text-main border border-border-subtle text-xs font-bold">
                    Uji QR Meja Invalid
                </a>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 mt-4 text-center">
            <div class="bg-surface-container-low p-3 rounded-xl border border-border-subtle">
                <p class="text-lg font-extrabold text-primary"><?= $menuCount ?></p>
                <p class="text-[11px] text-text-muted font-medium">Item Menu</p>
            </div>
            <div class="bg-surface-container-low p-3 rounded-xl border border-border-subtle">
                <p class="text-lg font-extrabold text-status-warning"><?= $activeOrdersCount ?></p>
                <p class="text-[11px] text-text-muted font-medium">Antrean Dapur</p>
            </div>
            <div class="bg-surface-container-low p-3 rounded-xl border border-border-subtle">
                <p class="text-lg font-extrabold text-status-success"><?= $pendingResvCount ?></p>
                <p class="text-[11px] text-text-muted font-medium">Reservasi Pending</p>
            </div>
        </div>
    </section>

    <!-- Alur 1: Customer Self-Order -->
    <section class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm">
        <h3 class="text-sm font-bold text-text-main mb-3 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-primary text-white text-xs flex items-center justify-center font-bold">1</span>
            Alur Pelanggan Meja (Zero-Friction Self-Order)
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 text-xs">
            <a href="index.php?page=home&table=07" class="p-3 rounded-xl bg-surface-container-low hover:border-primary border border-border-subtle transition-colors">
                <span class="font-bold text-primary block">SCR-01</span>
                <span class="font-bold text-text-main block mt-0.5">Beranda &amp; Meja</span>
                <span class="text-text-muted text-[11px]">Deteksi QR ?table=07 &amp; Last Order</span>
            </a>
            <a href="index.php?page=menu" class="p-3 rounded-xl bg-surface-container-low hover:border-primary border border-border-subtle transition-colors">
                <span class="font-bold text-primary block">SCR-02 / 03</span>
                <span class="font-bold text-text-main block mt-0.5">Katalog &amp; Varian</span>
                <span class="text-text-muted text-[11px]">Cari, filter budget, drawer varian</span>
            </a>
            <a href="index.php?page=cart" class="p-3 rounded-xl bg-surface-container-low hover:border-primary border border-border-subtle transition-colors">
                <span class="font-bold text-primary block">SCR-04</span>
                <span class="font-bold text-text-main block mt-0.5">Keranjang</span>
                <span class="text-text-muted text-[11px]">Validasi stok &amp; total server</span>
            </a>
            <a href="index.php?page=payment" class="p-3 rounded-xl bg-surface-container-low hover:border-primary border border-border-subtle transition-colors">
                <span class="font-bold text-primary block">SCR-05</span>
                <span class="font-bold text-text-main block mt-0.5">QRIS Dinamis</span>
                <span class="text-text-muted text-[11px]">Timer 10 mnt &amp; simulasi lunas</span>
            </a>
            <a href="index.php?page=order-status&code=DJ-240501" class="p-3 rounded-xl bg-surface-container-low hover:border-primary border border-border-subtle transition-colors">
                <span class="font-bold text-primary block">SCR-06</span>
                <span class="font-bold text-text-main block mt-0.5">Live Tracker</span>
                <span class="text-text-muted text-[11px]">Stepper 3 tahap + polling 5 dtk</span>
            </a>
        </div>
    </section>

    <!-- Alur 2: AI & Reservasi -->
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm">
            <h3 class="text-sm font-bold text-text-main mb-2 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-tertiary text-white text-xs flex items-center justify-center font-bold">2</span>
                Alur Asisten AI Terkurasi (SCR-07)
            </h3>
            <p class="text-xs text-text-muted mb-3">Tanya rekomendasi menu sesuai budget atau fasilitas WiFi, lalu klik + Tambah langsung ke keranjang.</p>
            <a href="index.php?page=assistant" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold">
                Buka Djambu AI <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </a>
        </div>
        <div class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm">
            <h3 class="text-sm font-bold text-text-main mb-2 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-status-success text-white text-xs flex items-center justify-center font-bold">3</span>
                Alur Reservasi Rombongan (SCR-08 / 08b)
            </h3>
            <p class="text-xs text-text-muted mb-3">Ajukan reservasi min. 4 orang untuk area AC atau Rooftop lengkap dengan link konfirmasi WhatsApp.</p>
            <a href="index.php?page=reservation" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-status-success text-white text-xs font-bold">
                Buka Form Reservasi <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </a>
        </div>
    </section>

    <!-- Alur 3: Staf & Admin -->
    <section class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm">
        <h3 class="text-sm font-bold text-text-main mb-2 flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-text-main text-white text-xs flex items-center justify-center font-bold">4</span>
            Alur Staf Barista &amp; Admin Pemilik (SCR-09 s/d SCR-12)
        </h3>
        <p class="text-xs text-text-muted mb-3">
            Akun Demo: <code class="bg-surface-subtle px-1.5 py-0.5 rounded font-bold">barista / password123</code> (Role Staff) •
            <code class="bg-surface-subtle px-1.5 py-0.5 rounded font-bold">admin / password123</code> (Role Admin).
        </p>
        <div class="flex flex-wrap gap-2.5 text-xs">
            <a href="login.php" class="px-4 py-2 rounded-xl bg-text-main text-white font-bold">SCR-09: Login Staf / Admin</a>
            <a href="modules/kitchen/board.php" class="px-4 py-2 rounded-xl bg-surface-subtle border border-border-subtle font-bold text-text-main">SCR-10: Kitchen Order Board</a>
            <a href="modules/admin/menu_manage.php" class="px-4 py-2 rounded-xl bg-surface-subtle border border-border-subtle font-bold text-text-main">SCR-11: Manajemen Menu &amp; Stok</a>
            <a href="modules/admin/reservations.php" class="px-4 py-2 rounded-xl bg-surface-subtle border border-border-subtle font-bold text-text-main">SCR-12: Verifikasi Reservasi</a>
        </div>
    </section>
</div>
