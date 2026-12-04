<?php
declare(strict_types=1);
namespace App\Support;

use PDO;

// [CHON-MA] Kỳ Anh | Danh sách mã công khai theo giỏ; dùng chung discount() với bước áp mã/chốt đơn.
final class AvailableCoupons
{
    public static function forCart(PDO $db, int $subtotal, ?int $userId = null): array
    {
        $statement = $db->prepare("SELECT m.*,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia AND d.id_nguoi_dung=? AND d.trang_thai<>'da_huy') AS used FROM ma_giam_gia m WHERE m.trang_thai='bat' AND m.ket_thuc>? ORDER BY m.id_ma_giam_gia DESC");
        $statement->execute([$userId, date('Y-m-d H:i:s')]);
        $coupons = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $reason = '';
            $amount = 0;
            try {
                $amount = \discount($db, $row['ma_code'], $subtotal, false, $userId)['amount'];
            } catch (\ApiError $error) {
                $reason = $error->getMessage();
            }
            $coupons[] = [
                'code' => $row['ma_code'],
                'type' => $row['loai_giam'] === 'phan_tram' ? 'percent' : 'fixed',
                'value' => (float) $row['gia_tri'],
                'min' => (int) $row['don_toi_thieu'],
                'max' => $row['giam_toi_da'] === null ? null : (int) $row['giam_toi_da'],
                'start' => (new \DateTimeImmutable($row['bat_dau']))->format('c'),
                'end' => (new \DateTimeImmutable($row['ket_thuc']))->format('c'),
                'used' => (int) $row['used'],
                'limit' => $row['gioi_han_luot'] === null ? null : (int) $row['gioi_han_luot'],
                'remaining' => $row['gioi_han_luot'] === null ? null : max(0, (int) $row['gioi_han_luot'] - (int) $row['used']),
                'eligible' => $reason === '',
                'reason' => $reason,
                'discount' => $amount,
            ];
        }
        usort($coupons, fn($a, $b) => ($b['eligible'] <=> $a['eligible']) ?: ($b['discount'] <=> $a['discount']));
        return ['coupons' => $coupons, 'subtotal' => $subtotal, 'personalized' => $userId !== null];
    }
}
