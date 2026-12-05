<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            $db = $config['database'];

            $host = $db['host'];
            $port = $db['port'] ?: '5432';
            $database = $db['database'];
            $username = $db['username'];
            $password = $db['password'];
            $sslmode = $db['sslmode'] ?: 'require';

            // DATABASE_URL tiene prioridad: postgres://user:pass@host:port/db?sslmode=require
            if ($db['url'] !== '') {
                $parsed = parse_url($db['url']);
                if ($parsed === false || empty($parsed['host'])) {
                    throw new PDOException('DATABASE_URL no es una URL válida.');
                }
                $host = $parsed['host'];
                $port = isset($parsed['port']) ? (string) $parsed['port'] : '5432';
                $database = ltrim($parsed['path'] ?? '', '/');
                $username = isset($parsed['user']) ? urldecode($parsed['user']) : '';
                $password = isset($parsed['pass']) ? urldecode($parsed['pass']) : '';

                parse_str($parsed['query'] ?? '', $query);
                if (!empty($query['sslmode'])) {
                    $sslmode = (string) $query['sslmode'];
                }
            }

            if ($host === '' || $database === '' || $username === '') {
                throw new PDOException('Configuración de base de datos incompleta (defina DATABASE_URL).');
            }

            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s;connect_timeout=5',
                $host,
                $port,
                $database,
                $sslmode
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            self::$instance = new PDO($dsn, $username, $password, $options);
        }

        return self::$instance;
    }

    public static function disconnect(): void
    {
        self::$instance = null;
    }

    private function __construct() {}
    private function __clone() {}

    public function __wakeup()
    {
        throw new \RuntimeException('No se puede deserializar Database.');
    }
}
