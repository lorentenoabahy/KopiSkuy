<?php
// config/config.php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Kedai Kopi Djambu');
define('APP_SUBTITLE', 'AI E-Service & Self-Order');
define('APP_TIMEZONE', 'Asia/Jakarta');

// Operasional kedai (10.00 - 02.00 WIB, last order 01.30 WIB)
define('OPEN_HOUR', 10);
define('CLOSE_HOUR', 2);
define('LAST_ORDER_HOUR', 1);
define('LAST_ORDER_MINUTE', 30);

// Kontak & info kedai terkurasi
define('CAFE_ADDRESS', 'Jl. Kaliurang KM 6.5, Sleman, Yogyakarta');
define('CAFE_WHATSAPP', '6281234567890');
define('CAFE_INSTAGRAM', '@kedaikopidjambu');
define('CAFE_WIFI_SSID', 'Djambu_Nugas');
define('CAFE_WIFI_PASS', 'kopidjambu123');
define('QRIS_NMID', 'ID1020039281928');

// Konstanta estimasi & reservasi
define('ESTIMATE_BASE_MINUTES', 8);
define('ESTIMATE_PER_QUEUE_MINUTES', 2);
define('PAYMENT_TIMEOUT_MINUTES', 10);
define('MIN_RESERVATION_PAX', 4);
define('SERVICE_FEE_AMOUNT', 0.0);

// Integrasi Google Gemini AI (Fallback-First)
$secretsFile = __DIR__ . '/secrets.php';
$secrets = file_exists($secretsFile) ? (array)(require $secretsFile) : [];
$envGeminiKey = getenv('GEMINI_API_KEY');
define('GEMINI_API_KEY', ($envGeminiKey !== false && $envGeminiKey !== '') ? $envGeminiKey : (string)($secrets['GEMINI_API_KEY'] ?? ''));
define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-flash-lite-latest');
define('GEMINI_TIMEOUT_SEC', 12);

// URL base resolver
function app_base_url(): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // Normalize if called inside /api/ or /modules/*/
    $scriptDir = preg_replace('#/(api|modules/(customer|kitchen|admin))$#', '', $scriptDir);
    return rtrim($scriptDir, '/');
}
