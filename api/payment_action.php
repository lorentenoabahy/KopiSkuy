<?php
// api/payment_action.php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$input = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 403);
}

$orderCode = trim((string)($input['order_code'] ?? ''));
$action = (string)($input['action'] ?? 'simulate_paid');
if ($orderCode === '') {
    json_response(['ok' => false, 'message' => 'Kode pesanan tidak valid.'], 400);
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare(
    'SELECT o.*, p.id AS payment_id, p.status AS payment_status, p.expires_at
     FROM orders o
     JOIN payments p ON p.order_id = o.id
     WHERE o.order_code = :code LIMIT 1'
);
$stmt->execute([':code' => $orderCode]);
$order = $stmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
}

if ($action === 'simulate_paid') {
    if ($order['payment_status'] === 'paid') {
        json_response([
            'ok' => true,
            'message' => 'Pembayaran sudah terverifikasi sebelumnya.',
            'redirect' => 'index.php?page=order-status&code=' . urlencode($orderCode),
        ]);
    }

    if (strtotime($order['expires_at']) < time() && $order['payment_status'] === 'unpaid') {
        $pdo->prepare("UPDATE payments SET status = 'expired' WHERE id = :pid")->execute([':pid' => $order['payment_id']]);
        $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = :oid")->execute([':oid' => $order['id']]);
        json_response(['ok' => false, 'message' => 'Batas waktu QRIS (10 menit) telah habis. Silakan buat pesanan baru.'], 410);
    }

    $queueInfo = calculate_estimated_minutes($pdo, (int)$order['id']);
    $nowStr = date('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = :paid WHERE id = :pid")
            ->execute([':paid' => $nowStr, ':pid' => $order['payment_id']]);
        $pdo->prepare("UPDATE orders SET order_status = 'received', estimated_minutes = :est, updated_at = :upd WHERE id = :oid")
            ->execute([':est' => $queueInfo['estimated_minutes'], ':upd' => $nowStr, ':oid' => $order['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok' => false, 'message' => 'Gagal memverifikasi pembayaran: ' . $e->getMessage()], 500);
    }

    $_SESSION['last_order_code'] = $orderCode;
    json_response([
        'ok' => true,
        'message' => 'Pembayaran QRIS berhasil diverifikasi! Pesanan masuk antrean dapur.',
        'order_status' => 'received',
        'estimated_minutes' => $queueInfo['estimated_minutes'],
        'redirect' => 'index.php?page=order-status&code=' . urlencode($orderCode),
    ]);
}

if ($action === 'expire') {
    $pdo->prepare("UPDATE payments SET status = 'expired' WHERE id = :pid AND status = 'unpaid'")
        ->execute([':pid' => $order['payment_id']]);
    $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = :oid AND order_status = 'pending_payment'")
        ->execute([':oid' => $order['id']]);
    json_response(['ok' => true, 'message' => 'Pembayaran ditandai kedaluwarsa.']);
}

json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
