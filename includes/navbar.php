<?php
// includes/navbar.php
declare(strict_types=1);

$currentPage = $currentPage ?? ($_GET['page'] ?? 'home');
$activeOrderCode = $_SESSION['last_order_code'] ?? null;
?>
<?php if ($currentPage !== 'assistant'): ?>
<div class="fixed bottom-20 right-4 z-40">
    <a href="index.php?page=assistant" class="flex items-center gap-2 bg-primary hover:bg-brand-primary-hover text-white px-4 py-2.5 rounded-full shadow-[0_8px_24px_rgba(62,39,35,0.22)] transition-transform active:scale-95 border-2 border-white">
        <span class="material-symbols-outlined text-[18px] text-tertiary-fixed" style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
        <span class="text-xs font-bold">Tanya AI</span>
    </a>
</div>
<?php endif; ?>

<nav class="fixed bottom-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-t border-border-subtle px-2 py-2 shadow-[0_-4px_16px_rgba(62,39,35,0.05)]">
    <div class="max-w-5xl mx-auto grid grid-cols-5 gap-1 text-center">
        <a href="index.php?page=home" class="flex flex-col items-center py-1 rounded-xl <?= $currentPage === 'home' ? 'text-primary font-bold' : 'text-text-muted hover:text-text-main' ?>">
            <span class="material-symbols-outlined text-[22px]">home</span>
            <span class="text-[11px] mt-0.5">Beranda</span>
        </a>
        <a href="index.php?page=menu" class="flex flex-col items-center py-1 rounded-xl <?= $currentPage === 'menu' ? 'text-primary font-bold' : 'text-text-muted hover:text-text-main' ?>">
            <span class="material-symbols-outlined text-[22px]">restaurant_menu</span>
            <span class="text-[11px] mt-0.5">Menu</span>
        </a>
        <a href="index.php?page=cart" class="flex flex-col items-center py-1 rounded-xl relative <?= $currentPage === 'cart' ? 'text-primary font-bold' : 'text-text-muted hover:text-text-main' ?>">
            <span class="material-symbols-outlined text-[22px]">shopping_bag</span>
            <span class="text-[11px] mt-0.5">Keranjang</span>
        </a>
        <a href="index.php?page=order-status<?= $activeOrderCode ? '&code=' . urlencode((string)$activeOrderCode) : '' ?>" class="flex flex-col items-center py-1 rounded-xl relative <?= in_array($currentPage, ['order-status', 'payment'], true) ? 'text-primary font-bold' : 'text-text-muted hover:text-text-main' ?>">
            <span class="material-symbols-outlined text-[22px]">receipt_long</span>
            <span class="text-[11px] mt-0.5">Pesanan</span>
        </a>
        <a href="index.php?page=reservation" class="flex flex-col items-center py-1 rounded-xl <?= $currentPage === 'reservation' ? 'text-primary font-bold' : 'text-text-muted hover:text-text-main' ?>">
            <span class="material-symbols-outlined text-[22px]">event_seat</span>
            <span class="text-[11px] mt-0.5">Reservasi</span>
        </a>
    </div>
</nav>
