<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $settings = require dirname(__DIR__, 2) . '/config/database.php';
        self::$connection = new PDO(
            "mysql:host={$settings['host']};port={$settings['port']};dbname={$settings['name']};charset=utf8mb4",
            $settings['user'],
            $settings['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return self::$connection;
    }

    public static function uploadDirectory(): string
    {
        $settings = require dirname(__DIR__, 2) . '/config/database.php';
        $directory = $settings['upload_directory']
            ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nemsu-manuscript-review';

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('The private upload directory could not be created.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('The private upload directory is not writable.');
        }

        return $directory;
    }
}
