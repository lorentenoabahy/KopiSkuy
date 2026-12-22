<?php
// includes/footer.php
declare(strict_types=1);
?>
</main>

<!-- Modal Pilih / Ganti Meja Manual (OQ-11) -->
<div id="tableModal" class="hidden fixed inset-0 z-[70] bg-black/40 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-surface-card w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 shadow-2xl border border-border-subtle">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-base font-bold text-text-main">Pilih atau Ganti Meja</h3>
                <p class="text-xs text-text-muted">Pesanan akan diantar langsung ke meja yang Anda pilih.</p>
            </div>
            <button type="button" onclick="closeTableModal()" class="w-8 h-8 rounded-full bg-surface-subtle flex items-center justify-center text-text-muted hover:text-text-main">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <div class="grid grid-cols-4 gap-2 mb-4">
            <?php foreach (($allTables ?? []) as $tbl): ?>
                <button type="button" onclick="selectTableNumber('<?= e($tbl['table_number']) ?>')"
                    class="py-2.5 px-2 rounded-xl border text-center font-bold text-sm transition-all <?= ($tableNumber === $tbl['table_number']) ? 'bg-primary text-white border-primary shadow-sm' : 'bg-surface-container-low text-text-main border-border-subtle hover:border-primary' ?>">
                    <?= e($tbl['table_number']) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <form id="manualTableForm" class="flex gap-2">
            <input type="text" id="manualTableInput" placeholder="Atau ketik no. meja (mis. 07)" class="flex-1 h-10 px-3 rounded-xl bg-surface-container-low border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary">
            <button type="submit" class="px-4 h-10 rounded-xl bg-primary text-white text-xs font-bold hover:bg-brand-primary-hover">Simpan</button>
        </form>
        <p id="tableModalMsg" class="text-xs mt-2 hidden"></p>
        <div class="mt-3 pt-3 border-t border-border-subtle flex items-center justify-between text-xs">
            <span class="text-text-muted">Ingin scan/cetak stiker QR meja?</span>
            <a href="index.php?page=qr-meja" class="font-bold text-primary hover:underline">Buka QR Meja →</a>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="djambuToast" class="hidden fixed top-20 left-1/2 -translate-x-1/2 z-[80] bg-text-main text-white px-4 py-2.5 rounded-full shadow-lg text-xs font-semibold flex items-center gap-2">
    <span class="material-symbols-outlined text-[16px] text-tertiary-fixed">check_circle</span>
    <span id="djambuToastText">Berhasil ditambahkan</span>
</div>

<?php include __DIR__ . '/navbar.php'; ?>
<script src="assets/js/main.js"></script>
</body>
</html>
