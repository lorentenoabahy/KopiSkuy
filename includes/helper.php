<?php
// includes/helper.php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        $isDirectHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if ($isDirectHttps) {
            @ini_set('session.cookie_secure', '1');
        }
        @ini_set('session.use_strict_mode', '1');
    }
    @session_start();
}

/** Sanitasi Output String (XSS Protection) */
function e(string|int|float|null $string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Format Mata Uang Rupiah (RpXX.000) */
function format_rupiah(float|int|string $amount): string {
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

/** Token Proteksi CSRF */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validasi Token CSRF */
function verify_csrf_token(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Mengambil timestamp efektif saat ini (mendukung simulasi jam prototipe).
 * Format sim_time: "HH:MM" (misal "20:30" atau "01:40").
 */
function get_effective_now(): int {
    if (isset($_GET['sim_time'])) {
        $sim = trim((string)$_GET['sim_time']);
        if ($sim === 'real') {
            unset($_SESSION['sim_time']);
        } elseif (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $sim)) {
            $_SESSION['sim_time'] = $sim;
        }
    }

    $envTime = getenv('DJAMBU_SIM_TIME');
    $simTime = ($envTime !== false && $envTime !== '') ? $envTime : ($_SESSION['sim_time'] ?? null);

    if (is_string($simTime) && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $simTime, $m)) {
        return mktime((int)$m[1], (int)$m[2], 0);
    }

    return time();
}

/** Deteksi Status Jam Buka Kedai & Countdown Last Order (01.30 WIB) */
function get_store_status(?int $nowTs = null): array {
    date_default_timezone_set(APP_TIMEZONE);
    $now = $nowTs ?? get_effective_now();
    $hour = (int)date('G', $now);
    $min = (int)date('i', $now);
    $currentTime = date('H:i', $now);

    // Kedai buka 10.00 s/d 02.00 dini hari (last order 01.30)
    $isOpen = ($hour >= OPEN_HOUR || $hour < CLOSE_HOUR);
    $canOrder = $isOpen;
    if ($hour === LAST_ORDER_HOUR && $min > LAST_ORDER_MINUTE) {
        $canOrder = false;
    }

    // Hitung menit menuju last order 01:30 WIB
    $minutesToLastOrder = 0;
    if ($isOpen && $canOrder) {
        $lastOrderTs = ($hour >= OPEN_HOUR)
            ? strtotime(date('Y-m-d', $now) . ' +1 day 01:30:00')
            : strtotime(date('Y-m-d', $now) . ' 01:30:00');
        $minutesToLastOrder = max(0, (int)floor(($lastOrderTs - $now) / 60));
    }

    $hoursPart = intdiv($minutesToLastOrder, 60);
    $minsPart = $minutesToLastOrder % 60;
    if (!$isOpen) {
        $countdownText = 'Kedai tutup (Buka 10.00 - 02.00 WIB)';
    } elseif (!$canOrder) {
        $countdownText = 'Batas Last Order 01.30 WIB telah lewat';
    } elseif ($hoursPart > 0) {
        $countdownText = "{$hoursPart} Jam {$minsPart} Menit Menuju Last Order 01.30 WIB";
    } else {
        $countdownText = "{$minsPart} Menit Menuju Last Order 01.30 WIB";
    }

    // Sapaan dinamis (OQ-7): Pagi 06-11.59, Siang 12-15.29, Sore 15.30-18.29, Malam 18.30-05.59
    $timeDecimal = $hour + ($min / 60.0);
    if ($timeDecimal >= 6.0 && $timeDecimal < 12.0) {
        $greeting = 'Selamat Pagi';
    } elseif ($timeDecimal >= 12.0 && $timeDecimal < 15.5) {
        $greeting = 'Selamat Siang';
    } elseif ($timeDecimal >= 15.5 && $timeDecimal < 18.5) {
        $greeting = 'Selamat Sore';
    } else {
        $greeting = 'Selamat Malam';
    }

    return [
        'is_open' => $isOpen,
        'can_order' => $canOrder,
        'current_time' => $currentTime,
        'is_simulated' => !empty($_SESSION['sim_time']) || (getenv('DJAMBU_SIM_TIME') !== false && getenv('DJAMBU_SIM_TIME') !== ''),
        'minutes_to_last_order' => $minutesToLastOrder,
        'countdown_text' => $countdownText,
        'greeting' => $greeting,
    ];
}

/** Validasi dan Resolve Meja dari Query (?table= / ?qr=) atau Session */
function resolve_current_table(PDO $pdo): ?array {
    try {
        // 1. Dukungan parameter token QR unik (?qr=token_meja_07_djambu_garden)
        if (isset($_GET['qr']) && trim((string)$_GET['qr']) !== '') {
            $qrToken = trim((string)$_GET['qr']);
            $stmtQr = $pdo->prepare('SELECT * FROM tables WHERE qr_token = :tok AND is_active = 1 LIMIT 1');
            $stmtQr->execute([':tok' => $qrToken]);
            $qrTable = $stmtQr->fetch();
            if ($qrTable) {
                $_SESSION['table_number'] = $qrTable['table_number'];
                $_SESSION['table_id'] = (int)$qrTable['id'];
                return $qrTable;
            }
            return null;
        }

        $requested = $_GET['table'] ?? $_SESSION['table_number'] ?? '07';
        $requested = str_pad(preg_replace('/[^0-9A-Za-z]/', '', (string)$requested), 2, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare('SELECT * FROM tables WHERE table_number = :num AND is_active = 1 LIMIT 1');
        $stmt->execute([':num' => $requested]);
        $table = $stmt->fetch();

        if ($table) {
            $_SESSION['table_number'] = $table['table_number'];
            $_SESSION['table_id'] = (int)$table['id'];
            return $table;
        }

        // Invalid QR / Table number -> mark invalid in session if explicitly requested via GET
        if (isset($_GET['table'])) {
            return null;
        }

        // Default fallback ke meja aktif pertama
        $fallback = $pdo->query('SELECT * FROM tables WHERE is_active = 1 ORDER BY table_number ASC LIMIT 1')->fetch();
        if ($fallback) {
            $_SESSION['table_number'] = $fallback['table_number'];
            $_SESSION['table_id'] = (int)$fallback['id'];
        }
        return $fallback ?: null;
    } catch (Throwable $e) {
        error_log('[resolve_current_table] ' . $e->getMessage());
        return null;
    }
}

/** Hitung total item di keranjang */
function get_cart_count(): int {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $sum = 0;
    foreach ($_SESSION['cart'] as $item) {
        $sum += (int)($item['quantity'] ?? 0);
    }
    return $sum;
}

/**
 * Validasi ulang isi keranjang terhadap database (Single Source of Truth).
 * Mengembalikan detail item, subtotal, total, serta flag jika ada item habis atau berubah harga.
 */
function calculate_cart_summary(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    $items = [];
    $subtotal = 0.0;
    $hasUnavailable = false;
    $hasPriceChanged = false;

    if (empty($cart) || !is_array($cart)) {
        return [
            'items' => [],
            'item_count' => 0,
            'subtotal' => 0.0,
            'service_fee' => SERVICE_FEE_AMOUNT,
            'total' => 0.0,
            'has_unavailable' => false,
            'has_price_changed' => false,
        ];
    }

    $stmtItem = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
    $stmtVar = $pdo->prepare('SELECT * FROM menu_variants WHERE id = :vid AND menu_item_id = :mid LIMIT 1');

    foreach ($cart as $key => $entry) {
        $menuId = (int)($entry['menu_item_id'] ?? 0);
        $variantId = isset($entry['variant_id']) && $entry['variant_id'] ? (int)$entry['variant_id'] : null;
        $qty = max(1, (int)($entry['quantity'] ?? 1));
        $note = mb_substr(trim((string)($entry['note'] ?? '')), 0, 140);

        $stmtItem->execute([':id' => $menuId]);
        $menu = $stmtItem->fetch();
        if (!$menu) {
            continue;
        }

        $variantName = null;
        $addPrice = 0.0;
        if ($variantId !== null) {
            $stmtVar->execute([':vid' => $variantId, ':mid' => $menuId]);
            $variant = $stmtVar->fetch();
            if ($variant) {
                $variantName = $variant['variant_name'];
                $addPrice = (float)$variant['additional_price'];
            } else {
                $variantId = null;
            }
        }

        $unitPrice = (float)$menu['base_price'] + $addPrice;
        $cachedPrice = isset($entry['cached_unit_price']) ? (float)$entry['cached_unit_price'] : $unitPrice;
        if (abs($cachedPrice - $unitPrice) > 0.01) {
            $hasPriceChanged = true;
            $_SESSION['cart'][$key]['cached_unit_price'] = $unitPrice;
        }

        $isAvailable = ((int)$menu['is_available'] === 1);
        if (!$isAvailable) {
            $hasUnavailable = true;
        }

        $lineSubtotal = $unitPrice * $qty;
        if ($isAvailable) {
            $subtotal += $lineSubtotal;
        }

        $items[] = [
            'cart_key' => $key,
            'menu_item_id' => $menuId,
            'name' => $menu['name'],
            'image_url' => $menu['image_url'],
            'variant_id' => $variantId,
            'variant_name' => $variantName,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'line_subtotal' => $lineSubtotal,
            'note' => $note,
            'is_available' => $isAvailable,
        ];
    }

    $total = $subtotal + SERVICE_FEE_AMOUNT;

    return [
        'items' => $items,
        'item_count' => array_sum(array_column($items, 'quantity')),
        'subtotal' => $subtotal,
        'service_fee' => SERVICE_FEE_AMOUNT,
        'total' => $total,
        'has_unavailable' => $hasUnavailable,
        'has_price_changed' => $hasPriceChanged,
    ];
}

/** Hitung estimasi waktu tunggu dapur (OQ-13): Base 8 menit + 2 menit x antrean aktif */
function calculate_estimated_minutes(PDO $pdo, ?int $excludeOrderId = null): array {
    $sql = "SELECT COUNT(*) FROM orders WHERE order_status IN ('received', 'processing')";
    $params = [];
    if ($excludeOrderId !== null) {
        $sql .= " AND id != :eid";
        $params[':eid'] = $excludeOrderId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $activeQueue = (int)$stmt->fetchColumn();
    $estimated = ESTIMATE_BASE_MINUTES + (ESTIMATE_PER_QUEUE_MINUTES * $activeQueue);

    return [
        'active_queue' => $activeQueue,
        'estimated_minutes' => $estimated,
    ];
}

/** Helper lokasi meja ramah baca */
function format_table_location(string $loc): string {
    return match ($loc) {
        'indoor_ac' => 'Indoor AC',
        'rooftop_outdoor' => 'Rooftop Outdoor',
        'garden' => 'Garden Area',
        default => 'Area Utama',
    };
}

/** JSON response helper */
function json_response(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
