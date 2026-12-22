<?php
// includes/header.php
declare(strict_types=1);

require_once __DIR__ . '/helper.php';

$pdo = $pdo ?? Database::getConnection();
$currentTable = $currentTable ?? resolve_current_table($pdo);
$tableNumber = $currentTable ? $currentTable['table_number'] : '??';
$tableLocationLabel = $currentTable ? format_table_location($currentTable['location']) : 'Belum Dipilih';
$storeStatus = get_store_status();
$cartCount = get_cart_count();
$pageTitle = $pageTitle ?? 'Kedai Kopi Djambu - Self Order & AI E-Service';
$currentPage = $currentPage ?? ($_GET['page'] ?? 'home');
$allTables = [];
try {
    $activeOrdersStmt = $pdo->query("SELECT table_number FROM tables WHERE is_active = 1 ORDER BY table_number ASC");
    $allTables = $activeOrdersStmt ? $activeOrdersStmt->fetchAll() : [];
} catch (Throwable $e) {
    $allTables = [];
}
?>
<!DOCTYPE html>
<html class="h-full" lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="assets/img/logo-djambu.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "primary": "#9f3c16",
                        "primary-container": "#bf542c",
                        "brand-primary-hover": "#AB4823",
                        "on-primary": "#ffffff",
                        "primary-fixed": "#ffdbcf",
                        "primary-fixed-dim": "#ffb59c",
                        "on-primary-fixed": "#390c00",
                        "on-primary-fixed-variant": "#822801",
                        "secondary": "#745853",
                        "secondary-container": "#fed7d0",
                        "on-secondary-container": "#795c57",
                        "tertiary": "#7c5400",
                        "tertiary-fixed": "#ffdeae",
                        "on-tertiary-fixed": "#281900",
                        "surface": "#fcf9f5",
                        "surface-subtle": "#F3EDE4",
                        "surface-card": "#FFFFFF",
                        "surface-container": "#f0ede9",
                        "surface-container-low": "#f6f3ef",
                        "surface-container-high": "#eae8e4",
                        "surface-container-lowest": "#ffffff",
                        "surface-variant": "#e5e2de",
                        "text-main": "#241814",
                        "text-muted": "#6E5D53",
                        "border-subtle": "#E8DED3",
                        "outline": "#8a726a",
                        "status-success": "#2D6A4F",
                        "status-success-bg": "#E8F5E9",
                        "status-warning": "#B06500",
                        "status-warning-bg": "#FFF3E0",
                        "status-promo-text": "#B78103",
                        "status-promo-bg": "#FFF8E1",
                        "status-error": "#BA1A1A",
                        "error": "#ba1a1a",
                        "error-container": "#ffdad6"
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-surface text-text-main font-sans min-h-screen flex flex-col antialiased selection:bg-primary-fixed selection:text-on-primary-fixed" data-csrf="<?= e(csrf_token()) ?>">
<header class="sticky top-0 z-50 bg-surface/90 backdrop-blur-xl border-b border-border-subtle/70 shadow-[0_2px_12px_rgba(62,39,35,0.04)]">
    <div class="max-w-5xl mx-auto h-16 px-4 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <a href="index.php?page=home" class="w-10 h-10 rounded-xl bg-surface-subtle flex items-center justify-center text-primary shadow-sm shrink-0">
                <span class="material-symbols-outlined text-[22px]">coffee</span>
            </a>
            <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-2">
                    <a href="index.php?page=home" class="text-base sm:text-lg font-bold text-text-main truncate leading-tight">Kedai Kopi Djambu</a>
                </div>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <?php if ($storeStatus['can_order']): ?>
                        <span class="inline-block w-2 h-2 rounded-full bg-status-success animate-pulse"></span>
                        <span class="text-[11px] text-status-success font-semibold truncate">Buka • Last Order 01.30 WIB</span>
                    <?php elseif ($storeStatus['is_open']): ?>
                        <span class="inline-block w-2 h-2 rounded-full bg-status-warning"></span>
                        <span class="text-[11px] text-status-warning font-semibold truncate">Last Order Lewat (01.30 WIB)</span>
                    <?php else: ?>
                        <span class="inline-block w-2 h-2 rounded-full bg-status-error"></span>
                        <span class="text-[11px] text-status-error font-semibold truncate">Tutup (Buka 10.00 WIB)</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="openTableModalBtn" class="flex items-center gap-1 bg-surface-subtle hover:bg-surface-variant text-text-main px-2.5 py-1.5 rounded-full border border-border-subtle text-xs font-semibold transition-colors">
                <span class="material-symbols-outlined text-[15px] text-primary">table_restaurant</span>
                <span id="headerTableBadge">Meja <?= e($tableNumber) ?></span>
            </button>
            <a href="index.php?page=cart" aria-label="Lihat Keranjang" class="relative w-9 h-9 rounded-full bg-surface-subtle hover:bg-surface-variant flex items-center justify-center text-primary transition-colors border border-border-subtle">
                <span class="material-symbols-outlined text-[19px]">shopping_bag</span>
                <span id="headerCartBadge" class="<?= $cartCount > 0 ? '' : 'hidden' ?> absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-primary text-on-primary rounded-full text-[10px] font-bold flex items-center justify-center ring-2 ring-surface"><?= (int)$cartCount ?></span>
            </a>
            <a href="index.php?page=prototype" title="Alur Prototipe & Portal Staf" class="w-9 h-9 rounded-full bg-primary/10 hover:bg-primary/20 text-primary flex items-center justify-center transition-colors" aria-label="Alur Prototipe">
                <span class="material-symbols-outlined text-[19px]">account_tree</span>
            </a>
        </div>
    </div>
</header>

<?php if (!$currentTable): ?>
<div class="max-w-5xl mx-auto w-full px-4 pt-3">
    <div class="bg-error-container text-status-error rounded-xl p-3.5 flex items-center justify-between gap-3 border border-status-error/20">
        <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[20px]">qr_code_scanner</span>
            <div class="text-xs sm:text-sm">
                <strong>Kode QR / Nomor Meja tidak dikenali.</strong> Silakan pilih atau masukkan nomor meja aktif Anda secara manual.
            </div>
        </div>
        <button type="button" onclick="openTableModal()" class="shrink-0 px-3 py-1.5 rounded-lg bg-status-error text-white text-xs font-semibold">Pilih Meja</button>
    </div>
</div>
<?php endif; ?>

<?php if ($storeStatus['is_simulated'] || !$storeStatus['can_order']): ?>
<div class="max-w-5xl mx-auto w-full px-4 pt-3">
    <div class="rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 text-xs border <?= $storeStatus['is_simulated'] ? 'bg-status-promo-bg border-status-promo-text/30 text-text-main' : 'bg-status-warning-bg border-status-warning/30 text-text-main' ?>">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px] text-status-warning">schedule</span>
            <span>
                <?php if ($storeStatus['is_simulated']): ?>
                    <strong>Mode Simulasi Jam:</strong> <?= e($storeStatus['current_time']) ?> WIB (<?= e($storeStatus['countdown_text']) ?>)
                <?php else: ?>
                    <strong>Info Jam Operasional (<?= e($storeStatus['current_time']) ?> WIB):</strong> <?= e($storeStatus['countdown_text']) ?>. Checkout dinonaktifkan sesuai aturan last order.
                <?php endif; ?>
            </span>
        </div>
        <div class="flex items-center gap-2">
            <?php if (!$storeStatus['can_order']): ?>
                <a href="index.php?page=<?= e($currentPage) ?>&sim_time=20:30" class="px-2.5 py-1 rounded-lg bg-primary text-white font-semibold hover:bg-brand-primary-hover">Simulasikan Jam Buka (20:30)</a>
            <?php endif; ?>
            <?php if ($storeStatus['is_simulated']): ?>
                <a href="index.php?page=<?= e($currentPage) ?>&sim_time=real" class="px-2.5 py-1 rounded-lg bg-surface-card border border-border-subtle font-semibold">Kembali ke Jam Asli</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<main class="flex-1 w-full max-w-5xl mx-auto px-4 pt-4 pb-28">
