<?php
declare(strict_types=1);
namespace App\Support;
use PDO;
use RuntimeException;

// [VI-MA] Kỳ Anh | Ví = lượt ban đầu + thưởng + hoàn - đã dùng; sự kiện theo đơn không ghi lặp.
final class VoucherWallet
{
    public static function balance(PDO $db, int $userId, array $coupon): int
    {
        $id = (int) $coupon['id_ma_giam_gia'];
        $initial = "initial:$userId:$id";
        $exists = $db->prepare('SELECT 1 FROM bien_dong_ma WHERE nguon=?');
        $exists->execute([$initial]);
        if (!$exists->fetchColumn()) self::record($db, $initial, $userId, $id, null, 'ban_dau', (int) $coupon['luot_ban_dau']);
        $statement = $db->prepare('SELECT COALESCE(SUM(so_luot),0) FROM bien_dong_ma WHERE id_nguoi_dung=? AND id_ma_giam_gia=?');
        $statement->execute([$userId, $id]);
        return max(0, (int) $statement->fetchColumn());
    }
    public static function spend(PDO $db, int $userId, int $couponId, int $orderId): void
    {
        self::transaction($db);
        self::record($db, "spend:$orderId", $userId, $couponId, $orderId, 'su_dung', -1);
    }
    public static function onStatus(PDO $db, array $order, string $status): void
    {
        self::transaction($db);
        $orderId = (int) $order['id_don_hang'];$userId = (int) $order['id_nguoi_dung'];
        if ($status === $order['trang_thai']) return;
        if ($status === 'da_huy') {
            $statement = $db->prepare("SELECT * FROM bien_dong_ma WHERE nguon=? AND loai='su_dung'");
            $statement->execute(["spend:$orderId"]);
            if ($spent = $statement->fetch(PDO::FETCH_ASSOC)) {
                self::record($db, "refund:$orderId", $userId, (int) $spent['id_ma_giam_gia'], $orderId, 'hoan_luot', 1);
            }
        }
        if ($status === 'hoan_tat') {
            $now = date('Y-m-d H:i:s');
            $statement = $db->prepare("SELECT * FROM ma_giam_gia WHERE trang_thai='bat' AND nguong_nhan IS NOT NULL AND nguong_nhan>0 AND nguong_nhan<=? AND bat_dau<=? AND ket_thuc>? ORDER BY id_ma_giam_gia");
            $statement->execute([(int) $order['tong_tien'], $now, $now]);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $coupon) {
                self::balance($db, $userId, $coupon);
                $couponId = (int) $coupon['id_ma_giam_gia'];
                self::record($db, "reward:$orderId:$couponId", $userId, $couponId, $orderId, 'thuong_don', (int) $coupon['luot_thuong']);
            }
        }
    }
    private static function record(PDO $db, string $source, int $userId, int $couponId, ?int $orderId, string $type, int $quantity): void
    {
        $statement = $db->prepare('INSERT INTO bien_dong_ma(nguon,id_nguoi_dung,id_ma_giam_gia,id_don_hang,loai,so_luot) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nguon=VALUES(nguon)');
        $statement->execute([$source, $userId, $couponId, $orderId, $type, $quantity]);
    }
    private static function transaction(PDO $db): void
    {
        if (!$db->inTransaction()) throw new RuntimeException('Cộng/trừ mã phải cùng transaction với đơn hàng.');
    }
}
