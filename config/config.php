<?php
// config/config.php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Kedai Kopi Djambu');
define('APP_SUBTITLE', 'AI E-Service & Self-Order');
define('APP_TIMEZONE', 'Asia/Jakarta');
define('APP_PRODUCTION_DOMAIN', 'kedaikopidjambu.free.je');
define('GITHUB_REPO_URL', 'https://github.com/lorentenoabahy/KopiSkuy.git');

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

// Muat konfigurasi rahasia lokal / produksi (tidak di-commit ke Git)
$secretsFile = __DIR__ . '/secrets.php';
$djambuSecrets = file_exists($secretsFile) ? (array)(require $secretsFile) : [];

function djambu_secret(string $key, string $default = ''): string {
    global $djambuSecrets;
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return (string)$envVal;
    }
    return isset($djambuSecrets[$key]) ? (string)$djambuSecrets[$key] : $default;
}

// Integrasi Google Gemini AI (Fallback-First)
define('GEMINI_API_KEY', djambu_secret('GEMINI_API_KEY', ''));
define('GEMINI_MODEL', djambu_secret('GEMINI_MODEL', 'gemini-flash-lite-latest'));
define('GEMINI_TIMEOUT_SEC', 12);

// URL base resolver (kompatibel dengan XAMPP subfolder maupun root domain InfinityFree)
function app_base_url(): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = preg_replace('#/(api|modules/(customer|kitchen|admin))$#', '', $scriptDir);
    return rtrim((string)$scriptDir, '/');
}

function app_origin_url(): string {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? APP_PRODUCTION_DOMAIN;
    return $scheme . '://' . $host . app_base_url();
}
