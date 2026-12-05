<?php
declare(strict_types=1);
namespace App\Support;
use PDO;
use RuntimeException;

// [VI-MA] Kỳ Anh | Migration lặp an toàn, chỉ bổ sung cấu trúc, không reset đơn/tài khoản.
final class VoucherSchema
{
    public static function migrate(PDO $db): void
    {
        if ($db->inTransaction()) throw new RuntimeException('Migration phải chạy ngoài transaction nghiệp vụ.');
        $lock = 'chillora_wallet_' . sha1((string) $db->query('SELECT DATABASE()')->fetchColumn());
        $statement = $db->prepare('SELECT GET_LOCK(?, 5)');$statement->execute([$lock]);
        if ((int) $statement->fetchColumn() !== 1) throw new RuntimeException('Migration ví mã đang chạy.');
        try {
            $columns = $db->query('SHOW COLUMNS FROM ma_giam_gia')->fetchAll(PDO::FETCH_COLUMN);
            foreach (['luot_ban_dau'=>'INT UNSIGNED NOT NULL DEFAULT 1','nguong_nhan'=>'DECIMAL(12,2) NULL','luot_thuong'=>'INT UNSIGNED NOT NULL DEFAULT 1'] as $column=>$definition) {
                if (!in_array($column, $columns, true)) $db->exec("ALTER TABLE ma_giam_gia ADD COLUMN $column $definition");
            }
            $db->exec(file_get_contents(__DIR__ . '/../../database/wallet-schema.sql'));
        } finally {$db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);}
    }
}
