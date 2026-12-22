<?php
// tests/run_tests.php - Pengujian Lokal Terstruktur End-to-End (CLI + HTTP CGI SAPI)
declare(strict_types=1);

$projectRoot = realpath(__DIR__ . '/..');
$phpBin = PHP_BINARY;
$phpCgi = dirname($phpBin) . DIRECTORY_SEPARATOR . (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'php-cgi.exe' : 'php-cgi');
if (!file_exists($phpCgi)) {
    echo "[FATAL] php-cgi tidak ditemukan di {$phpCgi}" . PHP_EOL;
    exit(1);
}

$passed = 0;
$failed = 0;
$results = [];

function record_result(string $id, string $name, bool $ok, string $detail = ''): void {
    global $passed, $failed, $results;
    if ($ok) {
        $passed++;
        echo "[PASS] {$id} - {$name}" . ($detail !== '' ? " ({$detail})" : "") . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$id} - {$name}" . ($detail !== '' ? " => {$detail})" : "") . PHP_EOL;
    }
    $results[] = ['id' => $id, 'name' => $name, 'ok' => $ok, 'detail' => $detail];
}

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

echo "=== KEDAI KOPI DJAMBU - STRUCTURED LOCAL TEST SUITE ===" . PHP_EOL;

// ---------------------------------------------------------------------------
// 1. PHP SYNTAX CHECK
// ---------------------------------------------------------------------------
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot));
$phpFiles = [];
foreach ($rii as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $phpFiles[] = $file->getPathname();
    }
}
$lintErrors = [];
foreach ($phpFiles as $f) {
    $out = [];
    $code = 0;
    exec('"' . $phpBin . '" -l "' . $f . '" 2>&1', $out, $code);
    if ($code !== 0) {
        $lintErrors[] = basename($f) . ': ' . implode(' ', $out);
    }
}
record_result(
    'TC-00-LINT',
    'Validasi Sintaks Seluruh File PHP',
    empty($lintErrors),
    count($phpFiles) . ' file diperiksa' . (empty($lintErrors) ? '' : ' | Error: ' . implode('; ', $lintErrors))
);

// ---------------------------------------------------------------------------
// 2. ISOLATED DATABASE & UNIT CHECKS
// ---------------------------------------------------------------------------
$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'djambu_test_' . bin2hex(random_bytes(4)) . '.sqlite';
$sessDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'djambu_sess_' . bin2hex(random_bytes(4));
mkdir($sessDir, 0777, true);

putenv('DJAMBU_DB_DRIVER=sqlite');
putenv('DJAMBU_SQLITE_PATH=' . $tempDb);
putenv('DJAMBU_SIM_TIME=');

require_once $projectRoot . '/includes/helper.php';

try {
    $pdo = Database::getConnection();
    $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $tableCount = (int)$pdo->query('SELECT COUNT(*) FROM tables')->fetchColumn();
    $catCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_categories')->fetchColumn();
    $menuCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    $varCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_variants')->fetchColumn();

    $adminHash = (string)$pdo->query("SELECT password_hash FROM users WHERE username='admin'")->fetchColumn();
    $baristaHash = (string)$pdo->query("SELECT password_hash FROM users WHERE username='barista'")->fetchColumn();

    assert_true($userCount === 3, "Expected 3 users, got {$userCount}");
    assert_true($tableCount === 8, "Expected 8 tables, got {$tableCount}");
    assert_true($catCount === 5, "Expected 5 categories, got {$catCount}");
    assert_true($menuCount === 16, "Expected 16 menu items, got {$menuCount}");
    assert_true($varCount === 12, "Expected 12 variants, got {$varCount}");
    assert_true(password_verify('password123', $adminHash), 'Admin password hash invalid');
    assert_true(password_verify('password123', $baristaHash), 'Barista password hash invalid');
    record_result('TC-01-DB', 'Integritas Skema SQLite, Seed Data & Bcrypt Password Hash', true, "{$menuCount} menu, {$tableCount} meja, {$userCount} akun");
} catch (Throwable $e) {
    record_result('TC-01-DB', 'Integritas Skema SQLite, Seed Data & Bcrypt Password Hash', false, $e->getMessage());
}

try {
    $sOpen = get_store_status(mktime(20, 30, 0));
    $sLastOk = get_store_status(mktime(1, 25, 0));
    $sLastExpired = get_store_status(mktime(1, 35, 0));
    $sClosed = get_store_status(mktime(8, 15, 0));

    assert_true($sOpen['is_open'] && $sOpen['can_order'] && $sOpen['greeting'] === 'Selamat Malam', '20:30 check failed');
    assert_true($sLastOk['is_open'] && $sLastOk['can_order'], '01:25 check failed');
    assert_true($sLastExpired['is_open'] && !$sLastExpired['can_order'], '01:35 last-order block failed');
    assert_true(!$sClosed['is_open'] && !$sClosed['can_order'] && $sClosed['greeting'] === 'Selamat Pagi', '08:15 closed check failed');

    $est = calculate_estimated_minutes($pdo);
    assert_true($est['estimated_minutes'] === (8 + 2 * $est['active_queue']), 'Estimate formula mismatch');
    record_result('TC-02-RULES', 'Unit Test Jam Buka, Last Order 01.30 WIB, Sapaan & Estimasi Antrean', true, "active_queue={$est['active_queue']}, est={$est['estimated_minutes']}m");
} catch (Throwable $e) {
    record_result('TC-02-RULES', 'Unit Test Jam Buka, Last Order 01.30 WIB, Sapaan & Estimasi Antrean', false, $e->getMessage());
}

// ---------------------------------------------------------------------------
// 3. HTTP CGI REQUEST RUNNER (FULL SAPI + SESSION + COOKIES + REDIRECTS)
// ---------------------------------------------------------------------------
function cgi_req(string $pathWithQuery, array &$cookieJar, string $method = 'GET', array|string|null $body = null, bool $isJson = false, bool $follow = false): array {
    global $projectRoot, $phpCgi, $tempDb, $sessDir;

    $parts = parse_url($pathWithQuery);
    $scriptPath = '/' . ltrim($parts['path'] ?? 'index.php', '/');
    $queryStr = $parts['query'] ?? '';
    $scriptFilename = $projectRoot . str_replace('/', DIRECTORY_SEPARATOR, $scriptPath);

    $rawBody = '';
    $contentType = '';
    if ($method === 'POST') {
        if (is_array($body)) {
            $rawBody = http_build_query($body);
            $contentType = 'application/x-www-form-urlencoded';
        } elseif (is_string($body)) {
            $rawBody = $body;
            $contentType = $isJson ? 'application/json' : 'application/x-www-form-urlencoded';
        }
    }

    $cookiePairs = [];
    foreach ($cookieJar as $k => $v) {
        $cookiePairs[] = "{$k}={$v}";
    }

    $env = array_merge($_ENV, getenv(), [
        'REDIRECT_STATUS' => '200',
        'REQUEST_METHOD'  => $method,
        'SCRIPT_FILENAME' => $scriptFilename,
        'SCRIPT_NAME'     => $scriptPath,
        'REQUEST_URI'     => $pathWithQuery,
        'QUERY_STRING'    => $queryStr,
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'GATEWAY_INTERFACE' => 'CGI/1.1',
        'CONTENT_TYPE'    => $contentType,
        'CONTENT_LENGTH'  => (string)strlen($rawBody),
        'HTTP_COOKIE'     => implode('; ', $cookiePairs),
        'DJAMBU_DB_DRIVER'  => 'sqlite',
        'DJAMBU_SQLITE_PATH'=> $tempDb,
        'DJAMBU_AI_MODE'    => 'local',
    ]);

    $cmd = "\"{$phpCgi}\" -d session.save_path=\"{$sessDir}\"";
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = proc_open($cmd, $descriptors, $pipes, dirname($scriptFilename), $env);
    if (!is_resource($proc)) {
        throw new RuntimeException("Gagal menjalankan php-cgi untuk {$pathWithQuery}");
    }

    fwrite($pipes[0], $rawBody);
    fclose($pipes[0]);
    $rawOut = stream_get_contents($pipes[1]);
    $errOut = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    $sepPos = strpos($rawOut, "\r\n\r\n");
    $sepLen = 4;
    if ($sepPos === false) {
        $sepPos = strpos($rawOut, "\n\n");
        $sepLen = 2;
    }
    if ($sepPos === false) {
        throw new RuntimeException("Respons CGI tidak valid ({$pathWithQuery}): {$rawOut} | {$errOut}");
    }

    $rawHeaders = substr($rawOut, 0, $sepPos);
    $respBody = substr($rawOut, $sepPos + $sepLen);
    $status = 200;
    $location = null;

    foreach (preg_split('/\r?\n/', $rawHeaders) as $line) {
        if (stripos($line, 'Status:') === 0) {
            if (preg_match('/Status:\s*(\d+)/i', $line, $m)) {
                $status = (int)$m[1];
            }
        } elseif (stripos($line, 'Set-Cookie:') === 0) {
            if (preg_match('/Set-Cookie:\s*([^=;\s]+)=([^;\r\n]*)/i', $line, $m)) {
                $cookieJar[$m[1]] = $m[2];
            }
        } elseif (stripos($line, 'Location:') === 0) {
            $location = trim(substr($line, 9));
            if ($status === 200) {
                $status = 302;
            }
        }
    }

    if ($follow && $location !== null && in_array($status, [301, 302, 303, 307], true)) {
        $nextUrl = $location;
        if (!str_starts_with($nextUrl, '/')) {
            $baseDir = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
            $nextUrl = ($baseDir === '' ? '' : $baseDir) . '/' . $nextUrl;
        }
        return cgi_req($nextUrl, $cookieJar, 'GET', null, false, false);
    }

    return [
        'status' => $status,
        'headers' => $rawHeaders,
        'location' => $location,
        'body' => $respBody,
    ];
}

function extract_csrf(string $html): string {
    if (preg_match('/data-csrf="([a-f0-9]+)"/', $html, $m)) {
        return $m[1];
    }
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

$cookieCust = [];
$cookieStaff = [];
$cookieAdmin = [];

try {
    // TC-03: Home & Table Detection + CSRF Extraction
    $rHome = cgi_req('/index.php?page=home&table=07&sim_time=20:30', $cookieCust);
    $custCsrf = extract_csrf($rHome['body']);
    assert_true($rHome['status'] === 200, "Home status {$rHome['status']}");
    assert_true(str_contains($rHome['body'], 'Meja 07'), 'Meja 07 not shown');
    assert_true(str_contains($rHome['body'], 'Selamat Malam'), 'Greeting Selamat Malam missing');
    assert_true($custCsrf !== '', 'Customer CSRF token missing');
    record_result('TC-03-HOME', 'SCR-01 Deteksi QR Meja 07, Sapaan Malam & CSRF Token', true);

    // TC-04: Invalid QR fallback & Table Switch API
    $rBadQr = cgi_req('/index.php?page=home&table=99', $cookieCust);
    assert_true($rBadQr['status'] === 200 && str_contains($rBadQr['body'], 'tidak dikenali'), 'Invalid QR alert missing');

    $rTblBad = cgi_req('/api/table_action.php', $cookieCust, 'POST', json_encode(['table_number' => '99', 'csrf_token' => $custCsrf]), true);
    assert_true($rTblBad['status'] === 404, 'Expected 404 for nonexistent table');

    $rTblOk = cgi_req('/api/table_action.php', $cookieCust, 'POST', json_encode(['table_number' => '04', 'csrf_token' => $custCsrf]), true);
    $jTbl = json_decode($rTblOk['body'], true);
    assert_true($rTblOk['status'] === 200 && ($jTbl['ok'] ?? false) && $jTbl['table']['table_number'] === '04', 'Table switch to 04 failed');
    record_result('TC-04-TABLE', 'Fallback QR Rusak & Ganti Meja Manual ke Meja 04', true);

    // TC-05: Menu, Sold Out Blocking, Variant Pricing & Cart
    $rMenu = cgi_req('/index.php?page=menu', $cookieCust);
    assert_true($rMenu['status'] === 200 && str_contains($rMenu['body'], 'Kentang Goreng Krispi') && str_contains($rMenu['body'], 'Habis'), 'Menu page sold out badge missing');

    $rAddSold = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'add', 'menu_item_id' => 16, 'quantity' => 1, 'csrf_token' => $custCsrf]), true);
    assert_true($rAddSold['status'] === 409, "Expected 409 for sold out item, got {$rAddSold['status']}");

    // Add Indomie (id=13, base 10000) + variant Telur (id=2, +3000) x 2 = 26000
    $rAddOk = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'add', 'menu_item_id' => 13, 'variant_id' => 2, 'quantity' => 2, 'note' => 'Kuah pedas', 'csrf_token' => $custCsrf]), true);
    $jAdd = json_decode($rAddOk['body'], true);
    assert_true($rAddOk['status'] === 200 && ($jAdd['ok'] ?? false) && (float)$jAdd['summary']['total'] === 26000.0, 'Server-side cart total mismatch');
    record_result('TC-05-CART', 'SCR-02/03/04 Blokir Item Habis & Kalkulasi Harga Varian Server-Side', true, 'Subtotal 2x Indomie+Telur = Rp26.000');

    // TC-06: Last Order Gate & Checkout Idempotency + QRIS Payment Simulation
    cgi_req('/index.php?page=cart&sim_time=01:40', $cookieCust);
    $rLate = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'checkout', 'idempotency_key' => 'idem-late', 'csrf_token' => $custCsrf]), true);
    assert_true($rLate['status'] === 403, "Expected 403 after last order, got {$rLate['status']}");

    cgi_req('/index.php?page=cart&sim_time=20:30', $cookieCust);
    $idemKey = 'idem-' . bin2hex(random_bytes(6));
    $rCo1 = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'checkout', 'idempotency_key' => $idemKey, 'customer_name' => 'Rani Tester', 'csrf_token' => $custCsrf]), true);
    $jCo1 = json_decode($rCo1['body'], true);
    assert_true($rCo1['status'] === 200 && ($jCo1['ok'] ?? false) && !empty($jCo1['order_code']), 'Checkout failed');
    $orderCode = $jCo1['order_code'];

    // Double submit check
    $rCo2 = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'checkout', 'idempotency_key' => $idemKey, 'csrf_token' => $custCsrf]), true);
    $jCo2 = json_decode($rCo2['body'], true);
    assert_true(($jCo2['order_code'] ?? '') === $orderCode, 'Idempotency double-submit failed');

    // Simulate QRIS Paid
    $rPayPage = cgi_req('/index.php?page=payment&code=' . urlencode($orderCode), $cookieCust);
    assert_true($rPayPage['status'] === 200 && str_contains($rPayPage['body'], $orderCode), 'SCR-05 payment page failed');

    $rPay = cgi_req('/api/payment_action.php', $cookieCust, 'POST', json_encode(['action' => 'simulate_paid', 'order_code' => $orderCode, 'csrf_token' => $custCsrf]), true);
    $jPay = json_decode($rPay['body'], true);
    assert_true($rPay['status'] === 200 && ($jPay['order_status'] ?? '') === 'received', 'Payment simulation failed');
    record_result('TC-06-CHECKOUT-QRIS', 'Last Order Gate (01.30 WIB), Checkout Idempoten & Simulasi QRIS', true, "Order {$orderCode} -> received");

    // TC-07: Auth Guard, Barista KDS Transition & Live Polling SCR-06
    $rUnauth = cgi_req('/modules/kitchen/board.php', $cookieStaff);
    assert_true($rUnauth['status'] === 302 && str_contains((string)$rUnauth['location'], 'login.php'), 'Unauthenticated board access should redirect to login');

    $rLoginGet = cgi_req('/login.php', $cookieStaff);
    $staffCsrf = extract_csrf($rLoginGet['body']);
    $rLoginPost = cgi_req('/login.php', $cookieStaff, 'POST', ['username' => 'barista', 'password' => 'password123', 'csrf_token' => $staffCsrf]);
    assert_true($rLoginPost['status'] === 302, 'Barista login failed');

    $rBoard = cgi_req('/modules/kitchen/board.php', $cookieStaff);
    assert_true($rBoard['status'] === 200 && str_contains($rBoard['body'], $orderCode), 'New order not visible on Barista KDS Board');
    $boardCsrf = extract_csrf($rBoard['body']);

    // Check role restriction: barista cannot create menu
    $rStaffDeny = cgi_req('/modules/admin/menu_manage.php', $cookieStaff, 'POST', ['action' => 'create_menu', 'name' => 'Ilegal', 'base_price' => 15000, 'csrf_token' => $boardCsrf]);
    assert_true(str_contains($rStaffDeny['body'], 'Hanya Admin/Pemilik'), 'Staff role restriction on create_menu failed');

    // Barista transitions order: received -> processing -> ready
    $createdOrderId = (int)$pdo->query("SELECT id FROM orders WHERE order_code = " . $pdo->quote($orderCode))->fetchColumn();
    cgi_req('/modules/kitchen/update_status.php', $cookieStaff, 'POST', ['order_id' => $createdOrderId, 'new_status' => 'processing', 'csrf_token' => $boardCsrf]);
    cgi_req('/modules/kitchen/update_status.php', $cookieStaff, 'POST', ['order_id' => $createdOrderId, 'new_status' => 'ready', 'csrf_token' => $boardCsrf]);

    $rPoll = cgi_req('/api/order_poll.php?code=' . urlencode($orderCode), $cookieCust);
    $jPoll = json_decode($rPoll['body'], true);
    assert_true($rPoll['status'] === 200 && ($jPoll['order_status'] ?? '') === 'ready' && (int)($jPoll['step'] ?? 0) === 3, 'Live order polling did not reflect ready status');
    record_result('TC-07-KDS-POLL', 'SCR-09/10/06 RBAC Barista, Transisi KDS & Polling Live Tracker', true, "{$orderCode} status={$jPoll['order_status']} step={$jPoll['step']}");

    // TC-08: Admin CRUD Menu (SCR-11) & Reservation (SCR-08 -> SCR-12)
    $rAdminLoginGet = cgi_req('/login.php', $cookieAdmin);
    $adminLoginCsrf = extract_csrf($rAdminLoginGet['body']);
    $rAdminLogin = cgi_req('/login.php', $cookieAdmin, 'POST', ['username' => 'admin', 'password' => 'password123', 'csrf_token' => $adminLoginCsrf]);
    assert_true($rAdminLogin['status'] === 302, 'Admin login failed');

    $rMenuMgr = cgi_req('/modules/admin/menu_manage.php', $cookieAdmin);
    $adminCsrf = extract_csrf($rMenuMgr['body']);
    $rCreateMenu = cgi_req('/modules/admin/menu_manage.php', $cookieAdmin, 'POST', [
        'action' => 'create_menu',
        'name' => 'Kopi Klepon Uji',
        'category_id' => 2,
        'base_price' => 17500,
        'label' => 'baru',
        'description' => 'Racikan pandan gula merah',
        'is_coffee' => '1',
        'csrf_token' => $adminCsrf,
    ]);
    assert_true($rCreateMenu['status'] === 200 && str_contains($rCreateMenu['body'], 'Kopi Klepon Uji'), 'Admin create menu failed');

    // Customer Reservation past date rejected, valid accepted & admin approves
    $rResGet = cgi_req('/index.php?page=reservation', $cookieCust);
    $resCsrf = extract_csrf($rResGet['body']);
    $rResPast = cgi_req('/index.php?page=reservation', $cookieCust, 'POST', [
        'pic_name' => 'Test Past',
        'whatsapp_number' => '081234567890',
        'reservation_date' => '2020-01-01',
        'reservation_time' => '19:00',
        'party_size' => 6,
        'room_type' => 'indoor_ac',
        'csrf_token' => $resCsrf,
    ]);
    assert_true(str_contains($rResPast['body'], 'tidak boleh di masa lalu'), 'Past reservation date was not rejected');

    $futureDate = date('Y-m-d', strtotime('+3 days'));
    $rResOk = cgi_req('/index.php?page=reservation', $cookieCust, 'POST', [
        'pic_name' => 'Komunitas Uji Lokal',
        'whatsapp_number' => '081299988877',
        'reservation_date' => $futureDate,
        'reservation_time' => '19:30',
        'party_size' => 8,
        'room_type' => 'rooftop_outdoor',
        'special_request' => 'Meja panjang rooftop',
        'csrf_token' => $resCsrf,
    ], false, true);
    assert_true(str_contains($rResOk['body'], 'Permintaan Reservasi Terkirim!'), 'Reservation confirmation SCR-08b failed');

    $newResId = (int)$pdo->query("SELECT id FROM reservations WHERE pic_name = 'Komunitas Uji Lokal' ORDER BY id DESC LIMIT 1")->fetchColumn();
    assert_true($newResId > 0, 'Reservation not persisted in DB');
    $rApprove = cgi_req('/modules/admin/reservations.php', $cookieAdmin, 'POST', [
        'reservation_id' => $newResId,
        'status' => 'confirmed',
        'csrf_token' => $adminCsrf,
    ]);
    $resStatusDb = (string)$pdo->query("SELECT status FROM reservations WHERE id = {$newResId}")->fetchColumn();
    assert_true($rApprove['status'] === 200 && $resStatusDb === 'confirmed', 'Admin reservation approval failed');
    record_result('TC-08-ADMIN-RESV', 'SCR-11 CRUD Admin & SCR-08/12 Validasi + Persetujuan Reservasi', true);

    // TC-09: Djambu AI Curated & Guardrails (SCR-07)
    $rAiMenu = cgi_req('/api/ai_query.php', $cookieCust, 'POST', json_encode(['query' => 'Kopi segar di bawah 18rb', 'csrf_token' => $custCsrf]), true);
    $jAiMenu = json_decode($rAiMenu['body'], true);
    assert_true($rAiMenu['status'] === 200 && ($jAiMenu['intent'] ?? '') === 'menu_recommendation' && !empty($jAiMenu['items']), 'AI menu budget query failed');
    foreach ($jAiMenu['items'] as $aiIt) {
        assert_true((float)$aiIt['base_price'] <= 18000.0, 'AI returned item exceeding budget 18000');
    }

    $rAiWifi = cgi_req('/api/ai_query.php', $cookieCust, 'POST', json_encode(['query' => 'Ada WiFi dan colokan?', 'csrf_token' => $custCsrf]), true);
    $jAiWifi = json_decode($rAiWifi['body'], true);
    assert_true(($jAiWifi['intent'] ?? '') === 'facility_info' && str_contains($jAiWifi['reply'], 'Djambu_Nugas'), 'AI facility info failed');

    $rAiOut = cgi_req('/api/ai_query.php', $cookieCust, 'POST', json_encode(['query' => 'Bagaimana prediksi saham kripto besok?', 'csrf_token' => $custCsrf]), true);
    $jAiOut = json_decode($rAiOut['body'], true);
    assert_true(($jAiOut['intent'] ?? '') === 'out_of_domain' && empty($jAiOut['items']), 'AI out-of-domain guardrail failed');
    record_result('TC-09-AI-ENGINE', 'SCR-07 AI Terkurasi (Filter Budget, Info WiFi & Tolak Luar Domain)', true);

    // TC-10: CSRF Protection & Prototype Hub
    $rCsrfFail = cgi_req('/api/cart_action.php', $cookieCust, 'POST', json_encode(['action' => 'add', 'menu_item_id' => 1, 'csrf_token' => 'badtoken']), true);
    assert_true($rCsrfFail['status'] === 403, 'CSRF validation did not block invalid token');

    $rProto = cgi_req('/index.php?page=prototype', $cookieCust);
    assert_true($rProto['status'] === 200 && str_contains($rProto['body'], 'Alur Prototipe Kedai Kopi Djambu'), 'Prototype hub failed');
    record_result('TC-10-CSRF-HUB', 'Proteksi CSRF API & Prototype Flow Hub', true);

    // TC-11: Verify all menu images exist locally in public/assets/images and render cleanly
    $imgRows = $pdo->query('SELECT id, name, image_url FROM menu_items')->fetchAll();
    foreach ($imgRows as $ir) {
        $imgUrl = (string)$ir['image_url'];
        assert_true(str_starts_with($imgUrl, 'public/assets/images/'), "Menu #{$ir['id']} invalid path: {$imgUrl}");
        $fullImg = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imgUrl);
        assert_true(file_exists($fullImg) && filesize($fullImg) > 5000, "Missing or empty image file: {$fullImg}");
    }
    foreach ([$rHome['body'], $rMenu['body'], $rMenuMgr['body']] as $htmlBody) {
        assert_true(!str_contains($htmlBody, 'assets/img/menu/'), 'Found leftover SVG placeholder reference in HTML');
        assert_true(!str_contains($htmlBody, 'lh3.googleusercontent.com'), 'Found leftover external Google CDN URL in HTML');
        assert_true(str_contains($htmlBody, 'public/assets/images/'), 'Expected local public/assets/images path in rendered HTML');
    }
    record_result('TC-11-IMAGES', 'Verifikasi Gambar Asli Stitch Lokal (public/assets/images) pada DB & HTML', true, count($imgRows) . ' item menu terverifikasi');

    // TC-12: Verify health endpoint & InfinityFree/GitHub integration metadata
    $rHealth = cgi_req('/api/health.php', $cookieCust);
    $jHealth = json_decode($rHealth['body'], true);
    assert_true(
        $rHealth['status'] === 200
        && ($jHealth['ok'] ?? false)
        && ($jHealth['production_domain'] ?? '') === 'kedaikopidjambu.free.je'
        && ($jHealth['github_repo'] ?? '') === 'https://github.com/lorentenoabahy/KopiSkuy.git'
        && ($jHealth['database']['connected'] ?? false),
        'Health endpoint metadata or DB status mismatch'
    );
    record_result('TC-12-HEALTH-INF', 'Diagnostik api/health.php, Domain InfinityFree & Integrasi GitHub', true, "domain={$jHealth['production_domain']}");

    // TC-13: QR token resolver (?qr=...), QR Meja page, QRIS SVG box, and form-urlencoded POST (InfinityFree compatibility)
    $rQrValid = cgi_req('/index.php?page=home&qr=token_meja_05_djambu_rooftop', $cookieCust);
    assert_true($rQrValid['status'] === 200 && str_contains($rQrValid['body'], 'Meja 05'), 'Valid ?qr= token did not resolve Meja 05');

    $rQrBad = cgi_req('/index.php?page=home&qr=invalid_qr_xyz', $cookieCust);
    assert_true($rQrBad['status'] === 200 && str_contains($rQrBad['body'], 'tidak dikenali'), 'Invalid ?qr= token did not show fallback warning');

    $rQrPage = cgi_req('/index.php?page=qr-meja', $cookieCust);
    assert_true($rQrPage['status'] === 200 && str_contains($rQrPage['body'], 'token_meja_07_djambu_garden') && str_contains($rQrPage['body'], 'qrcode.min.js'), 'QR Meja page failed');

    $rAiForm = cgi_req('/api/ai_query.php', $cookieCust, 'POST', ['query' => 'Ada WiFi?', 'csrf_token' => $custCsrf], false);
    $jAiForm = json_decode($rAiForm['body'], true);
    assert_true($rAiForm['status'] === 200 && ($jAiForm['ok'] ?? false) && ($jAiForm['intent'] ?? '') === 'facility_info', 'Form-urlencoded AI POST failed');

    assert_true(str_contains($rPayPage['body'], 'qrisQrBox') && str_contains($rPayPage['body'], 'qrcode.min.js'), 'Dynamic QRIS SVG container missing');
    record_result('TC-13-QR-FORM', 'Resolver Token QR Meja (?qr=), Halaman QR Meja, QRIS Dinamis & Form POST', true);

    // TC-14: Verify favicon link and HTML5 error boundary on DB failure
    $rAssist = cgi_req('/index.php?page=assistant', $cookieCust);
    assert_true(
        str_contains($rHome['body'], '<!DOCTYPE html>')
        && str_contains($rHome['body'], 'logo-djambu.svg')
        && str_contains($rAssist['body'], '<!DOCTYPE html>')
        && str_contains($rQrPage['body'], '<!DOCTYPE html>'),
        'Missing DOCTYPE or favicon link on rendered customer pages'
    );
    record_result('TC-14-HTML-BOUNDARY', 'Verifikasi DOCTYPE HTML5, Favicon & Guard Halaman Utama/AI/QR Meja', true);

    // TC-15: Full cart update_qty & remove, Admin price/stock toggle, order_status page, logout & SQL cleanliness
    $rAddTmp = cgi_req('/api/cart_action.php', $cookieCust, 'POST', ['action' => 'add', 'menu_item_id' => 1, 'quantity' => 1, 'csrf_token' => $custCsrf], false);
    $jAddTmp = json_decode($rAddTmp['body'], true);
    assert_true(($jAddTmp['ok'] ?? false) && !empty($jAddTmp['summary']['items'][0]['cart_key']), 'Cart add failed in TC-15');
    $tmpKey = $jAddTmp['summary']['items'][0]['cart_key'];

    $rUpdTmp = cgi_req('/api/cart_action.php', $cookieCust, 'POST', ['action' => 'update_qty', 'cart_key' => $tmpKey, 'delta' => 2, 'csrf_token' => $custCsrf], false);
    $jUpdTmp = json_decode($rUpdTmp['body'], true);
    assert_true(($jUpdTmp['cart_count'] ?? 0) === 3, 'Cart update_qty failed');

    $rRemTmp = cgi_req('/api/cart_action.php', $cookieCust, 'POST', ['action' => 'remove', 'cart_key' => $tmpKey, 'csrf_token' => $custCsrf], false);
    $jRemTmp = json_decode($rRemTmp['body'], true);
    assert_true(($jRemTmp['cart_count'] ?? -1) === 0, 'Cart remove failed');

    // Order status page & Cart empty state page
    $rOrdPage = cgi_req('/index.php?page=order-status&code=' . urlencode($orderCode), $cookieCust);
    $rCartEmpty = cgi_req('/index.php?page=cart', $cookieCust);
    assert_true($rOrdPage['status'] === 200 && str_contains($rOrdPage['body'], $orderCode) && str_contains($rOrdPage['body'], 'Siap Diantar ke Meja'), 'SCR-06 order-status page failed');
    assert_true($rCartEmpty['status'] === 200 && str_contains($rCartEmpty['body'], 'Keranjang Masih Kosong'), 'SCR-04 empty cart state failed');

    // Admin toggle stock & update price, then logout
    $rToggle = cgi_req('/modules/admin/menu_manage.php', $cookieAdmin, 'POST', ['action' => 'toggle_availability', 'menu_id' => 1, 'is_available' => 0, 'csrf_token' => $adminCsrf]);
    assert_true((int)$pdo->query('SELECT is_available FROM menu_items WHERE id = 1')->fetchColumn() === 0, 'Toggle stock to 0 failed');
    cgi_req('/modules/admin/menu_manage.php', $cookieAdmin, 'POST', ['action' => 'toggle_availability', 'menu_id' => 1, 'is_available' => 1, 'csrf_token' => $adminCsrf]);
    assert_true((int)$pdo->query('SELECT is_available FROM menu_items WHERE id = 1')->fetchColumn() === 1, 'Toggle stock back to 1 failed');

    $rLogout = cgi_req('/logout.php', $cookieAdmin);
    assert_true($rLogout['status'] === 302 && str_contains((string)$rLogout['location'], 'login.php'), 'Logout redirect failed');
    $rAfterLogout = cgi_req('/modules/admin/menu_manage.php', $cookieAdmin);
    assert_true($rAfterLogout['status'] === 302 && str_contains((string)$rAfterLogout['location'], 'login.php'), 'Admin session should be destroyed after logout');

    // Check infinityfree_import.sql has no BOM and no stray leading char
    $sqlRaw = (string)file_get_contents($projectRoot . '/database/infinityfree_import.sql');
    assert_true(str_starts_with($sqlRaw, '-- =='), 'infinityfree_import.sql has invalid header or BOM');
    record_result('TC-15-FULL-E2E', 'Cart Qty/Remove, SCR-06 Page, Admin Stock Toggle, Logout & SQL Import Check', true);
} catch (Throwable $e) {
    record_result('TC-E2E-ERR', 'Pengujian Alur Prototipe HTTP E2E', false, $e->getMessage());
} finally {
    if (file_exists($tempDb)) {
        @unlink($tempDb);
    }
    if (is_dir($sessDir)) {
        foreach (glob($sessDir . DIRECTORY_SEPARATOR . '*') ?: [] as $sf) {
            @unlink($sf);
        }
        @rmdir($sessDir);
    }
}

echo PHP_EOL . "RINGKASAN: {$passed} LULUS, {$failed} GAGAL." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
