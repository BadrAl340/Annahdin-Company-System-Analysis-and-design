<?php
// config/database.php - اتصال PDO موحد بقاعدة بيانات MySQL

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    /** @var PDO|null */
    private static $instance = null;

    /** @var array */
    private static $config = [];

    public static function configure(array $dbConfig): void
    {
        self::$config = $dbConfig;
    }

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                $cfg = require __DIR__ . '/config.php';
                self::$config = $cfg['db'];
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                self::$config['host'],
                self::$config['port'],
                self::$config['database'],
                self::$config['charset'] ?? 'utf8mb4'
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    self::$config['username'],
                    self::$config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                throw new RuntimeException('تعذر الاتصال بقاعدة البيانات MySQL: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    public static function beginTransaction(): void
    {
        if (!self::connection()->inTransaction()) {
            self::connection()->beginTransaction();
        }
    }

    public static function commit(): void
    {
        if (self::connection()->inTransaction()) {
            self::connection()->commit();
        }
    }

    public static function rollBack(): void
    {
        if (self::connection()->inTransaction()) {
            self::connection()->rollBack();
        }
    }
}
