<?php
// modules/kitchen/board.php (SCR-10: Kitchen / Barista Order Board)
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_check.php';

$user = require_auth(['staff', 'admin']);
$pdo = Database::getConnection();

$ordersRaw = $pdo->query(
    "SELECT o.*, t.table_number, t.location, p.status AS payment_status
     FROM orders o
     JOIN tables t ON t.id = o.table_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_status IN ('received', 'processing', 'ready')
     ORDER BY o.id ASC"
)->fetchAll();

$orderIds = array_column($ordersRaw, 'id');
$itemsByOrder = [];
if (!empty($orderIds)) {
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmtItems = $pdo->prepare(
        "SELECT oi.*, m.name AS menu_name, v.variant_name
         FROM order_items oi
         JOIN menu_items m ON m.id = oi.menu_item_id
         LEFT JOIN menu_variants v ON v.id = oi.variant_id
         WHERE oi.order_id IN ($placeholders)"
    );
    $stmtItems->execute($orderIds);
    foreach ($stmtItems->fetchAll() as $it) {
        $itemsByOrder[(int)$it['order_id']][] = $it;
    }
}

$grouped = [
    'received' => [],
    'processing' => [],
    'ready' => [],
];
foreach ($ordersRaw as $ord) {
    $grouped[$ord['order_status']][] = $ord;
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="15">
    <title>Djambu KDS - Kitchen Order Board</title>
    <link rel="icon" href="../../assets/img/logo-djambu.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,500,0,0" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#fcf9f5] text-[#241814] font-['Plus_Jakarta_Sans'] min-h-screen">
<header class="sticky top-0 z-40 bg-[#31302e] text-[#f3f0ec] px-4 sm:px-6 h-16 flex items-center justify-between shadow-md">
    <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#9f3c16] text-white flex items-center justify-center font-bold">DJ</div>
        <div>
            <h1 class="text-sm sm:text-base font-bold leading-tight">Djambu KDS • Barista Board</h1>
            <p class="text-[11px] text-[#dcdad6]">Login: <?= e($user['full_name']) ?> (<?= e($user['role']) ?>)</p>
        </div>
    </div>
    <nav class="flex items-center gap-2 text-xs">
        <a href="board.php" class="px-3 py-1.5 rounded-lg bg-[#9f3c16] text-white font-bold">KDS Board</a>
        <a href="../admin/menu_manage.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">Menu &amp; Stok</a>
        <a href="../admin/reservations.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">Reservasi</a>
        <a href="../../index.php?page=prototype" class="hidden sm:inline-block px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">App Pelanggan</a>
        <a href="../../logout.php" class="px-3 py-1.5 rounded-lg bg-[#ba1a1a] text-white font-bold">Keluar</a>
    </nav>
</header>

<main class="max-w-7xl mx-auto p-4 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-white border border-[#E8DED3] font-bold">
                Total Antrean Aktif: <?= count($ordersRaw) ?> Tiket
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-[#FFF3E0] text-[#B06500] font-bold">
                <?= count($grouped['received']) ?> Masuk
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-[#F3EDE4] text-[#9f3c16] font-bold">
                <?= count($grouped['processing']) ?> Diracik
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-[#E8F5E9] text-[#2D6A4F] font-bold">
                <?= count($grouped['ready']) ?> Siap Antar
            </span>
        </div>
        <a href="board.php" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white border border-[#E8DED3] text-xs font-bold hover:bg-[#F3EDE4]">
            <span class="material-symbols-outlined text-[16px]">refresh</span> Refresh (Auto 15 dtk)
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <?php
        $columns = [
            'received' => [
                'title' => '1. PESANAN BARU (MASUK)',
                'dot' => 'bg-[#B06500]',
                'badge' => 'bg-[#FFF3E0] text-[#B06500]',
                'next_status' => 'processing',
                'btn_label' => 'Mulai Racik (Processing)',
                'btn_class' => 'bg-[#9f3c16] hover:bg-[#AB4823] text-white',
            ],
            'processing' => [
                'title' => '2. SEDANG DIRACIK',
                'dot' => 'bg-[#9f3c16]',
                'badge' => 'bg-[#ffdbcf] text-[#822801]',
                'next_status' => 'ready',
                'btn_label' => 'Tandai Siap Diantar',
                'btn_class' => 'bg-[#2D6A4F] hover:opacity-95 text-white',
            ],
            'ready' => [
                'title' => '3. SIAP DIANTAR KE MEJA',
                'dot' => 'bg-[#2D6A4F]',
                'badge' => 'bg-[#E8F5E9] text-[#2D6A4F]',
                'next_status' => 'completed',
                'btn_label' => 'Selesaikan Pesanan',
                'btn_class' => 'bg-[#241814] hover:opacity-90 text-white',
            ],
        ];
        ?>

        <?php foreach ($columns as $statusKey => $col): ?>
            <section class="bg-[#f0ede9] rounded-2xl p-4 flex flex-col gap-3 border border-[#E8DED3]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full <?= $col['dot'] ?>"></span>
                        <h2 class="text-sm font-extrabold"><?= e($col['title']) ?></h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $col['badge'] ?>">
                        <?= count($grouped[$statusKey]) ?> Tiket
                    </span>
                </div>

                <?php if (empty($grouped[$statusKey])): ?>
                    <div class="bg-white/70 rounded-xl p-6 text-center text-xs text-[#6E5D53] border border-dashed border-[#E8DED3]">
                        Tidak ada tiket pada tahap ini.
                    </div>
                <?php endif; ?>

                <?php foreach ($grouped[$statusKey] as $ord): ?>
                    <?php $ordItems = $itemsByOrder[(int)$ord['id']] ?? []; ?>
                    <article class="bg-white rounded-xl p-4 shadow-sm border border-[#E8DED3] flex flex-col gap-3">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-lg font-extrabold">#<?= e($ord['order_code']) ?></span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#E8F5E9] text-[#2D6A4F]">
                                        <?= strtoupper((string)($ord['payment_status'] ?? 'PAID')) ?>
                                    </span>
                                </div>
                                <p class="text-xs font-bold text-[#9f3c16] mt-0.5">
                                    Meja <?= e($ord['table_number']) ?> • <?= e(format_table_location($ord['location'])) ?>
                                </p>
                                <p class="text-[11px] text-[#6E5D53]"><?= e($ord['customer_name']) ?></p>
                            </div>
                            <span class="text-[11px] font-semibold text-[#6E5D53]"><?= e(substr((string)$ord['created_at'], 11, 5)) ?> WIB</span>
                        </div>

                        <div class="bg-[#f6f3ef] rounded-xl p-3 flex flex-col gap-2 text-xs">
                            <?php foreach ($ordItems as $it): ?>
                                <div class="flex items-start gap-2">
                                    <span class="px-1.5 py-0.5 rounded bg-[#ffdbcf] text-[#822801] font-bold shrink-0"><?= (int)$it['quantity'] ?>x</span>
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#241814]"><?= e($it['menu_name']) ?></p>
                                        <?php if ($it['variant_name']): ?>
                                            <p class="text-[#6E5D53]"><?= e($it['variant_name']) ?></p>
                                        <?php endif; ?>
                                        <?php if ($it['item_note']): ?>
                                            <p class="italic text-[#9f3c16]">"<?= e($it['item_note']) ?>"</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($ord['customer_notes'])): ?>
                            <div class="text-xs bg-[#FFF8E1] text-[#B78103] p-2 rounded-lg font-medium">
                                Catatan meja: "<?= e($ord['customer_notes']) ?>"
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="update_status.php" class="flex gap-2">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                            <input type="hidden" name="new_status" value="<?= e($col['next_status']) ?>">
                            <button type="submit" class="flex-1 h-10 rounded-xl font-bold text-xs <?= $col['btn_class'] ?> transition-opacity">
                                <?= e($col['btn_label']) ?>
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
