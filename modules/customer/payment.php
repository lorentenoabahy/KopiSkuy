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
    return;
}

$remainingSec = max(0, strtotime($order['expires_at']) - time());
$isExpired = ($remainingSec <= 0 || $order['payment_status'] === 'expired' || $order['order_status'] === 'cancelled');
$qrisPayload = (string)($order['qris_payload'] ?: ('QRIS-DJAMBU-' . $order['order_code'] . '-' . (int)$order['total_amount']));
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

        <!-- QRIS Visual Box (Real Scannable QR from qris_payload) -->
        <div class="mt-2 p-4 bg-white rounded-2xl border border-border-subtle flex flex-col items-center shadow-inner w-full max-w-[270px]">
            <div class="w-full flex items-center justify-between mb-2">
                <span class="bg-[#1D3557] text-white px-2 py-0.5 rounded text-[10px] font-bold">QRIS</span>
                <span class="text-[11px] font-bold text-text-main">Kedai Kopi Djambu</span>
                <span class="bg-[#E63946] text-white px-1.5 py-0.5 rounded text-[9px] font-bold">GPN</span>
            </div>
            <div id="qrisQrBox" class="w-48 h-48 bg-white p-1 rounded-lg flex items-center justify-center relative" aria-label="Kode QRIS Dinamis"></div>
            <span class="text-[11px] text-text-muted mt-2">NMID: <?= e(QRIS_NMID) ?></span>
        </div>

        <button type="button" id="downloadQrisBtn" class="mt-3 w-full max-w-[270px] py-2 px-3 rounded-xl border border-border-subtle bg-surface-subtle hover:bg-surface-container text-text-main text-xs font-semibold flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-primary">download</span>
            <span>Simpan QR Code</span>
        </button>

        <p class="text-[11px] text-text-muted text-center mt-3">
            Didukung oleh GoPay, OVO, Dana, ShopeePay, BCA Mobile, Livin', dan semua aplikasi QRIS.
        </p>

        <!-- Tombol Simulasi Pelunasan (OQ-4: Mode Uji Coba / Demo) -->
        <button type="button" id="simulatePaidBtn" <?= $isExpired ? 'disabled' : '' ?>
            class="mt-4 w-full h-12 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-transform <?= $isExpired ? 'bg-surface-container-high text-text-muted cursor-not-allowed' : 'bg-status-success hover:opacity-95 text-white shadow-md active:scale-98' ?>">
            <span class="material-symbols-outlined text-[20px]"><?= $isExpired ? 'timer_off' : 'verified' ?></span>
            <?= $isExpired ? 'QRIS Kedaluwarsa' : 'Bayar Sekarang (Simulasi QRIS Lunas)' ?>
        </button>

        <a href="index.php?page=order-status&code=<?= urlencode($order['order_code']) ?>" class="mt-2.5 text-xs font-semibold text-primary hover:underline">
            Cek Status Pesanan
        </a>
    </div>
</div>

<script src="assets/js/qrcode.min.js"></script>
<script>
(function () {
    var sec = <?= (int)$remainingSec ?>;
    var timerEl = document.getElementById('qrisTimer');
    var payBtn = document.getElementById('simulatePaidBtn');
    var orderCode = <?= json_encode($order['order_code']) ?>;
    var qrisPayload = <?= json_encode($qrisPayload) ?>;

    // Render QRIS dinamis sungguhan dari payload order
    var qrContainer = document.getElementById('qrisQrBox');
    if (qrContainer && typeof window.qrcode === 'function') {
        var qr = window.qrcode(0, 'M');
        qr.addData(qrisPayload);
        qr.make();
        qrContainer.innerHTML = qr.createSvgTag({ scalable: true, margin: 2 });
        var svg = qrContainer.querySelector('svg');
        if (svg) {
            svg.setAttribute('class', 'w-full h-full');
            svg.style.width = '100%';
            svg.style.height = '100%';
        }
    }

    var dlBtn = document.getElementById('downloadQrisBtn');
    if (dlBtn && qrContainer) {
        dlBtn.addEventListener('click', function () {
            var svg = qrContainer.querySelector('svg');
            if (!svg) return;
            var blob = new Blob([svg.outerHTML], { type: 'image/svg+xml;charset=utf-8' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'QRIS-' + orderCode + '.svg';
            a.click();
            URL.revokeObjectURL(url);
        });
    }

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
        var defaultPayHtml = payBtn.innerHTML;
        payBtn.addEventListener('click', async function () {
            payBtn.disabled = true;
            payBtn.textContent = 'Memverifikasi Pembayaran...';
            try {
                var data = await window.apiPost('api/payment_action.php', {
                    action: 'simulate_paid',
                    order_code: orderCode
                });
                if (!data || !data.ok) {
                    window.showToast((data && data.message) || 'Gagal memverifikasi pembayaran', true);
                    payBtn.disabled = false;
                    payBtn.innerHTML = defaultPayHtml;
                    return;
                }
                window.location.href = data.redirect;
            } catch (err) {
                window.showToast('Gagal menghubungi server.', true);
                payBtn.disabled = false;
                payBtn.innerHTML = defaultPayHtml;
            }
        });
    }
})();
</script>
