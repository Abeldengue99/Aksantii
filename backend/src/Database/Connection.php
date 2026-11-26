<?php
declare(strict_types=1);

namespace Aksanti\Database;

use PDO;
use PDOException;
use RuntimeException;

final class Connection
{
    public static function make(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/config.php';
        $database = $config['database'];
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $database['host'],
            $database['port'],
            $database['name'],
            $database['sslmode'] ?? 'prefer'
        );

        try {
            $pdo = new PDO($dsn, $database['user'], $database['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET TIME ZONE 'UTC'");
            return $pdo;
        } catch (PDOException $exception) {
            throw new RuntimeException('Não foi possível ligar à base de dados.', 0, $exception);
        }
    }
}
