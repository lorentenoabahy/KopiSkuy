<?php
// modules/customer/payment.php (SCR-05: Pembayaran QRIS Dinamis)
declare(strict_types=1);

$orderCode = trim((string)($_GET['code'] ?? ($_SESSION['last_order_code'] ?? '')));
$order = null;
if ($orderCode !== '') {
    $stmt = $pdo->prepare(
        'SELECT o.*, t.table_number, t.location, p.status AS payment_status, p.expires_at, p.qris_payload
         FROM orders o
         JOIN tables t ON t.id = o.table_id
         JOIN payments p ON p.order_id = o.id
         WHERE o.order_code = :code LIMIT 1'
    );
    $stmt->execute([':code' => $orderCode]);
    $order = $stmt->fetch();
}

if (!$order): ?>
    <div class="max-w-md mx-auto bg-surface-card rounded-2xl p-6 text-center border border-border-subtle shadow-sm">
        <span class="material-symbols-outlined text-[40px] text-text-muted">receipt_long</span>
        <h2 class="text-base font-bold text-text-main mt-2">Nota Pembayaran Tidak Ditemukan</h2>
        <p class="text-xs text-text-muted mt-1">Silakan buat pesanan baru dari menu terlebih dahulu.</p>
        <a href="index.php?page=menu" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold">Lihat Menu</a>
    </div>
<?php return; endif;

if ($order['payment_status'] === 'paid') {
    echo '<script>window.location.href = "index.php?page=order-status&code=' . urlencode($order['order_code']) . '";</script>';
}

$remainingSec = max(0, strtotime($order['expires_at']) - time());
?>
<div class="max-w-md mx-auto flex flex-col gap-4">
    <div class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm flex flex-col items-center">
        <div class="w-full flex items-center justify-between pb-3 border-b border-border-subtle text-xs">
            <div class="flex items-center gap-1.5">
                <span class="text-text-muted">Pesanan</span>
                <span class="font-bold text-text-main bg-surface-subtle px-2 py-0.5 rounded-md">#<?= e($order['order_code']) ?></span>
            </div>
            <div class="flex items-center gap-1 text-text-muted">
                <span class="material-symbols-outlined text-[16px] text-tertiary">timer</span>
                <span>Batas Bayar</span>
                <span id="qrisTimer" class="font-bold text-primary text-sm"><?= gmdate('i:s', $remainingSec) ?></span>
            </div>
        </div>

        <div class="pt-4 pb-2 text-center w-full">
            <span class="text-[11px] font-bold uppercase tracking-wider text-text-muted">Total Pembayaran</span>
            <div class="flex items-center justify-center gap-2 mt-1">
                <span class="text-2xl font-extrabold text-text-main"><?= format_rupiah($order['total_amount']) ?></span>
                <button type="button" onclick="copyNominalAmount('<?= (int)$order['total_amount'] ?>')" class="p-1.5 rounded-lg bg-surface-subtle text-primary hover:bg-surface-container" title="Salin nominal">
                    <span class="material-symbols-outlined text-[16px]">content_copy</span>
                </button>
            </div>
            <p class="text-xs text-text-muted mt-0.5">Meja <?= e($order['table_number']) ?> • <?= e(format_table_location($order['location'])) ?></p>
        </div>

        <!-- QRIS Visual Box -->
        <div class="mt-2 p-4 bg-white rounded-2xl border border-border-subtle flex flex-col items-center shadow-inner w-full max-w-[270px]">
            <div class="w-full flex items-center justify-between mb-2">
                <span class="bg-[#1D3557] text-white px-2 py-0.5 rounded text-[10px] font-bold">QRIS</span>
                <span class="text-[11px] font-bold text-text-main">Kedai Kopi Djambu</span>
                <span class="bg-[#E63946] text-white px-1.5 py-0.5 rounded text-[9px] font-bold">GPN</span>
            </div>
            <svg class="w-48 h-48" viewBox="0 0 240 240" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Kode QRIS Dinamis">
                <rect x="16" y="16" width="56" height="56" rx="8" fill="#241814"/>
                <rect x="24" y="24" width="40" height="40" rx="4" fill="#ffffff"/>
                <rect x="32" y="32" width="24" height="24" rx="2" fill="#241814"/>
                <rect x="168" y="16" width="56" height="56" rx="8" fill="#241814"/>
                <rect x="176" y="24" width="40" height="40" rx="4" fill="#ffffff"/>
                <rect x="184" y="32" width="24" height="24" rx="2" fill="#241814"/>
                <rect x="16" y="168" width="56" height="56" rx="8" fill="#241814"/>
                <rect x="24" y="176" width="40" height="40" rx="4" fill="#ffffff"/>
                <rect x="32" y="184" width="24" height="24" rx="2" fill="#241814"/>
                <rect x="88" y="20" width="12" height="12" rx="2" fill="#241814"/>
                <rect x="108" y="20" width="20" height="10" rx="2" fill="#241814"/>
                <rect x="136" y="20" width="16" height="16" rx="2" fill="#241814"/>
                <rect x="88" y="42" width="10" height="24" rx="2" fill="#241814"/>
                <rect x="108" y="44" width="28" height="10" rx="2" fill="#241814"/>
                <rect x="20" y="88" width="24" height="10" rx="2" fill="#241814"/>
                <rect x="52" y="88" width="24" height="10" rx="2" fill="#241814"/>
                <rect x="84" y="88" width="32" height="10" rx="2" fill="#241814"/>
                <rect x="164" y="88" width="56" height="10" rx="2" fill="#241814"/>
                <rect x="20" y="110" width="16" height="24" rx="2" fill="#241814"/>
                <rect x="44" y="114" width="28" height="12" rx="2" fill="#241814"/>
                <rect x="164" y="112" width="28" height="14" rx="2" fill="#241814"/>
                <rect x="200" y="112" width="20" height="24" rx="2" fill="#241814"/>
                <rect x="88" y="168" width="24" height="12" rx="2" fill="#241814"/>
                <rect x="120" y="168" width="32" height="12" rx="2" fill="#241814"/>
                <rect x="168" y="168" width="44" height="12" rx="2" fill="#241814"/>
                <rect x="88" y="192" width="40" height="12" rx="2" fill="#241814"/>
                <rect x="140" y="192" width="24" height="24" rx="2" fill="#241814"/>
                <rect x="176" y="192" width="44" height="12" rx="2" fill="#241814"/>
                <rect x="96" y="212" width="28" height="12" rx="2" fill="#241814"/>
                <rect x="180" y="212" width="40" height="12" rx="2" fill="#241814"/>
                <circle cx="120" cy="120" r="22" fill="#ffffff"/>
                <circle cx="120" cy="120" r="18" fill="#9f3c16"/>
                <text x="120" y="125" text-anchor="middle" font-size="13" font-weight="800" fill="#ffffff">DJ</text>
            </svg>
            <span class="text-[11px] text-text-muted mt-2">NMID: <?= e(QRIS_NMID) ?></span>
        </div>

        <p class="text-[11px] text-text-muted text-center mt-3">
            Didukung oleh GoPay, OVO, Dana, ShopeePay, BCA Mobile, Livin', dan semua aplikasi QRIS.
        </p>

        <!-- Tombol Simulasi Pelunasan (OQ-4: Mode Uji Coba / Demo XAMPP) -->
        <button type="button" id="simulatePaidBtn"
            class="mt-4 w-full h-12 rounded-xl bg-status-success hover:opacity-95 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md active:scale-98 transition-transform">
            <span class="material-symbols-outlined text-[20px]">verified</span>
            Bayar Sekarang (Simulasi QRIS Lunas)
        </button>

        <a href="index.php?page=order-status&code=<?= urlencode($order['order_code']) ?>" class="mt-2.5 text-xs font-semibold text-primary hover:underline">
            Cek Status Pesanan
        </a>
    </div>
</div>

<script>
(function () {
    var sec = <?= (int)$remainingSec ?>;
    var timerEl = document.getElementById('qrisTimer');
    var payBtn = document.getElementById('simulatePaidBtn');
    var orderCode = <?= json_encode($order['order_code']) ?>;

    var iv = setInterval(function () {
        if (sec <= 0) {
            clearInterval(iv);
            if (timerEl) timerEl.textContent = '00:00';
            if (payBtn) {
                payBtn.disabled = true;
                payBtn.className = 'mt-4 w-full h-12 rounded-xl bg-surface-container-high text-text-muted font-bold text-sm cursor-not-allowed';
                payBtn.textContent = 'QRIS Kedaluwarsa';
            }
            return;
        }
        sec--;
        var m = String(Math.floor(sec / 60)).padStart(2, '0');
        var s = String(sec % 60).padStart(2, '0');
        if (timerEl) timerEl.textContent = m + ':' + s;
    }, 1000);

    window.copyNominalAmount = function (val) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(val);
        }
        if (window.showToast) window.showToast('Nominal Rp' + Number(val).toLocaleString('id-ID') + ' disalin');
    };

    if (payBtn) {
        payBtn.addEventListener('click', async function () {
            payBtn.disabled = true;
            payBtn.textContent = 'Memverifikasi Pembayaran...';
            try {
                var res = await fetch('api/payment_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.getCsrfToken() },
                    body: JSON.stringify({ action: 'simulate_paid', order_code: orderCode, csrf_token: window.getCsrfToken() })
                });
                var data = await res.json();
                if (!res.ok || !data.ok) {
                    window.showToast(data.message || 'Gagal memverifikasi pembayaran', true);
                    payBtn.disabled = false;
                    return;
                }
                window.location.href = data.redirect;
            } catch (err) {
                window.showToast('Gagal menghubungi server.', true);
                payBtn.disabled = false;
            }
        });
    }
})();
</script>
