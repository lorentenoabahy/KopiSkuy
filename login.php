<?php
// login.php (SCR-09: Login Staf / Admin)
declare(strict_types=1);

require_once __DIR__ . '/includes/helper.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: modules/kitchen/board.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :uname AND is_active = 1 LIMIT 1');
        $stmt->execute([':uname' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            $redirect = (string)($_POST['redirect'] ?? '');
            if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
                header('Location: ' . $redirect);
            } elseif ($user['role'] === 'admin') {
                header('Location: modules/admin/menu_manage.php');
            } else {
                header('Location: modules/kitchen/board.php');
            }
            exit;
        }
        $error = 'Username atau kata sandi salah.';
    }
}
$redirectParam = (string)($_GET['redirect'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf &amp; Admin - Kedai Kopi Djambu</title>
    <link rel="icon" href="assets/img/logo-djambu.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,500,0,0" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#fcf9f5] text-[#241814] font-['Plus_Jakarta_Sans'] flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-3xl p-6 sm:p-8 shadow-lg border border-[#E8DED3]">
    <div class="flex items-center gap-3 mb-6">
        <div class="w-12 h-12 rounded-2xl bg-[#9f3c16] text-white flex items-center justify-center font-bold text-lg">DJ</div>
        <div>
            <h1 class="text-xl font-extrabold text-[#241814]">Portal Staf &amp; Pemilik</h1>
            <p class="text-xs text-[#6E5D53]">Kedai Kopi Djambu • KDS &amp; Master Data</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="mb-4 p-3 rounded-xl bg-[#ffdad6] text-[#93000a] text-xs font-semibold">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="flex flex-col gap-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="redirect" value="<?= e($redirectParam) ?>">

        <div>
            <label for="username" class="text-xs font-bold block mb-1">Username</label>
            <input id="username" name="username" type="text" required autocomplete="username" placeholder="barista / admin" class="w-full h-11 px-3.5 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-sm focus:outline-none focus:ring-2 focus:ring-[#9f3c16]">
        </div>
        <div>
            <label for="password" class="text-xs font-bold block mb-1">Kata Sandi</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" class="w-full h-11 px-3.5 rounded-xl bg-[#f6f3ef] border border-[#E8DED3] text-sm focus:outline-none focus:ring-2 focus:ring-[#9f3c16]">
        </div>

        <button type="submit" class="w-full h-12 rounded-xl bg-[#9f3c16] hover:bg-[#AB4823] text-white font-bold text-sm shadow-md transition-colors">
            Masuk ke Dashboard
        </button>
    </form>

    <div class="mt-5 p-3.5 rounded-xl bg-[#F3EDE4] text-xs text-[#6E5D53] space-y-1">
        <p class="font-bold text-[#241814]">Akun Demo Lokal:</p>
        <p>• Barista/Kasir (Staff): <code>barista</code> / <code>password123</code></p>
        <p>• Pemilik Kedai (Admin): <code>admin</code> / <code>password123</code></p>
    </div>

    <div class="mt-4 text-center">
        <a href="index.php?page=home" class="text-xs font-semibold text-[#9f3c16] hover:underline">← Kembali ke Halaman Pelanggan</a>
    </div>
</div>
</body>
</html>
