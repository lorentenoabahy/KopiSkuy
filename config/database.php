<?php
// config/database.php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

define('DB_HOST', djambu_secret('DJAMBU_DB_HOST', djambu_secret('DB_HOST', 'localhost')));
define('DB_PORT', djambu_secret('DJAMBU_DB_PORT', djambu_secret('DB_PORT', '3306')));
define('DB_NAME', djambu_secret('DJAMBU_DB_NAME', djambu_secret('DB_NAME', 'kedaikopidjambu')));
define('DB_USER', djambu_secret('DJAMBU_DB_USER', djambu_secret('DB_USER', 'root')));
define('DB_PASS', djambu_secret('DJAMBU_DB_PASS', djambu_secret('DB_PASS', '')));
define('DB_CHARSET', 'utf8mb4');
define('DB_DRIVER', djambu_secret('DJAMBU_DB_DRIVER', djambu_secret('DB_DRIVER', 'auto'))); // 'mysql', 'sqlite', atau 'auto'
define('SQLITE_PATH', djambu_secret('DJAMBU_SQLITE_PATH', __DIR__ . '/../database/kedaikopidjambu.sqlite'));

class Database {
    private static ?PDO $instance = null;
    private static string $activeDriver = 'mysql';

    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $driver = DB_DRIVER;

        if ($driver === 'mysql' || $driver === 'auto') {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::$activeDriver = 'mysql';
                return self::$instance;
            } catch (PDOException $e) {
                if ($driver === 'mysql') {
                    throw new RuntimeException('Koneksi Database MySQL Gagal: ' . $e->getMessage(), 0, $e);
                }
                // Fall back to SQLite in 'auto' mode for local self-contained execution
            }
        }

        self::$instance = self::initSqliteConnection($options);
        self::$activeDriver = 'sqlite';
        return self::$instance;
    }

    public static function getActiveDriver(): string {
        if (self::$instance === null) {
            self::getConnection();
        }
        return self::$activeDriver;
    }

    public static function resetConnection(): void {
        self::$instance = null;
    }

    private static function initSqliteConnection(array $options): PDO {
        $dbPath = SQLITE_PATH;
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $needsSeed = !file_exists($dbPath) || filesize($dbPath) === 0;
        $pdo = new PDO('sqlite:' . $dbPath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');

        if ($needsSeed) {
            $schemaFile = __DIR__ . '/../database/schema_sqlite.sql';
            $seedFile = __DIR__ . '/../database/seed_sqlite.sql';
            if (file_exists($schemaFile)) {
                $pdo->exec((string)file_get_contents($schemaFile));
            }
            if (file_exists($seedFile)) {
                $pdo->exec((string)file_get_contents($seedFile));
            }
        }
        return $pdo;
    }
}
