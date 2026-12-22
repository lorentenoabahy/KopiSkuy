<?php
// index.php - Front Router Pelanggan & Prototype Hub
declare(strict_types=1);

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
ob_end_flush();
