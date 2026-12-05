<?php
declare(strict_types=1);
namespace App\Support;

use PDO;

// [CHON-MA] Kỳ Anh | Danh sách mã công khai theo giỏ; dùng chung discount() với bước áp mã/chốt đơn.
final class AvailableCoupons
{
    public static function forCart(PDO $db, int $subtotal, ?int $userId = null): array
    {
        $statement = $db->prepare("SELECT m.* FROM ma_giam_gia m WHERE m.trang_thai='bat' AND m.ket_thuc>? ORDER BY m.id_ma_giam_gia DESC");
        $statement->execute([date('Y-m-d H:i:s')]);
        $coupons = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $balance = $userId === null ? null : VoucherWallet::balance($db, $userId, $row);
            $reason = '';
            $amount = 0;
            try {
                $amount = (new \App\Controllers\CouponController($db))->discount($row['ma_code'], $subtotal, false, $userId)['amount'];
            } catch (\ApiError $error) {
                $reason = $error->getMessage();
            }
            if ($userId === null && (int) $row['luot_ban_dau'] === 0) {
                $reason = 'Đăng nhập và mua đủ điều kiện để nhận mã này vào ví.';
                $amount = 0;
            }
            $coupons[] = [
                'code' => $row['ma_code'],
                'type' => $row['loai_giam'] === 'phan_tram' ? 'percent' : 'fixed',
                'value' => (float) $row['gia_tri'],
                'min' => (int) $row['don_toi_thieu'],
                'max' => $row['giam_toi_da'] === null ? null : (int) $row['giam_toi_da'],
                'start' => (new \DateTimeImmutable($row['bat_dau']))->format('c'),
                'end' => (new \DateTimeImmutable($row['ket_thuc']))->format('c'),
                'remaining' => $balance,
                'initial' => (int) $row['luot_ban_dau'],
                'earn_min' => $row['nguong_nhan'] === null ? null : (int) $row['nguong_nhan'],
                'earn_qty' => (int) $row['luot_thuong'],
                'eligible' => $reason === '',
                'reason' => $reason,
                'discount' => $amount,
            ];
        }
        usort($coupons, fn($a, $b) => ($b['eligible'] <=> $a['eligible']) ?: ($b['discount'] <=> $a['discount']));
        return ['coupons' => $coupons, 'subtotal' => $subtotal, 'personalized' => $userId !== null];
    }
}
