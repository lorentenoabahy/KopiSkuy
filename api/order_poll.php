<?php
// api/order_poll.php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helper.php';

$orderCode = trim((string)($_GET['code'] ?? ($_SESSION['last_order_code'] ?? '')));
if ($orderCode === '') {
    json_response(['ok' => false, 'message' => 'Kode pesanan belum ada.'], 400);
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare(
    'SELECT o.*, t.table_number, t.location, p.status AS payment_status, p.paid_at
     FROM orders o
     JOIN tables t ON t.id = o.table_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.order_code = :code LIMIT 1'
);
$stmt->execute([':code' => $orderCode]);
$order = $stmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
}

// Hitung jumlah antrean aktif sebelum order ini
$stmtQueue = $pdo->prepare(
    "SELECT COUNT(*) FROM orders WHERE order_status IN ('received', 'processing') AND id < :oid"
);
$stmtQueue->execute([':oid' => (int)$order['id']]);
$aheadCount = (int)$stmtQueue->fetchColumn();

$statusLabels = [
    'pending_payment' => ['step' => 0, 'label' => 'Menunggu Pembayaran QRIS', 'desc' => 'Selesaikan pembayaran QRIS agar tiket masuk ke dapur.'],
    'received'        => ['step' => 1, 'label' => 'Pesanan Diterima Dapur', 'desc' => 'Pembayaran lunas terverifikasi. Menunggu giliran racik barista.'],
    'processing'      => ['step' => 2, 'label' => 'Sedang Diracik Barista', 'desc' => 'Pesananmu sedang disiapkan di bar & dapur Kedai Djambu.'],
    'ready'           => ['step' => 3, 'label' => 'Siap Diantar ke Meja', 'desc' => 'Pesanan sudah siap dan sedang meluncur ke meja kamu!'],
    'completed'       => ['step' => 3, 'label' => 'Pesanan Selesai', 'desc' => 'Selamat menikmati hidangan Kedai Kopi Djambu.'],
    'cancelled'       => ['step' => 0, 'label' => 'Pesanan Dibatalkan', 'desc' => 'Pembayaran kedaluwarsa atau dibatalkan.'],
];

$meta = $statusLabels[$order['order_status']] ?? $statusLabels['received'];

json_response([
    'ok' => true,
    'order_code' => $order['order_code'],
    'table_number' => $order['table_number'],
    'table_location' => format_table_location($order['location']),
    'order_status' => $order['order_status'],
    'payment_status' => $order['payment_status'] ?? 'unpaid',
    'step' => $meta['step'],
    'status_label' => $meta['label'],
    'status_desc' => $meta['desc'],
    'estimated_minutes' => (int)$order['estimated_minutes'],
    'ahead_count' => $aheadCount,
    'updated_at' => $order['updated_at'],
]);
