<?php
// modules/customer/cart.php (SCR-04: Keranjang & Konfirmasi Checkout)
declare(strict_types=1);

$summary = calculate_cart_summary($pdo);
$canCheckout = $storeStatus['can_order'] && !$summary['has_unavailable'] && !empty($summary['items']) && ($currentTable !== null);
$idempotencyKey = bin2hex(random_bytes(16));
?>
<div class="flex flex-col gap-4 max-w-2xl mx-auto">
    <!-- Alert Konfirmasi Meja -->
    <section class="bg-primary-fixed/40 rounded-2xl p-4 border border-primary/20 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">table_restaurant</span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-text-muted uppercase">Konfirmasi Antaran Meja</p>
                <p class="text-sm sm:text-base font-bold text-text-main">
                    Pesanan diantar ke: <span class="text-primary">Meja <?= e($tableNumber) ?></span> (<?= e($tableLocationLabel) ?>)
                </p>
            </div>
        </div>
        <button type="button" onclick="openTableModal()" class="shrink-0 px-3 py-1.5 rounded-xl bg-white border border-border-subtle text-xs font-bold text-primary hover:bg-surface-subtle">
            Ganti Meja
        </button>
    </section>

    <?php if ($summary['has_price_changed']): ?>
        <div class="bg-status-warning-bg text-status-warning rounded-xl p-3 text-xs font-semibold border border-status-warning/20">
            Perhatian: Harga beberapa menu telah diperbarui otomatis sesuai daftar menu terbaru kedai.
        </div>
    <?php endif; ?>

    <?php if ($summary['has_unavailable']): ?>
        <div class="bg-error-container text-status-error rounded-xl p-3 text-xs font-semibold border border-status-error/20">
            Ada menu di keranjang yang baru saja habis (ditandai "Habis"). Hapus item tersebut agar dapat melanjutkan pembayaran.
        </div>
    <?php endif; ?>

    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-text-main">Daftar Pesanan</h2>
        <span class="text-xs font-semibold text-text-muted bg-surface-container px-3 py-1 rounded-full">
            <?= (int)$summary['item_count'] ?> Item
        </span>
    </div>

    <?php if (empty($summary['items'])): ?>
        <section class="bg-surface-card rounded-2xl p-8 text-center border border-border-subtle shadow-sm">
            <span class="material-symbols-outlined text-[42px] text-text-muted">shopping_bag</span>
            <h3 class="text-base font-bold text-text-main mt-2">Keranjang Masih Kosong</h3>
            <p class="text-xs text-text-muted mt-1">Yuk pilih kopi, mocktail, atau camilan nugas favoritmu dulu.</p>
            <div class="flex justify-center gap-2 mt-4">
                <a href="index.php?page=menu" class="px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold">Jelajah Menu</a>
                <a href="index.php?page=assistant" class="px-5 py-2.5 rounded-xl bg-surface-subtle text-text-main border border-border-subtle text-xs font-bold">Tanya Djambu AI</a>
            </div>
        </section>
    <?php else: ?>
        <section class="flex flex-col gap-3">
            <?php foreach ($summary['items'] as $item): ?>
                <article class="bg-surface-card rounded-2xl p-3.5 border border-border-subtle shadow-sm flex flex-col gap-3 <?= $item['is_available'] ? '' : 'opacity-70 border-status-error/50' ?>">
                    <div class="flex items-start gap-3">
                        <img src="<?= e($item['image_url'] ?: 'public/assets/images/kopi-susu-aren.jpg') ?>" alt="<?= e($item['name']) ?>" class="w-[72px] h-[72px] rounded-lg object-cover shrink-0 bg-surface-container <?= $item['is_available'] ? '' : 'grayscale' ?>">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm sm:text-base font-bold text-text-main truncate"><?= e($item['name']) ?></h3>
                                <button type="button" onclick="removeCartItem('<?= e($item['cart_key']) ?>')" class="text-text-muted hover:text-status-error p-1" title="Hapus item">
                                    <span class="material-symbols-outlined text-[19px]">delete</span>
                                </button>
                            </div>
                            <?php if ($item['variant_name']): ?>
                                <p class="text-xs text-text-muted mt-0.5"><?= e($item['variant_name']) ?></p>
                            <?php endif; ?>
                            <?php if ($item['note'] !== ''): ?>
                                <p class="inline-flex items-center gap-1 text-[11px] bg-surface-container px-2 py-0.5 rounded mt-1 text-text-muted italic">
                                    <span class="material-symbols-outlined text-[13px] text-primary">edit_note</span>
                                    "<?= e($item['note']) ?>"
                                </p>
                            <?php endif; ?>
                            <?php if (!$item['is_available']): ?>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-error-container text-status-error text-[11px] font-bold">Stok Habis - Hapus untuk lanjut</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-border-subtle/50">
                        <span class="text-sm font-bold text-primary"><?= format_rupiah($item['line_subtotal']) ?></span>
                        <div class="flex items-center gap-2 bg-surface-container rounded-full p-1">
                            <button type="button" onclick="updateCartQty('<?= e($item['cart_key']) ?>', -1)" class="w-7 h-7 rounded-full bg-white flex items-center justify-center text-text-main shadow-xs">
                                <span class="material-symbols-outlined text-[16px]">remove</span>
                            </button>
                            <span class="text-sm font-bold px-2 min-w-[24px] text-center"><?= (int)$item['quantity'] ?></span>
                            <button type="button" onclick="updateCartQty('<?= e($item['cart_key']) ?>', 1)" class="w-7 h-7 rounded-full bg-primary text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[16px]">add</span>
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="flex justify-center">
            <a href="index.php?page=menu" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-surface-subtle text-primary text-xs font-bold border border-border-subtle">
                <span class="material-symbols-outlined text-[17px]">add_circle</span> Tambah Menu Lainnya
            </a>
        </div>

        <!-- Nama & Catatan -->
        <section class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex flex-col gap-3">
            <div>
                <label for="customerName" class="text-xs font-bold text-text-main block mb-1">Nama Pemesan (Opsional)</label>
                <input id="customerName" type="text" maxlength="80" placeholder="Misal: Rani / Meja <?= e($tableNumber) ?>" class="w-full h-10 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            <div>
                <label for="kitchenNote" class="text-xs font-bold text-text-main block mb-1">Catatan Tambahan untuk Barista / Dapur</label>
                <textarea id="kitchenNote" rows="2" maxlength="250" placeholder="Misal: tolong es dipisah atau antarkan bersamaan..." class="w-full p-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary resize-none"></textarea>
            </div>
        </section>

        <!-- Ringkasan Pembayaran -->
        <section class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex flex-col gap-2.5">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-text-main">Ringkasan Pembayaran</span>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-status-success-bg text-status-success">Harga Nett</span>
            </div>
            <div class="flex items-center justify-between text-sm text-text-muted">
                <span>Subtotal (<?= (int)$summary['item_count'] ?> item)</span>
                <span class="font-semibold text-text-main"><?= format_rupiah($summary['subtotal']) ?></span>
            </div>
            <div class="flex items-center justify-between text-sm text-text-muted">
                <span>Biaya Layanan Meja</span>
                <span class="font-semibold text-status-success">Gratis (Rp0)</span>
            </div>
            <div class="h-px bg-border-subtle my-1"></div>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-bold text-text-main">Total Tagihan</p>
                    <p class="text-[11px] text-text-muted">Dihitung aman dari server</p>
                </div>
                <span class="text-xl font-extrabold text-primary"><?= format_rupiah($summary['total']) ?></span>
            </div>

            <button type="button" id="checkoutBtn" <?= $canCheckout ? '' : 'disabled' ?>
                class="mt-2 w-full h-12 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-all <?= $canCheckout ? 'bg-primary hover:bg-brand-primary-hover text-white shadow-md active:scale-98' : 'bg-surface-container-high text-text-muted cursor-not-allowed' ?>">
                <span class="material-symbols-outlined text-[20px]">qr_code_2</span>
                <?php if (!$storeStatus['can_order']): ?>
                    Batas Last Order 01.30 WIB Telah Berakhir
                <?php elseif ($summary['has_unavailable']): ?>
                    Hapus Item Habis Dahulu
                <?php else: ?>
                    Bayar Sekarang via QRIS • <?= format_rupiah($summary['total']) ?>
                <?php endif; ?>
            </button>
        </section>
    <?php endif; ?>
</div>

<script>
(function () {
    var idemKey = <?= json_encode($idempotencyKey) ?>;

    window.updateCartQty = async function (cartKey, delta) {
        var res = await fetch('api/cart_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.getCsrfToken() },
            body: JSON.stringify({ action: 'update_qty', cart_key: cartKey, delta: delta, csrf_token: window.getCsrfToken() })
        });
        var data = await res.json();
        if (data.ok) window.location.reload();
        else window.showToast(data.message || 'Gagal memperbarui keranjang', true);
    };

    window.removeCartItem = async function (cartKey) {
        var res = await fetch('api/cart_action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.getCsrfToken() },
            body: JSON.stringify({ action: 'remove', cart_key: cartKey, csrf_token: window.getCsrfToken() })
        });
        var data = await res.json();
        if (data.ok) window.location.reload();
    };

    var checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn && !checkoutBtn.disabled) {
        checkoutBtn.addEventListener('click', async function () {
            checkoutBtn.disabled = true;
            checkoutBtn.textContent = 'Membuat Nota QRIS...';
            try {
                var res = await fetch('api/cart_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.getCsrfToken() },
                    body: JSON.stringify({
                        action: 'checkout',
                        idempotency_key: idemKey,
                        customer_name: (document.getElementById('customerName') || {}).value || '',
                        customer_notes: (document.getElementById('kitchenNote') || {}).value || '',
                        csrf_token: window.getCsrfToken()
                    })
                });
                var data = await res.json();
                if (!res.ok || !data.ok) {
                    window.showToast(data.message || 'Checkout gagal', true);
                    checkoutBtn.disabled = false;
                    return;
                }
                window.location.href = data.redirect;
            } catch (err) {
                window.showToast('Terjadi kesalahan jaringan.', true);
                checkoutBtn.disabled = false;
            }
        });
    }
})();
</script>
