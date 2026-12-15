<?php
// includes/auth_check.php
declare(strict_types=1);

require_once __DIR__ . '/helper.php';

function require_auth(array $allowedRoles = ['staff', 'admin']): array {
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_role'])) {
        $base = app_base_url();
        header('Location: ' . $base . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }

    if (!in_array($_SESSION['user_role'], $allowedRoles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Akses Ditolak</title></head><body style="font-family:sans-serif;padding:2rem;background:#fcf9f5;color:#241814;">';
        echo '<h2>403 - Akses Ditolak</h2><p>Peran akun Anda tidak memiliki izin untuk membuka halaman ini.</p>';
        echo '<a href="' . e(app_base_url()) . '/modules/kitchen/board.php">Kembali ke Kitchen Board</a></body></html>';
        exit;
    }

    return [
        'id' => (int)$_SESSION['user_id'],
        'username' => (string)$_SESSION['username'],
        'full_name' => (string)$_SESSION['full_name'],
        'role' => (string)$_SESSION['user_role'],
    ];
}
