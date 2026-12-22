<?php
// modules/customer/qr_tables.php - Generator & Uji Scan QR Pemesanan per Meja
declare(strict_types=1);

$tables = $pdo->query('SELECT * FROM tables WHERE is_active = 1 ORDER BY table_number ASC')->fetchAll();
$originBase = app_origin_url();
?>
<div class="flex flex-col gap-5">
    <section class="bg-surface-card rounded-2xl p-5 border border-border-subtle shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-primary">Zero-Friction Table QR</span>
            <h2 class="text-xl font-extrabold text-text-main mt-0.5">QR Code Pemesanan Meja</h2>
            <p class="text-xs text-text-muted mt-1">
                Scan QR di bawah menggunakan kamera HP atau klik tombol meja untuk membuka sesi pemesanan otomatis di meja tersebut.
            </p>
        </div>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-text-main text-white text-xs font-bold flex items-center gap-1.5 print:hidden">
            <span class="material-symbols-outlined text-[16px]">print</span> Cetak QR Meja
        </button>
    </section>

    <section class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <?php foreach ($tables as $tbl): ?>
            <?php
            $qrTarget = $originBase . '/index.php?page=home&qr=' . urlencode($tbl['qr_token']);
            $isCurrent = ($currentTable && $currentTable['table_number'] === $tbl['table_number']);
            ?>
            <article class="bg-surface-card rounded-2xl p-4 border <?= $isCurrent ? 'border-primary ring-2 ring-primary/20' : 'border-border-subtle' ?> shadow-sm flex flex-col items-center text-center gap-2.5">
                <div class="w-full flex items-center justify-between text-xs">
                    <span class="font-extrabold text-text-main">Meja <?= e($tbl['table_number']) ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-surface-subtle text-[10px] font-semibold text-text-muted"><?= e(format_table_location($tbl['location'])) ?></span>
                </div>
                <div class="table-qr-box w-36 h-36 bg-white p-2 rounded-xl border border-border-subtle flex items-center justify-center" data-qr-url="<?= e($qrTarget) ?>"></div>
                <p class="text-[10px] text-text-muted break-all line-clamp-1"><?= e($tbl['qr_token']) ?></p>
                <a href="index.php?page=home&qr=<?= urlencode($tbl['qr_token']) ?>" class="w-full py-2 rounded-xl bg-primary hover:bg-brand-primary-hover text-white text-xs font-bold print:hidden">
                    Scan / Buka Meja <?= e($tbl['table_number']) ?>
                </a>
            </article>
        <?php endforeach; ?>
    </section>
</div>

<script src="assets/js/qrcode.min.js"></script>
<script>
(function () {
    if (typeof window.qrcode !== 'function') return;
    document.querySelectorAll('.table-qr-box').forEach(function (box) {
        var url = box.getAttribute('data-qr-url');
        if (!url) return;
        var qr = window.qrcode(0, 'M');
        qr.addData(url);
        qr.make();
        box.innerHTML = qr.createSvgTag({ scalable: true, margin: 1 });
        var svg = box.querySelector('svg');
        if (svg) {
            svg.style.width = '100%';
            svg.style.height = '100%';
        }
    });
})();
</script>
