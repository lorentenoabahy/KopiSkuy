<?php
// api/health.php - Endpoint Diagnostik Integrasi Domain, DB, Gemini AI & GitHub
declare(strict_types=1);

require_once __DIR__ . '/../includes/helper.php';

$dbOk = false;
$dbDriver = 'unknown';
$menuCount = 0;

try {
    $pdo = Database::getConnection();
    $dbDriver = Database::getActiveDriver();
    $menuCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    $dbOk = true;
} catch (Throwable $e) {
    $dbOk = false;
}

json_response([
    'ok' => $dbOk,
    'app' => APP_NAME,
    'production_domain' => APP_PRODUCTION_DOMAIN,
    'current_host' => $_SERVER['HTTP_HOST'] ?? 'cli',
    'github_repo' => GITHUB_REPO_URL,
    'database' => [
        'connected' => $dbOk,
        'driver' => $dbDriver,
        'menu_items_count' => $menuCount,
    ],
    'gemini_ai' => [
        'configured' => (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== ''),
        'model' => GEMINI_MODEL,
    ],
    'timestamp_wib' => date('Y-m-d H:i:s'),
], $dbOk ? 200 : 500);
