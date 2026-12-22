<?php
// modules/customer/menu.php (SCR-02 Katalog Menu & SCR-03 Drawer Varian)
declare(strict_types=1);

$categories = $pdo->query('SELECT * FROM menu_categories ORDER BY sort_order ASC')->fetchAll();
$itemsRaw = $pdo->query(
    'SELECT m.*, c.slug AS category_slug, c.name AS category_name
     FROM menu_items m
     JOIN menu_categories c ON c.id = m.category_id
     ORDER BY c.sort_order ASC, m.id ASC'
)->fetchAll();

$variantsRaw = $pdo->query('SELECT * FROM menu_variants ORDER BY id ASC')->fetchAll();
$variantsByItem = [];
foreach ($variantsRaw as $v) {
    $variantsByItem[(int)$v['menu_item_id']][] = [
        'id' => (int)$v['id'],
        'variant_name' => $v['variant_name'],
        'additional_price' => (float)$v['additional_price'],
    ];
}

$itemsByCat = [];
$minPrice = 10000;
$maxPrice = 20000;
foreach ($itemsRaw as $it) {
    $p = (int)$it['base_price'];
    if ($p < $minPrice) $minPrice = $p;
    if ($p > $maxPrice) $maxPrice = $p;
    $itemsByCat[$it['category_slug']][] = $it;
}
?>
<div class="flex flex-col gap-4">
    <!-- Sticky Search & Budget Filter -->
    <section class="sticky top-16 z-30 bg-surface/95 backdrop-blur-md pt-2 pb-3 border-b border-border-subtle/60">
        <div class="flex flex-col gap-2.5">
            <div class="relative flex items-center">
                <span class="material-symbols-outlined absolute left-3.5 text-text-muted text-[20px]">search</span>
                <input id="menuSearchInput" type="text" placeholder="Cari kopi, mocktail, matcha, indomie..." class="w-full h-11 pl-10 pr-10 rounded-full bg-surface-card border border-border-subtle text-sm focus:outline-none focus:ring-2 focus:ring-primary shadow-xs">
                <button id="clearSearchBtn" type="button" class="hidden absolute right-3 text-text-muted hover:text-text-main">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>
            <div class="bg-surface-container-low p-3 rounded-xl border border-border-subtle/70">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-semibold text-text-muted flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-primary">account_balance_wallet</span>
                        Filter Budget Maksimal
                    </span>
                    <span id="budgetValueLabel" class="font-bold text-primary">Maks: <?= format_rupiah($maxPrice) ?></span>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-text-muted">
                    <span><?= format_rupiah($minPrice) ?></span>
                    <input id="budgetSlider" type="range" min="<?= (int)$minPrice ?>" max="<?= (int)$maxPrice ?>" step="1000" value="<?= (int)$maxPrice ?>" class="w-full accent-primary cursor-pointer">
                    <span><?= format_rupiah($maxPrice) ?></span>
                </div>
            </div>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <?php foreach ($categories as $idx => $cat): ?>
                    <a href="#cat-<?= e($cat['slug']) ?>" class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold border border-border-subtle <?= $idx === 0 ? 'bg-text-main text-surface' : 'bg-surface-subtle text-text-muted hover:text-text-main' ?>">
                        <?= e($cat['name']) ?> (<?= count($itemsByCat[$cat['slug']] ?? []) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Menu Stream -->
    <div id="menuStream" class="flex flex-col gap-6">
        <?php foreach ($categories as $cat): ?>
            <?php $catItems = $itemsByCat[$cat['slug']] ?? []; if (empty($catItems)) continue; ?>
            <section id="cat-<?= e($cat['slug']) ?>" class="scroll-mt-52 flex flex-col gap-2.5">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-lg font-bold text-text-main"><?= e($cat['name']) ?></h2>
                    <span class="text-xs text-text-muted"><?= count($catItems) ?> menu</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <?php foreach ($catItems as $item): ?>
                        <?php
                        $id = (int)$item['id'];
                        $isAvail = ((int)$item['is_available'] === 1);
                        $itemVariants = $variantsByItem[$id] ?? [];
                        ?>
                        <article class="menu-item-card bg-surface-card rounded-xl p-3 border border-border-subtle shadow-sm flex items-center justify-between gap-3 <?= $isAvail ? '' : 'opacity-60' ?>"
                            data-name="<?= e(mb_strtolower($item['name'] . ' ' . $item['description'])) ?>"
                            data-price="<?= (int)$item['base_price'] ?>">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="relative shrink-0">
                                    <img src="<?= e($item['image_url'] ?: 'public/assets/images/kopi-susu-aren-katalog.jpg') ?>" alt="<?= e($item['name']) ?>" class="w-20 h-20 rounded-lg object-cover bg-surface-variant <?= $isAvail ? '' : 'grayscale' ?>">
                                    <?php if (!$isAvail): ?>
                                        <span class="absolute inset-0 bg-text-main/30 backdrop-blur-[1px] rounded-lg flex items-center justify-center text-white text-[10px] font-bold">Habis</span>
                                    <?php elseif ($item['label'] !== 'none'): ?>
                                        <span class="absolute -top-1.5 -left-1.5 px-1.5 py-0.5 rounded text-[10px] font-bold shadow-xs bg-status-promo-bg text-status-promo-text">
                                            <?= e(ucfirst($item['label'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm sm:text-base font-bold text-text-main truncate"><?= e($item['name']) ?></h3>
                                    <p class="text-xs text-text-muted line-clamp-2 mt-0.5"><?= e($item['description']) ?></p>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <span class="text-sm font-bold text-primary"><?= format_rupiah($item['base_price']) ?></span>
                                        <?php if (!empty($itemVariants)): ?>
                                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-surface-subtle text-text-muted"><?= count($itemVariants) ?> varian</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="shrink-0">
                                <?php if ($isAvail): ?>
                                    <button type="button"
                                        onclick='openVariantDrawer(<?= json_encode([
                                            "id" => $id,
                                            "name" => $item["name"],
                                            "description" => $item["description"],
                                            "base_price" => (float)$item["base_price"],
                                            "image_url" => $item["image_url"] ?: "public/assets/images/kopi-susu-aren-katalog.jpg",
                                            "variants" => $itemVariants
                                        ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="h-9 px-3.5 rounded-xl bg-primary hover:bg-brand-primary-hover text-white text-xs font-bold flex items-center gap-1 shadow-xs active:scale-95 transition-transform">
                                        <span class="material-symbols-outlined text-[16px]">add</span> Tambah
                                    </button>
                                <?php else: ?>
                                    <span class="inline-block px-3 py-1.5 rounded-lg bg-surface-container-high text-text-muted text-xs font-bold">Habis</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <div id="emptyMenuState" class="hidden text-center py-10 bg-surface-card rounded-2xl border border-border-subtle">
        <span class="material-symbols-outlined text-[36px] text-text-muted">search_off</span>
        <p class="text-sm font-semibold text-text-main mt-2">Tidak ada menu yang cocok dengan pencarian/budget.</p>
        <button type="button" onclick="resetMenuFilters()" class="mt-3 px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold">Reset Filter</button>
    </div>

    <!-- Floating Cart Pill -->
    <div id="floatingCartBar" class="<?= $cartCount > 0 ? '' : 'hidden' ?> fixed bottom-20 left-4 right-28 sm:left-1/2 sm:-translate-x-1/2 sm:right-auto sm:w-80 z-30">
        <a href="index.php?page=cart" class="flex items-center justify-between bg-text-main text-white px-4 py-3 rounded-2xl shadow-xl border border-white/10">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-tertiary-fixed">shopping_bag</span>
                <span id="floatingCartCount" class="text-xs font-bold"><?= (int)$cartCount ?> item</span>
            </div>
            <span class="text-xs font-bold text-tertiary-fixed flex items-center gap-1">
                Lihat Keranjang <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </span>
        </a>
    </div>
</div>

<!-- SCR-03: Variant & Notes Drawer Modal -->
<div id="variantDrawer" class="hidden fixed inset-0 z-[75] bg-black/45 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-surface-card w-full sm:max-w-lg rounded-t-3xl sm:rounded-2xl p-5 shadow-2xl border border-border-subtle max-h-[90vh] overflow-y-auto">
        <div class="flex items-start gap-3 mb-4">
            <img id="vdImg" src="public/assets/images/kopi-susu-aren-katalog.jpg" alt="" class="w-16 h-16 rounded-lg object-cover shrink-0 bg-surface-variant">
            <div class="flex-1 min-w-0">
                <h3 id="vdTitle" class="text-lg font-bold text-text-main leading-tight">Nama Menu</h3>
                <p id="vdDesc" class="text-xs text-text-muted mt-0.5 line-clamp-2"></p>
            </div>
            <button type="button" onclick="closeVariantDrawer()" class="w-8 h-8 rounded-full bg-surface-subtle flex items-center justify-center text-text-muted">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <div id="vdVariantsSection" class="mb-4 hidden">
            <label class="text-xs font-bold uppercase tracking-wider text-text-muted block mb-2">Pilih Varian / Opsi</label>
            <div id="vdVariantsList" class="flex flex-col gap-2"></div>
        </div>

        <div class="mb-4">
            <label for="vdNote" class="text-xs font-bold uppercase tracking-wider text-text-muted block mb-1.5">Catatan untuk Barista/Dapur (Opsional)</label>
            <textarea id="vdNote" rows="2" maxlength="140" placeholder="Misal: less sugar, es dipisah, kuah pedas..." class="w-full rounded-xl bg-surface-container-low border border-border-subtle p-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
        </div>

        <div class="flex items-center justify-between gap-3 pt-2 border-t border-border-subtle">
            <div class="flex items-center gap-2 bg-surface-container rounded-full p-1">
                <button type="button" onclick="changeVdQty(-1)" class="w-9 h-9 rounded-full bg-white flex items-center justify-center text-text-main shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">remove</span>
                </button>
                <span id="vdQtyVal" class="w-7 text-center font-bold text-sm">1</span>
                <button type="button" onclick="changeVdQty(1)" class="w-9 h-9 rounded-full bg-primary text-white flex items-center justify-center shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                </button>
            </div>
            <button type="button" id="vdSubmitBtn" class="flex-1 h-12 rounded-xl bg-primary hover:bg-brand-primary-hover text-white font-bold text-sm shadow-md active:scale-95 transition-transform">
                Tambah • Rp0
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    var searchInput = document.getElementById('menuSearchInput');
    var clearBtn = document.getElementById('clearSearchBtn');
    var slider = document.getElementById('budgetSlider');
    var budgetLbl = document.getElementById('budgetValueLabel');
    var cards = document.querySelectorAll('.menu-item-card');
    var emptyState = document.getElementById('emptyMenuState');

    function formatRp(n) {
        return 'Rp' + Number(n).toLocaleString('id-ID');
    }

    function applyFilters() {
        var q = (searchInput.value || '').trim().toLowerCase();
        var maxB = Number(slider.value);
        budgetLbl.textContent = 'Maks: ' + formatRp(maxB);
        if (clearBtn) clearBtn.classList.toggle('hidden', q === '');

        var visibleCount = 0;
        cards.forEach(function (card) {
            var name = card.getAttribute('data-name') || '';
            var price = Number(card.getAttribute('data-price') || 0);
            var match = (q === '' || name.indexOf(q) !== -1) && price <= maxB;
            card.classList.toggle('hidden', !match);
            if (match) visibleCount++;
        });
        if (emptyState) emptyState.classList.toggle('hidden', visibleCount > 0);
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (slider) slider.addEventListener('input', applyFilters);
    if (clearBtn) clearBtn.addEventListener('click', function () { searchInput.value = ''; applyFilters(); });
    window.resetMenuFilters = function () {
        searchInput.value = '';
        slider.value = slider.max;
        applyFilters();
    };

    // Variant Drawer State
    var currentMenu = null;
    var selectedVariantId = null;
    var selectedAddPrice = 0;
    var vdQty = 1;

    function updateVdButton() {
        var btn = document.getElementById('vdSubmitBtn');
        if (!currentMenu || !btn) return;
        var unit = Number(currentMenu.base_price) + Number(selectedAddPrice);
        btn.textContent = 'Tambah ke Pesanan • ' + formatRp(unit * vdQty);
    }

    window.openVariantDrawer = function (item) {
        currentMenu = item;
        vdQty = 1;
        selectedVariantId = null;
        selectedAddPrice = 0;

        document.getElementById('vdImg').src = item.image_url;
        document.getElementById('vdTitle').textContent = item.name;
        document.getElementById('vdDesc').textContent = item.description || '';
        document.getElementById('vdNote').value = '';
        document.getElementById('vdQtyVal').textContent = '1';

        var varSec = document.getElementById('vdVariantsSection');
        var varList = document.getElementById('vdVariantsList');
        varList.innerHTML = '';

        if (Array.isArray(item.variants) && item.variants.length > 0) {
            varSec.classList.remove('hidden');
            item.variants.forEach(function (v, idx) {
                if (idx === 0) {
                    selectedVariantId = v.id;
                    selectedAddPrice = Number(v.additional_price);
                }
                var label = document.createElement('label');
                label.className = 'flex items-center justify-between p-3 rounded-xl border border-border-subtle bg-surface-container-low cursor-pointer hover:border-primary';

                var leftWrap = document.createElement('div');
                leftWrap.className = 'flex items-center gap-2.5';
                var radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'vdVariant';
                radio.value = String(v.id);
                radio.checked = (idx === 0);
                radio.className = 'accent-primary w-4 h-4';
                var nameSpan = document.createElement('span');
                nameSpan.className = 'text-sm font-medium text-text-main';
                nameSpan.textContent = v.variant_name;
                leftWrap.appendChild(radio);
                leftWrap.appendChild(nameSpan);

                var priceSpan = document.createElement('span');
                priceSpan.className = 'text-xs font-bold text-primary';
                priceSpan.textContent = Number(v.additional_price) > 0 ? '+' + formatRp(v.additional_price) : 'Gratis';

                label.appendChild(leftWrap);
                label.appendChild(priceSpan);
                radio.addEventListener('change', function () {
                    selectedVariantId = v.id;
                    selectedAddPrice = Number(v.additional_price);
                    updateVdButton();
                });
                varList.appendChild(label);
            });
        } else {
            varSec.classList.add('hidden');
        }

        updateVdButton();
        document.getElementById('variantDrawer').classList.remove('hidden');
    };

    window.closeVariantDrawer = function () {
        document.getElementById('variantDrawer').classList.add('hidden');
    };

    window.changeVdQty = function (delta) {
        vdQty = Math.max(1, Math.min(20, vdQty + delta));
        document.getElementById('vdQtyVal').textContent = String(vdQty);
        updateVdButton();
    };

    document.getElementById('vdSubmitBtn').addEventListener('click', async function () {
        if (!currentMenu) return;
        var res = await window.addToCartRequest({
            menu_item_id: currentMenu.id,
            variant_id: selectedVariantId,
            quantity: vdQty,
            note: document.getElementById('vdNote').value
        });
        if (res && res.ok) {
            window.closeVariantDrawer();
        }
    });
})();
</script>
