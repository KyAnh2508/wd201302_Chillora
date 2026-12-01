<?php
declare(strict_types=1);
namespace App\Core;
// [GD1-DB] Phụ trách: Kỳ Anh | Tạo một kết nối PDO/request; BaseModel và API dùng cùng kết nối để giữ transaction.
final class Database
{
    private static ?\PDO $connection = null;
    public static function configuration(): array
    {
        $file = __DIR__ . "/../config.php";
        return require is_file($file)
            ? $file
            : __DIR__ . "/../config.example.php";
    }
    public static function connection(): \PDO
    {
        if (self::$connection) {
            return self::$connection;
        }
        $c = self::configuration();
        $pdo = new \PDO($c["dsn"], $c["user"], $c["password"], [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone='+07:00'");
        $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
        return self::$connection = $pdo;
    }
}
