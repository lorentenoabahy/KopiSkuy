<?php
// api/table_action.php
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

$tableNum = str_pad(preg_replace('/[^0-9A-Za-z]/', '', (string)($input['table_number'] ?? '')), 2, '0', STR_PAD_LEFT);
if ($tableNum === '00' || $tableNum === '') {
    json_response(['ok' => false, 'message' => 'Nomor meja tidak boleh kosong.'], 400);
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('SELECT * FROM tables WHERE table_number = :num AND is_active = 1 LIMIT 1');
$stmt->execute([':num' => $tableNum]);
$table = $stmt->fetch();

if (!$table) {
    json_response(['ok' => false, 'message' => "Meja {$tableNum} tidak ditemukan atau sedang nonaktif."], 404);
}

$_SESSION['table_number'] = $table['table_number'];
$_SESSION['table_id'] = (int)$table['id'];

json_response([
    'ok' => true,
    'message' => "Meja aktif diubah ke Meja {$table['table_number']}.",
    'table' => [
        'id' => (int)$table['id'],
        'table_number' => $table['table_number'],
        'location' => format_table_location($table['location']),
    ],
]);
