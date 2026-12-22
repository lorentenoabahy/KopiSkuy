<?php
// modules/customer/order_status.php (SCR-06: Live Tracker Status Pesanan)
declare(strict_types=1);

$orderCode = trim((string)($_GET['code'] ?? ($_SESSION['last_order_code'] ?? '')));

if ($orderCode === '') {
    // Fallback ke pesanan aktif terbaru di meja ini jika ada
    $stmtLast = $pdo->prepare(
        "SELECT o.order_code FROM orders o
         WHERE o.table_id = :tid AND o.order_status != 'cancelled'
         ORDER BY o.id DESC LIMIT 1"
    );
    $stmtLast->execute([':tid' => (int)($currentTable['id'] ?? 0)]);
    $found = $stmtLast->fetchColumn();
    if ($found) {
        $orderCode = (string)$found;
    }
}

$order = null;
$orderItems = [];
if ($orderCode !== '') {
    $stmt = $pdo->prepare(
        'SELECT o.*, t.table_number, t.location, p.status AS payment_status
         FROM orders o
         JOIN tables t ON t.id = o.table_id
         LEFT JOIN payments p ON p.order_id = o.id
         WHERE o.order_code = :code LIMIT 1'
    );
    $stmt->execute([':code' => $orderCode]);
    $order = $stmt->fetch();

    if ($order) {
        $stmtItems = $pdo->prepare(
            'SELECT oi.*, m.name AS menu_name, v.variant_name
             FROM order_items oi
             JOIN menu_items m ON m.id = oi.menu_item_id
             LEFT JOIN menu_variants v ON v.id = oi.variant_id
             WHERE oi.order_id = :oid'
        );
        $stmtItems->execute([':oid' => (int)$order['id']]);
        $orderItems = $stmtItems->fetchAll();
    }
}

if (!$order): ?>
    <div class="max-w-md mx-auto bg-surface-card rounded-2xl p-6 text-center border border-border-subtle shadow-sm">
        <span class="material-symbols-outlined text-[42px] text-text-muted">hourglass_empty</span>
        <h2 class="text-base font-bold text-text-main mt-2">Belum Ada Pesanan Aktif</h2>
        <p class="text-xs text-text-muted mt-1">Pesan menu favoritmu dari Meja <?= e($tableNumber) ?> untuk melacak proses racikan barista secara langsung.</p>
        <a href="index.php?page=menu" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold">Pesan Menu Sekarang</a>
    </div>
<?php return; endif; ?>

<div id="orderTrackerRoot" data-order-code="<?= e($order['order_code']) ?>" class="max-w-xl mx-auto flex flex-col gap-4">
    <!-- Live Order Header -->
    <section class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-primary"></span>
                </span>
                <span class="text-[11px] font-bold uppercase tracking-wider text-primary">Live Tracker Dapur</span>
            </div>
            <button type="button" id="btnRefreshOrder" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-subtle text-xs font-semibold text-text-main hover:bg-surface-container">
                <span class="material-symbols-outlined text-[14px]">refresh</span> Refresh
            </button>
        </div>
        <div class="mt-3 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-text-main">#<?= e($order['order_code']) ?></h2>
                <p class="text-xs text-text-muted mt-0.5 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px] text-primary">table_restaurant</span>
                    Meja <?= e($order['table_number']) ?> • <?= e(format_table_location($order['location'])) ?>
                </p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold <?= ($order['payment_status'] === 'paid') ? 'bg-status-success-bg text-status-success' : 'bg-status-warning-bg text-status-warning' ?>">
                <?= ($order['payment_status'] === 'paid') ? 'QRIS Lunas' : 'Belum Bayar' ?>
            </span>
        </div>
        <?php if ($order['order_status'] === 'pending_payment'): ?>
            <div class="mt-3">
                <a href="index.php?page=payment&code=<?= urlencode($order['order_code']) ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold">
                    <span class="material-symbols-outlined text-[16px]">qr_code_2</span> Lanjutkan Pembayaran QRIS
                </a>
            </div>
        <?php endif; ?>
    </section>

    <!-- Wait Time Estimate Card -->
    <section class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm relative overflow-hidden">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-text-muted">Estimasi Waktu Siap</span>
            <?php
            $initialStatusLabel = match ($order['order_status']) {
                'pending_payment' => 'Menunggu Pembayaran QRIS',
                'received'        => 'Pesanan Diterima Dapur',
                'processing'      => 'Sedang Diracik Barista',
                'ready'           => 'Siap Diantar ke Meja',
                'completed'       => 'Pesanan Selesai',
                'cancelled'       => 'Pesanan Dibatalkan',
                default           => $order['order_status'],
            };
            ?>
            <span id="liveStatusLabel" class="text-xs font-bold text-primary"><?= e($initialStatusLabel) ?></span>
        </div>
        <div class="flex items-baseline gap-2 my-1">
            <span id="liveEstimatedMinutes" class="text-3xl font-extrabold text-primary">~ <?= (int)$order['estimated_minutes'] ?> Menit</span>
        </div>
        <p id="liveStatusDesc" class="text-xs text-text-main"></p>
        <p id="liveQueueAhead" class="text-xs font-semibold text-text-muted mt-1"></p>
        <div class="mt-3 w-full bg-surface-container-high h-2 rounded-full overflow-hidden">
            <div id="liveProgressBar" class="bg-primary h-full rounded-full transition-all duration-500" style="width: 33%;"></div>
        </div>
    </section>

    <!-- 3-Step Interactive Progress Stepper -->
    <section class="bg-surface-card rounded-2xl p-4 border border-border-subtle shadow-sm flex flex-col gap-4">
        <h3 class="text-sm font-bold text-text-main">Status Pengerjaan Dapur</h3>
        <div class="flex flex-col gap-4">
            <div id="stepRow1" class="flex items-start gap-3">
                <div id="stepIcon1" class="w-7 h-7 rounded-full bg-surface-container-high text-text-muted flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-text-main">1. Pesanan Diterima</p>
                        <span id="stepBadge1" class="text-[11px] font-semibold text-text-muted">Menunggu</span>
                    </div>
                    <p class="text-xs text-text-muted">Pembayaran QRIS terverifikasi dan tiket masuk ke bar/dapur.</p>
                </div>
            </div>
            <div id="stepRow2" class="flex items-start gap-3 opacity-50">
                <div id="stepIcon2" class="w-7 h-7 rounded-full bg-surface-container-high text-text-muted flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">local_cafe</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-text-main">2. Sedang Diracik Barista</p>
                        <span id="stepBadge2" class="text-[11px] font-semibold text-text-muted">Menunggu</span>
                    </div>
                    <p class="text-xs text-text-muted">Barista sedang menyeduh kopi dan menyiapkan kudapan.</p>
                </div>
            </div>
            <div id="stepRow3" class="flex items-start gap-3 opacity-50">
                <div id="stepIcon3" class="w-7 h-7 rounded-full bg-surface-container-high text-text-muted flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">room_service</span>
                </div>
                <div class="flex-1">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-text-main">3. Siap Diantar ke Meja</p>
                        <span id="stepBadge3" class="text-[11px] font-semibold text-text-muted">Menunggu</span>
                    </div>
                    <p class="text-xs text-text-muted">Pesanan diantar langsung ke Meja <?= e($order['table_number']) ?>.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- WiFi Comfort Card -->
    <section class="bg-status-warning-bg rounded-2xl p-4 border border-status-warning/20 flex items-center gap-3">
        <div class="w-10 h-10 rounded-full bg-status-promo-bg text-status-warning flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]">wifi</span>
        </div>
        <div class="text-xs">
            <p class="font-bold text-status-warning">Nongkrong &amp; Nugas Nyaman</p>
            <p class="text-text-main mt-0.5">WiFi: <strong><?= e(CAFE_WIFI_SSID) ?></strong> • Sandi: <code class="bg-white px-1.5 py-0.5 rounded font-bold text-primary"><?= e(CAFE_WIFI_PASS) ?></code></p>
        </div>
    </section>

    <!-- Digital Receipt Accordion -->
    <section class="bg-surface-card rounded-2xl border border-border-subtle shadow-sm overflow-hidden">
        <details open>
            <summary class="p-4 flex items-center justify-between cursor-pointer list-none font-bold text-sm text-text-main">
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[20px]">receipt_long</span>
                    Rincian Nota Digital (<?= count($orderItems) ?> item)
                </span>
                <span class="text-primary font-extrabold"><?= format_rupiah($order['total_amount']) ?></span>
            </summary>
            <div class="px-4 pb-4 pt-1 border-t border-border-subtle/60 flex flex-col gap-2 text-xs">
                <?php foreach ($orderItems as $it): ?>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-text-main"><?= (int)$it['quantity'] ?>x <?= e($it['menu_name']) ?></p>
                            <?php if ($it['variant_name']): ?>
                                <p class="text-text-muted"><?= e($it['variant_name']) ?></p>
                            <?php endif; ?>
                            <?php if ($it['item_note']): ?>
                                <p class="italic text-text-muted">"<?= e($it['item_note']) ?>"</p>
                            <?php endif; ?>
                        </div>
                        <span class="font-bold text-text-main shrink-0"><?= format_rupiah($it['item_subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!empty($order['customer_notes'])): ?>
                    <div class="mt-1 pt-2 border-t border-border-subtle/50 text-text-muted">
                        Catatan meja: <em>"<?= e($order['customer_notes']) ?>"</em>
                    </div>
                <?php endif; ?>
            </div>
        </details>
    </section>
</div>

<script src="assets/js/order_status.js"></script>
