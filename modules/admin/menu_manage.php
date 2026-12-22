<?php
// modules/admin/menu_manage.php (SCR-11: Manajemen Ketersediaan Menu & Master Data)
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_check.php';

// Role Matrix: Staff boleh toggle stok habis/tersedia; Admin boleh CRUD penuh
$user = require_auth(['staff', 'admin']);
$isAdmin = ($user['role'] === 'admin');
$pdo = Database::getConnection();

$flash = '';
$flashErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $flashErr = 'Token keamanan tidak valid.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'toggle_availability') {
            $id = (int)($_POST['menu_id'] ?? 0);
            $newState = (int)($_POST['is_available'] ?? 1) === 1 ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE menu_items SET is_available = :avail WHERE id = :id');
            $stmt->execute([':avail' => $newState, ':id' => $id]);
            $flash = 'Status ketersediaan menu diperbarui.';
        } elseif ($action === 'create_menu') {
            if (!$isAdmin) {
                $flashErr = 'Hanya Admin/Pemilik yang dapat menambah menu baru.';
            } else {
                $catId = (int)($_POST['category_id'] ?? 1);
                $name = trim((string)($_POST['name'] ?? ''));
                $desc = trim((string)($_POST['description'] ?? ''));
                $price = (float)($_POST['base_price'] ?? 0);
                $label = in_array($_POST['label'] ?? 'none', ['none', 'terlaris', 'baru', 'promo'], true) ? $_POST['label'] : 'none';
                $isCoffee = isset($_POST['is_coffee']) ? 1 : 0;

                if ($name === '' || $price <= 0) {
                    $flashErr = 'Nama menu dan harga valid wajib diisi.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO menu_items (category_id, name, description, base_price, image_url, label, is_available, is_coffee, sweetness_level)
                         VALUES (:cid, :name, :desc, :price, :img, :lbl, 1, :cof, :sweet)'
                    );
                    $stmt->execute([
                        ':cid' => $catId,
                        ':name' => $name,
                        ':desc' => $desc,
                        ':price' => $price,
                        ':img' => 'public/assets/images/kopi-susu-aren.jpg',
                        ':lbl' => $label,
                        ':cof' => $isCoffee,
                        ':sweet' => 'mild',
                    ]);
                    $flash = "Menu \"{$name}\" berhasil ditambahkan.";
                }
            }
        } elseif ($action === 'update_price') {
            if (!$isAdmin) {
                $flashErr = 'Hanya Admin/Pemilik yang dapat mengubah harga menu.';
            } else {
                $id = (int)($_POST['menu_id'] ?? 0);
                $price = (float)($_POST['base_price'] ?? 0);
                $label = in_array($_POST['label'] ?? 'none', ['none', 'terlaris', 'baru', 'promo'], true) ? $_POST['label'] : 'none';
                if ($id > 0 && $price > 0) {
                    $pdo->prepare('UPDATE menu_items SET base_price = :p, label = :l WHERE id = :id')
                        ->execute([':p' => $price, ':l' => $label, ':id' => $id]);
                    $flash = 'Harga & label menu berhasil diperbarui.';
                }
            }
        }
    }
}

$categories = $pdo->query('SELECT * FROM menu_categories ORDER BY sort_order ASC')->fetchAll();
$menus = $pdo->query(
    'SELECT m.*, c.name AS category_name
     FROM menu_items m
     JOIN menu_categories c ON c.id = m.category_id
     ORDER BY c.sort_order ASC, m.id ASC'
)->fetchAll();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu &amp; Stok - Kedai Kopi Djambu</title>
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
            <h1 class="text-sm sm:text-base font-bold">Manajemen Menu &amp; Stok</h1>
            <p class="text-[11px] text-[#dcdad6]">Login: <?= e($user['full_name']) ?> (<?= e($user['role']) ?>)</p>
        </div>
    </div>
    <nav class="flex items-center gap-2 text-xs">
        <a href="../kitchen/board.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">KDS Board</a>
        <a href="menu_manage.php" class="px-3 py-1.5 rounded-lg bg-[#9f3c16] text-white font-bold">Menu &amp; Stok</a>
        <a href="reservations.php" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">Reservasi</a>
        <a href="../../logout.php" class="px-3 py-1.5 rounded-lg bg-[#ba1a1a] text-white font-bold">Keluar</a>
    </nav>
</header>

<main class="max-w-6xl mx-auto p-4 sm:p-6 flex flex-col gap-6">
    <?php if ($flash !== ''): ?>
        <div class="p-3 rounded-xl bg-[#E8F5E9] text-[#2D6A4F] text-xs font-bold"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($flashErr !== ''): ?>
        <div class="p-3 rounded-xl bg-[#ffdad6] text-[#93000a] text-xs font-bold"><?= e($flashErr) ?></div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <section class="bg-white rounded-2xl p-5 border border-[#E8DED3] shadow-sm">
        <h2 class="text-base font-extrabold mb-3">Tambah Menu Baru (Khusus Admin)</h2>
        <form method="POST" action="menu_manage.php" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="create_menu">
            <div class="sm:col-span-2">
                <label class="text-xs font-bold block mb-1">Nama Menu</label>
                <input name="name" type="text" required placeholder="Contoh: Kopi Klepon Djambu" class="w-full h-10 px-3 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-xs">
            </div>
            <div>
                <label class="text-xs font-bold block mb-1">Kategori</label>
                <select name="category_id" class="w-full h-10 px-2 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-xs">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="text-xs font-bold block mb-1">Harga (Rp)</label>
                <input name="base_price" type="number" min="1000" step="500" required placeholder="18000" class="w-full h-10 px-3 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-xs">
            </div>
            <div>
                <label class="text-xs font-bold block mb-1">Label</label>
                <select name="label" class="w-full h-10 px-2 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-xs">
                    <option value="none">Normal</option>
                    <option value="terlaris">Terlaris</option>
                    <option value="baru">Baru</option>
                    <option value="promo">Promo</option>
                </select>
            </div>
            <button type="submit" class="h-10 rounded-xl bg-[#9f3c16] text-white font-bold text-xs">+ Simpan Menu</button>
            <div class="sm:col-span-5">
                <input name="description" type="text" placeholder="Deskripsi rasa singkat..." class="w-full h-10 px-3 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-xs">
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="is_coffee" checked class="accent-[#9f3c16]"> Mengandung Kopi
            </label>
        </form>
    </section>
    <?php endif; ?>

    <section class="bg-white rounded-2xl border border-[#E8DED3] shadow-sm overflow-hidden">
        <div class="p-4 border-b border-[#E8DED3] flex items-center justify-between">
            <h2 class="text-base font-extrabold">Daftar Menu &amp; Kontrol Stok</h2>
            <span class="text-xs text-[#6E5D53]"><?= count($menus) ?> item terdaftar</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#f6f3ef] text-[#6E5D53] uppercase">
                    <tr>
                        <th class="p-3">Menu</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Harga</th>
                        <th class="p-3">Label</th>
                        <th class="p-3">Status Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E8DED3]">
                    <?php foreach ($menus as $m): ?>
                        <?php $avail = ((int)$m['is_available'] === 1); ?>
                        <tr>
                            <td class="p-3">
                                <div class="flex items-center gap-3.5">
                                    <div class="relative w-14 h-14 rounded-xl overflow-hidden bg-[#f0ede9] shrink-0 <?= $avail ? '' : 'grayscale' ?>">
                                        <img src="../../<?= e($m['image_url'] ?: 'public/assets/images/kopi-susu-aren.jpg') ?>" alt="<?= e($m['name']) ?>" class="w-full h-full object-cover">
                                        <?php if (!$avail): ?>
                                            <div class="absolute inset-0 bg-[#dcdad6]/70 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-[20px] text-[#BA1A1A]">block</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-sm"><?= e($m['name']) ?></p>
                                        <p class="text-[#6E5D53] line-clamp-1"><?= e($m['description']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 font-medium"><?= e($m['category_name']) ?></td>
                            <td class="p-3">
                                <?php if ($isAdmin): ?>
                                    <form method="POST" action="menu_manage.php" class="flex items-center gap-1.5">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="update_price">
                                        <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                        <input type="number" name="base_price" value="<?= (int)$m['base_price'] ?>" step="500" class="w-24 h-8 px-2 rounded-lg bg-[#f6f3ef] border border-[#E8DED3] font-bold">
                                        <select name="label" class="h-8 px-1.5 rounded-lg bg-[#f6f3ef] border border-[#E8DED3]">
                                            <?php foreach (['none', 'terlaris', 'baru', 'promo'] as $lbl): ?>
                                                <option value="<?= $lbl ?>" <?= $m['label'] === $lbl ? 'selected' : '' ?>><?= ucfirst($lbl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="px-2.5 h-8 rounded-lg bg-[#31302e] text-white font-bold">Simpan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="font-bold text-[#9f3c16]"><?= format_rupiah($m['base_price']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3"><?= e(ucfirst($m['label'])) ?></td>
                            <td class="p-3">
                                <form method="POST" action="menu_manage.php">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="toggle_availability">
                                    <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                    <input type="hidden" name="is_available" value="<?= $avail ? 0 : 1 ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-full font-bold transition-colors <?= $avail ? 'bg-[#E8F5E9] text-[#2D6A4F] hover:bg-[#c8e6c9]' : 'bg-[#ffdad6] text-[#93000a] hover:bg-[#ffcdd2]' ?>">
                                        <?= $avail ? 'Tersedia (Klik utk Habis)' : 'Habis (Klik utk Aktifkan)' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
