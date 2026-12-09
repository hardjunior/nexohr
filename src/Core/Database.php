<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $instance = null;

    /** @param array<string, mixed> $config */
    public static function connect(array $config): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $driver = strtolower((string) ($config['driver'] ?? 'pgsql'));
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? ($driver === 'mysql' ? 3306 : 5432));
        $database = (string) ($config['database'] ?? 'postgres');
        $username = (string) ($config['username'] ?? 'postgres');
        $password = (string) ($config['password'] ?? '');
        $emulatePrepares = (bool) ($config['emulate_prepares'] ?? false);

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $host,
                $port,
                $database,
                (string) ($config['charset'] ?? 'utf8mb4')
            );
        } else {
            $sslmode = (string) ($config['sslmode'] ?? 'require');
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s;connect_timeout=5',
                $host,
                $port,
                $database,
                $sslmode
            );
        }

        self::$instance = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => $emulatePrepares,
        ]);

        if ($driver === 'pgsql') {
            self::$instance->exec("SET TIME ZONE 'Europe/Lisbon'");
        }

        return self::$instance;
    }

    public static function pdo(): PDO
    {
        if (!self::$instance instanceof PDO) {
            throw new \RuntimeException('Database connection not initialized.');
        }
        return self::$instance;
    }
}
