<?php
// modules/kitchen/update_status.php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_check.php';

$user = require_auth(['staff', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: board.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Token CSRF tidak valid.');
}

$orderId = (int)($_POST['order_id'] ?? 0);
$newStatus = (string)($_POST['new_status'] ?? '');
$allowedStatuses = ['received', 'processing', 'ready', 'completed', 'cancelled'];

if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('UPDATE orders SET order_status = :st, updated_at = :upd WHERE id = :id');
    $stmt->execute([
        ':st' => $newStatus,
        ':upd' => date('Y-m-d H:i:s'),
        ':id' => $orderId,
    ]);
}

header('Location: board.php');
exit;
