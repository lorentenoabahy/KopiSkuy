<?php
// api/cart_action.php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$input = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf_token(is_string($csrf) ? $csrf : null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

$pdo = Database::getConnection();
$action = (string)($input['action'] ?? '');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'add') {
    $menuId = (int)($input['menu_item_id'] ?? 0);
    $variantId = isset($input['variant_id']) && $input['variant_id'] !== '' ? (int)$input['variant_id'] : null;
    $qty = max(1, min(20, (int)($input['quantity'] ?? 1)));
    $note = mb_substr(trim((string)($input['note'] ?? '')), 0, 140);

    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $menuId]);
    $menu = $stmt->fetch();

    if (!$menu) {
        json_response(['ok' => false, 'message' => 'Menu tidak ditemukan.'], 404);
    }
    if ((int)$menu['is_available'] !== 1) {
        json_response(['ok' => false, 'message' => 'Maaf, menu "' . $menu['name'] . '" sedang habis.'], 409);
    }

    $addPrice = 0.0;
    if ($variantId !== null) {
        $stmtVar = $pdo->prepare('SELECT * FROM menu_variants WHERE id = :vid AND menu_item_id = :mid LIMIT 1');
        $stmtVar->execute([':vid' => $variantId, ':mid' => $menuId]);
        $variant = $stmtVar->fetch();
        if (!$variant) {
            json_response(['ok' => false, 'message' => 'Varian menu tidak valid.'], 400);
        }
        $addPrice = (float)$variant['additional_price'];
    } else {
        // Pick first default variant if menu has variants
        $stmtDef = $pdo->prepare('SELECT * FROM menu_variants WHERE menu_item_id = :mid ORDER BY id ASC LIMIT 1');
        $stmtDef->execute([':mid' => $menuId]);
        $defVar = $stmtDef->fetch();
        if ($defVar) {
            $variantId = (int)$defVar['id'];
            $addPrice = (float)$defVar['additional_price'];
        }
    }

    $unitPrice = (float)$menu['base_price'] + $addPrice;
    $key = $menuId . ':' . ($variantId ?? 0) . ':' . md5($note);

    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['quantity'] = min(30, $_SESSION['cart'][$key]['quantity'] + $qty);
        $_SESSION['cart'][$key]['cached_unit_price'] = $unitPrice;
    } else {
        $_SESSION['cart'][$key] = [
            'menu_item_id' => $menuId,
            'variant_id' => $variantId,
            'quantity' => $qty,
            'note' => $note,
            'cached_unit_price' => $unitPrice,
        ];
    }

    $summary = calculate_cart_summary($pdo);
    json_response([
        'ok' => true,
        'message' => $menu['name'] . ' ditambahkan ke keranjang.',
        'cart_count' => $summary['item_count'],
        'summary' => $summary,
    ]);
}

if ($action === 'update_qty') {
    $cartKey = (string)($input['cart_key'] ?? '');
    $delta = (int)($input['delta'] ?? 0);
    $explicitQty = isset($input['quantity']) ? (int)$input['quantity'] : null;

    if (!isset($_SESSION['cart'][$cartKey])) {
        json_response(['ok' => false, 'message' => 'Item keranjang tidak ditemukan.'], 404);
    }

    $newQty = $explicitQty !== null ? $explicitQty : ((int)$_SESSION['cart'][$cartKey]['quantity'] + $delta);
    if ($newQty <= 0) {
        unset($_SESSION['cart'][$cartKey]);
    } else {
        $_SESSION['cart'][$cartKey]['quantity'] = min(30, $newQty);
    }

    $summary = calculate_cart_summary($pdo);
    json_response([
        'ok' => true,
        'message' => 'Keranjang diperbarui.',
        'cart_count' => $summary['item_count'],
        'summary' => $summary,
    ]);
}

if ($action === 'remove') {
    $cartKey = (string)($input['cart_key'] ?? '');
    unset($_SESSION['cart'][$cartKey]);
    $summary = calculate_cart_summary($pdo);
    json_response([
        'ok' => true,
        'message' => 'Item dihapus dari keranjang.',
        'cart_count' => $summary['item_count'],
        'summary' => $summary,
    ]);
}

if ($action === 'checkout') {
    $storeStatus = get_store_status();
    if (!$storeStatus['can_order']) {
        json_response(['ok' => false, 'message' => 'Maaf, batas pemesanan (Last Order 01.30 WIB) telah berakhir atau kedai sedang tutup.'], 403);
    }

    $table = resolve_current_table($pdo);
    if (!$table) {
        json_response(['ok' => false, 'message' => 'Nomor meja belum dipilih atau tidak valid.'], 400);
    }

    $idempotencyKey = trim((string)($input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '' && isset($_SESSION['processed_checkouts'][$idempotencyKey])) {
        $existingCode = $_SESSION['processed_checkouts'][$idempotencyKey];
        json_response([
            'ok' => true,
            'message' => 'Pesanan sudah tercatat sebelumnya.',
            'order_code' => $existingCode,
            'redirect' => 'index.php?page=payment&code=' . urlencode($existingCode),
        ]);
    }

    $summary = calculate_cart_summary($pdo);
    if (empty($summary['items'])) {
        json_response(['ok' => false, 'message' => 'Keranjang masih kosong.'], 400);
    }
    if ($summary['has_unavailable']) {
        json_response(['ok' => false, 'message' => 'Ada menu di keranjang yang baru saja habis. Hapus item habis terlebih dahulu sebelum checkout.'], 409);
    }

    $customerName = mb_substr(trim((string)($input['customer_name'] ?? '')), 0, 80);
    if ($customerName === '') {
        $customerName = 'Pelanggan Meja ' . $table['table_number'];
    }
    $customerNotes = mb_substr(trim((string)($input['customer_notes'] ?? '')), 0, 250);

    $pdo->beginTransaction();
    try {
        $orderCode = 'DJ-' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $queueInfo = calculate_estimated_minutes($pdo);

        $stmtOrder = $pdo->prepare(
            'INSERT INTO orders (order_code, table_id, customer_name, order_status, subtotal, service_fee, total_amount, customer_notes, estimated_minutes)
             VALUES (:code, :tid, :cname, :status, :sub, :fee, :total, :notes, :est)'
        );
        $stmtOrder->execute([
            ':code' => $orderCode,
            ':tid' => (int)$table['id'],
            ':cname' => $customerName,
            ':status' => 'pending_payment',
            ':sub' => $summary['subtotal'],
            ':fee' => $summary['service_fee'],
            ':total' => $summary['total'],
            ':notes' => $customerNotes !== '' ? $customerNotes : null,
            ':est' => $queueInfo['estimated_minutes'],
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $stmtItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, menu_item_id, variant_id, quantity, unit_price_snapshot, item_subtotal, item_note)
             VALUES (:oid, :mid, :vid, :qty, :unit, :sub, :note)'
        );
        foreach ($summary['items'] as $item) {
            $stmtItem->execute([
                ':oid' => $orderId,
                ':mid' => $item['menu_item_id'],
                ':vid' => $item['variant_id'],
                ':qty' => $item['quantity'],
                ':unit' => $item['unit_price'],
                ':sub' => $item['line_subtotal'],
                ':note' => $item['note'] !== '' ? $item['note'] : null,
            ]);
        }

        $expiresAt = date('Y-m-d H:i:s', time() + (PAYMENT_TIMEOUT_MINUTES * 60));
        $qrisPayload = '00020101021226580014ID.GO.QRIS.WWW011893600999000001020352045812530336054'
            . str_pad((string)strlen((string)(int)$summary['total']), 2, '0', STR_PAD_LEFT)
            . (int)$summary['total']
            . '5802ID5918Kedai Kopi Djambu6010Yogyakarta6212' . $orderCode . '6304DJMB';

        $stmtPay = $pdo->prepare(
            'INSERT INTO payments (order_id, payment_method, qris_payload, amount, status, expires_at)
             VALUES (:oid, :method, :payload, :amount, :status, :exp)'
        );
        $stmtPay->execute([
            ':oid' => $orderId,
            ':method' => 'QRIS',
            ':payload' => $qrisPayload,
            ':amount' => $summary['total'],
            ':status' => 'unpaid',
            ':exp' => $expiresAt,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok' => false, 'message' => 'Gagal memproses pesanan: ' . $e->getMessage()], 500);
    }

    $_SESSION['cart'] = [];
    $_SESSION['last_order_code'] = $orderCode;
    if ($idempotencyKey !== '') {
        $_SESSION['processed_checkouts'][$idempotencyKey] = $orderCode;
    }

    json_response([
        'ok' => true,
        'message' => 'Nota pesanan berhasil dibuat. Silakan selesaikan pembayaran QRIS.',
        'order_code' => $orderCode,
        'order_id' => $orderId,
        'total_amount' => $summary['total'],
        'redirect' => 'index.php?page=payment&code=' . urlencode($orderCode),
    ]);
}

json_response(['ok' => false, 'message' => 'Aksi tidak dikenal.'], 400);
