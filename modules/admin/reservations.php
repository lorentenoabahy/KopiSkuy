<?php
// modules/admin/reservations.php (SCR-12: Manajemen Reservasi Rombongan)
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_check.php';

$user = require_auth(['staff', 'admin']);
$pdo = Database::getConnection();
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $resId = (int)($_POST['reservation_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    if ($resId > 0 && in_array($newStatus, ['confirmed', 'rejected', 'cancelled'], true)) {
        $pdo->prepare('UPDATE reservations SET status = :st WHERE id = :id')
            ->execute([':st' => $newStatus, ':id' => $resId]);
        $flash = "Status reservasi diperbarui menjadi {$newStatus}.";
    }
}

$reservations = $pdo->query('SELECT * FROM reservations ORDER BY reservation_date ASC, reservation_time ASC')->fetchAll();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Reservasi - Kedai Kopi Djambu</title>
    <link rel="icon" href="../../assets/img/logo-djambu.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#fcf9f5] text-[#241814] font-['Plus_Jakarta_Sans'] min-h-screen">
<header class="sticky top-0 z-40 bg-[#31302e] text-[#f3f0ec] px-4 sm:px-6 h-16 flex items-center justify-between shadow-md">
    <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#9f3c16] text-white flex items-center justify-center font-bold">DJ</div>
        <div>
            <h1 class="text-sm sm:text-base font-bold">Manajemen Reservasi Rombongan</h1>
            <p class="text-[11px] text-[#dcdad6]">Login: <?= e($user['full_name']) ?> (<?= e($user['role']) ?>)</p>
        </div>
    </div>
    <nav class="flex items-center gap-2 text-xs">
        <a href="../kitchen/board.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">KDS Board</a>
        <a href="menu_manage.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">Menu &amp; Stok</a>
        <a href="reservations.php" class="px-3 py-1.5 rounded-lg bg-[#9f3c16] text-white font-bold">Reservasi</a>
        <a href="../../logout.php" class="px-3 py-1.5 rounded-lg bg-[#ba1a1a] text-white font-bold">Keluar</a>
    </nav>
</header>

<main class="max-w-6xl mx-auto p-4 sm:p-6 flex flex-col gap-4">
    <?php if ($flash !== ''): ?>
        <div class="p-3 rounded-xl bg-[#E8F5E9] text-[#2D6A4F] text-xs font-bold"><?= e($flash) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($reservations as $r): ?>
            <?php
            $waNum = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $r['whatsapp_number']));
            $waMsg = rawurlencode("Halo Kak {$r['pic_name']}, pengajuan reservasi Kedai Kopi Djambu ({$r['booking_code']}) untuk tanggal {$r['reservation_date']} jam " . substr($r['reservation_time'], 0, 5) . " WIB ({$r['party_size']} orang) telah kami konfirmasi.");
            $badgeCls = match ($r['status']) {
                'confirmed' => 'bg-[#E8F5E9] text-[#2D6A4F]',
                'rejected', 'cancelled' => 'bg-[#ffdad6] text-[#93000a]',
                default => 'bg-[#FFF3E0] text-[#B06500]',
            };
            ?>
            <article class="bg-white rounded-2xl p-4 border border-[#E8DED3] shadow-sm flex flex-col gap-3">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#9f3c16]">#<?= e($r['booking_code']) ?></span>
                        <h3 class="text-base font-extrabold"><?= e($r['pic_name']) ?></h3>
                        <p class="text-xs text-[#6E5D53]"><?= e($r['whatsapp_number']) ?></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase <?= $badgeCls ?>">
                        <?= e($r['status']) ?>
                    </span>
                </div>
                <div class="bg-[#f6f3ef] rounded-xl p-3 text-xs grid grid-cols-2 gap-2">
                    <div><span class="text-[#6E5D53]">Tanggal:</span> <strong><?= e($r['reservation_date']) ?></strong></div>
                    <div><span class="text-[#6E5D53]">Jam:</span> <strong><?= e(substr($r['reservation_time'], 0, 5)) ?> WIB</strong></div>
                    <div><span class="text-[#6E5D53]">Jumlah:</span> <strong><?= (int)$r['party_size'] ?> Orang</strong></div>
                    <div><span class="text-[#6E5D53]">Area:</span> <strong><?= e(format_table_location($r['room_type'])) ?></strong></div>
                </div>
                <?php if (!empty($r['special_request'])): ?>
                    <p class="text-xs italic text-[#6E5D53]">Catatan: "<?= e($r['special_request']) ?>"</p>
                <?php endif; ?>
                <div class="flex flex-wrap gap-2 pt-1">
                    <?php if ($r['status'] === 'pending'): ?>
                        <form method="POST" action="reservations.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="status" value="confirmed">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#2D6A4F] text-white text-xs font-bold">Setujui (Approve)</button>
                        </form>
                        <form method="POST" action="reservations.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="status" value="rejected">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#ba1a1a] text-white text-xs font-bold">Tolak</button>
                        </form>
                    <?php endif; ?>
                    <a href="https://wa.me/<?= e($waNum) ?>?text=<?= $waMsg ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-[#F3EDE4] border border-[#E8DED3] text-[#241814] text-xs font-bold">
                        Chat WhatsApp
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
