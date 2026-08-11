<?php
/**
 * Database Connection Manager
 * Provides PDO-based reusable database connections.
 */
require_once __DIR__ . '/../config/config.php';

class DatabaseConnection {
    private static $instances = [];

    public static function getInstance(string $name = 'default'): PDO {
        if (!isset(self::$instances[$name])) {
            $cfg = Config::getDbConfig();
            $dsn = "mysql:host={$cfg['host']};dbname={$cfg['database']};charset=utf8mb4";
            self::$instances[$name] = new PDO(
                $dsn,
                $cfg['username'],
                $cfg['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        return self::$instances[$name];
    }

    public static function disconnect(string $name = 'default'): void {
        self::$instances[$name] = null;
    }
}
