<?php

namespace App\Core;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;

// Centralizes MySQL connection setup so the application uses consistent
// connection options and fails clearly when required settings are missing.
final class Database
{
    // Build a connection from config/database.php, hiding driver details from callers.
    public static function fromConfigFile(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        try {
            return self::connect($config);
        } catch (PDOException $exception) {
            error_log('Database connection failed: ' . $exception->getMessage());
            throw new RuntimeException('Database connection failed. Check the server configuration and application logs.');
        }
    }

    public static function connect(array $config): PDO
    {
        // Refuse incomplete settings before constructing a connection string.
        foreach (['host', 'port', 'name', 'username'] as $key) {
            if (!isset($config[$key]) || !is_string($config[$key]) || $config[$key] === '') {
                throw new InvalidArgumentException('Missing database configuration: ' . $key);
            }
        }
        if (!isset($config['password']) || !is_string($config['password'])) {
            throw new InvalidArgumentException('Missing database configuration: password');
        }

        // Use UTF-8 and disable emulated prepares for native parameter binding.
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['name']
        );

        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}