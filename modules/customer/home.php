<?php
// modules/customer/home.php (SCR-01: Beranda & Quick Order)
declare(strict_types=1);

$categories = $pdo->query('SELECT * FROM menu_categories ORDER BY sort_order ASC')->fetchAll();
$bestSellers = $pdo->query(
    "SELECT m.*, c.name AS category_name, c.slug AS category_slug
     FROM menu_items m
     JOIN menu_categories c ON c.id = m.category_id
     WHERE m.label IN ('terlaris', 'baru', 'promo')
     ORDER BY CASE WHEN m.label = 'terlaris' THEN 0 WHEN m.label = 'baru' THEN 1 ELSE 2 END, m.id ASC
     LIMIT 6"
)->fetchAll();
?>
<div class="flex flex-col gap-5">
    <!-- Hero Greeting & Countdown Card -->
    <section class="bg-surface-subtle rounded-2xl p-5 shadow-sm border border-border-subtle relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-primary-fixed/45 blur-2xl pointer-events-none"></div>
        <div class="flex items-center justify-between gap-2 relative z-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed text-xs font-semibold">
                <span class="material-symbols-outlined text-[15px] text-tertiary">local_cafe</span>
                Waktu Nongkrong
            </span>
            <span class="text-xs text-text-muted font-medium flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px]">schedule</span>
                Buka 10.00 – 02.00 WIB
            </span>
        </div>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-text-main mt-3 leading-tight relative z-10">
            <?= e($storeStatus['greeting']) ?>,<br>
            <span class="text-primary">Mau Ngopi Apa Hari Ini?</span>
        </h2>
        <div class="mt-4 bg-status-promo-bg border border-status-promo-text/20 rounded-xl p-3 flex items-center justify-between gap-3 relative z-10">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full <?= $storeStatus['can_order'] ? 'bg-status-warning animate-ping' : 'bg-status-error' ?>"></span>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-status-promo-text">
                        <?= $storeStatus['can_order'] ? 'Dapur & Bar Sedang Buka' : 'Info Pemesanan' ?>
                    </p>
                    <p class="text-xs sm:text-sm font-semibold text-text-main"><?= e($storeStatus['countdown_text']) ?></p>
                </div>
            </div>
            <span class="material-symbols-outlined text-status-warning text-[22px]">timer</span>
        </div>

        <div class="grid grid-cols-2 gap-2.5 mt-4 relative z-10">
            <a href="index.php?page=assistant" class="flex items-center justify-center gap-2 py-3 px-3 rounded-xl bg-gradient-to-r from-primary to-primary-container text-white font-semibold text-sm shadow-sm active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-[19px] text-tertiary-fixed">auto_awesome</span>
                <span class="truncate">Tanya AI Menu</span>
            </a>
            <button type="button" id="btnGantiMejaHome" class="flex items-center justify-center gap-1.5 py-3 px-3 rounded-xl bg-surface-card hover:bg-surface-container text-text-main border border-border-subtle font-semibold text-sm shadow-xs active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-[18px] text-primary">sync_alt</span>
                <span class="truncate">Meja <?= e($tableNumber) ?> (Ganti)</span>
            </button>
        </div>
    </section>

    <!-- Horizontal Category Pills -->
    <section>
        <div class="flex items-center justify-between mb-2.5">
            <h3 class="text-base font-bold text-text-main">Kategori Rasa</h3>
            <a href="index.php?page=menu" class="text-xs font-bold text-primary flex items-center gap-0.5 hover:underline">
                Jelajah Semua <span class="material-symbols-outlined text-[15px]">chevron_right</span>
            </a>
        </div>
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <a href="index.php?page=menu" class="shrink-0 px-4 py-2 rounded-full bg-text-main text-surface text-xs font-semibold shadow-xs">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a href="index.php?page=menu#cat-<?= e($cat['slug']) ?>" class="shrink-0 px-4 py-2 rounded-full bg-surface-subtle hover:bg-surface-variant text-text-muted hover:text-text-main text-xs font-semibold border border-border-subtle transition-colors">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Grid Menu Terlaris -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-5 rounded-full bg-primary"></span>
                <h3 class="text-lg font-bold text-text-main">Paling Disukai di Meja</h3>
            </div>
            <a href="index.php?page=menu" class="text-xs font-bold text-primary hover:underline">Lihat Semua</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php foreach ($bestSellers as $item): ?>
                <?php $isAvail = ((int)$item['is_available'] === 1); ?>
                <article class="bg-surface-card rounded-2xl p-3 border border-border-subtle shadow-sm flex flex-col justify-between <?= $isAvail ? 'hover:shadow-md' : 'opacity-60' ?> transition-shadow">
                    <div>
                        <div class="relative w-full aspect-square rounded-lg overflow-hidden bg-surface-container mb-2.5">
                            <img src="<?= e($item['image_url'] ?: 'public/assets/images/kopi-susu-aren.jpg') ?>" alt="<?= e($item['name']) ?>" class="w-full h-full object-cover <?= $isAvail ? '' : 'grayscale' ?>">
                            <?php if ($item['label'] !== 'none'): ?>
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase shadow-xs <?= $item['label'] === 'terlaris' ? 'bg-status-promo-bg text-status-promo-text' : ($item['label'] === 'baru' ? 'bg-status-success-bg text-status-success' : 'bg-secondary-container text-on-secondary-container') ?>">
                                    <?= e(ucfirst($item['label'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h4 class="text-sm font-bold text-text-main line-clamp-1"><?= e($item['name']) ?></h4>
                        <p class="text-xs text-text-muted line-clamp-2 mt-0.5"><?= e($item['description']) ?></p>
                    </div>
                    <div class="flex items-center justify-between mt-3 pt-2 border-t border-border-subtle/50">
                        <span class="text-sm font-bold text-primary"><?= format_rupiah($item['base_price']) ?></span>
                        <?php if ($isAvail): ?>
                            <button type="button" onclick="window.addToCartRequest({menu_item_id: <?= (int)$item['id'] ?>, quantity: 1})"
                                aria-label="Tambah <?= e($item['name']) ?>"
                                class="w-9 h-9 rounded-xl bg-primary hover:bg-brand-primary-hover text-white flex items-center justify-center shadow-xs active:scale-90 transition-transform">
                                <span class="material-symbols-outlined text-[19px]">add</span>
                            </button>
                        <?php else: ?>
                            <span class="text-[11px] font-bold text-text-muted bg-surface-container px-2 py-1 rounded-lg">Habis</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Shortcut Cards: Alur Cepat & Info -->
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <a href="index.php?page=reservation" class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex items-center gap-3 hover:border-primary transition-colors">
            <div class="w-11 h-11 rounded-xl bg-primary-fixed/50 text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">groups</span>
            </div>
            <div class="min-w-0">
                <h4 class="text-sm font-bold text-text-main">Reservasi Rombongan &amp; Komunitas</h4>
                <p class="text-xs text-text-muted mt-0.5">Booking area AC atau Rooftop min. 4 orang, bebas sewa ruang.</p>
            </div>
        </a>
        <a href="index.php?page=prototype" class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex items-center gap-3 hover:border-primary transition-colors">
            <div class="w-11 h-11 rounded-xl bg-status-success-bg text-status-success flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">account_tree</span>
            </div>
            <div class="min-w-0">
                <h4 class="text-sm font-bold text-text-main">Peta Alur Prototipe &amp; Akses Staf</h4>
                <p class="text-xs text-text-muted mt-0.5">Uji lengkap alur Pelanggan, KDS Barista, dan Admin Menu.</p>
            </div>
        </a>
    </section>
</div>
