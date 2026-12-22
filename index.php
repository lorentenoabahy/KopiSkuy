<?php
// index.php - Front Router Pelanggan & Prototype Hub
declare(strict_types=1);

$djambuRendered = false;

$renderFatalFallback = static function (string $title, string $message): void {
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safeTitle} - Kedai Kopi Djambu</title>
    <link rel="icon" href="assets/img/logo-djambu.svg" type="image/svg+xml">
</head>
<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#fcf9f5;color:#241814;font-family:system-ui,-apple-system,sans-serif;padding:24px;">
    <div style="max-width:460px;width:100%;background:#ffffff;border:1px solid #E8DED3;border-radius:20px;padding:24px;box-shadow:0 6px 24px rgba(62,39,35,0.08);">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <div style="width:42px;height:42px;border-radius:12px;background:#9f3c16;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;">DJ</div>
            <div>
                <h1 style="margin:0;font-size:18px;font-weight:800;">{$safeTitle}</h1>
                <p style="margin:2px 0 0;font-size:12px;color:#6E5D53;">Kedai Kopi Djambu AI E-Service</p>
            </div>
        </div>
        <p style="margin:0 0 16px;font-size:14px;line-height:1.5;color:#57423b;">{$safeMsg}</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="index.php?page=home" style="display:inline-block;padding:10px 16px;border-radius:12px;background:#9f3c16;color:#fff;text-decoration:none;font-size:13px;font-weight:700;">Muat Ulang Halaman</a>
            <a href="api/health.php" style="display:inline-block;padding:10px 16px;border-radius:12px;background:#F3EDE4;color:#241814;text-decoration:none;font-size:13px;font-weight:600;border:1px solid #E8DED3;">Cek Status Sistem</a>
        </div>
    </div>
</body>
</html>
HTML;
};

register_shutdown_function(static function () use (&$djambuRendered, $renderFatalFallback): void {
    if ($djambuRendered) {
        return;
    }
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        error_log('[KedaiKopiDjambu Fatal] ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);
        $renderFatalFallback(
            'Layanan Sedang Memulihkan Diri',
            'Terjadi gangguan sementara saat memuat halaman. Silakan muat ulang dalam beberapa saat atau periksa konfigurasi database/PHP pada server.'
        );
    }
});

try {
    require_once __DIR__ . '/includes/helper.php';

    $pdo = Database::getConnection();
    $currentTable = resolve_current_table($pdo);
    $currentPage = (string)($_GET['page'] ?? 'home');

    $routes = [
        'home'         => [__DIR__ . '/modules/customer/home.php', 'Beranda - Kedai Kopi Djambu'],
        'menu'         => [__DIR__ . '/modules/customer/menu.php', 'Katalog Menu - Kedai Kopi Djambu'],
        'cart'         => [__DIR__ . '/modules/customer/cart.php', 'Keranjang & Checkout - Kedai Kopi Djambu'],
        'payment'      => [__DIR__ . '/modules/customer/payment.php', 'Pembayaran QRIS - Kedai Kopi Djambu'],
        'order-status' => [__DIR__ . '/modules/customer/order_status.php', 'Live Tracker Pesanan - Kedai Kopi Djambu'],
        'assistant'    => [__DIR__ . '/modules/customer/assistant.php', 'Djambu AI Assistant - Kedai Kopi Djambu'],
        'reservation'  => [__DIR__ . '/modules/customer/reservation.php', 'Reservasi Rombongan - Kedai Kopi Djambu'],
        'qr-meja'      => [__DIR__ . '/modules/customer/qr_tables.php', 'QR Pemesanan Meja - Kedai Kopi Djambu'],
        'prototype'    => [__DIR__ . '/modules/customer/prototype.php', 'Alur Prototipe Terpadu - Kedai Kopi Djambu'],
    ];

    if (!isset($routes[$currentPage])) {
        $currentPage = 'home';
    }

    [$moduleFile, $pageTitle] = $routes[$currentPage];

    ob_start();
    require __DIR__ . '/includes/header.php';
    require $moduleFile;
    require __DIR__ . '/includes/footer.php';
    $djambuRendered = true;
    ob_end_flush();
} catch (Throwable $e) {
    error_log('[KedaiKopiDjambu Exception] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $renderFatalFallback(
        'Koneksi Sistem Terganggu',
        'Sistem belum dapat terhubung ke database saat ini. Pastikan konfigurasi database pada server sudah sesuai atau coba muat ulang.'
    );
    $djambuRendered = true;
}
