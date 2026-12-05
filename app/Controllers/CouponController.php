<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Database;
use App\Models\CouponModel;
use DateTimeImmutable;

// [COUPON-TICH-HOP] Tuấn Kiệt: Controller mã; Kỳ Anh: nối ví và điều kiện nhận mã cho lần mua sau.
final class CouponController
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function coupons(): array
    {
        return (new CouponModel($this->db))->list();
    }

    public function discount(
        string $code,
        int $total,
        bool $lock = false,
        ?int $userId = null,
    ): array {
        if ($code === "") {
            return ["id" => null, "amount" => 0, "code" => ""];
        }
        $code = mb_strtoupper(trim($code));
        $model = new CouponModel($this->db);
        $coupon = $model->findByCode($code, $lock);
        if (!$coupon) {
            fail("Mã giảm giá không tồn tại.");
        }
        if ($coupon["trang_thai"] !== "bat") {
            fail("Mã giảm giá đã tắt.");
        }
        $now = date("Y-m-d H:i:s");
        if ($now < $coupon["bat_dau"] || $now >= $coupon["ket_thuc"]) {
            fail("Mã chưa đến thời gian sử dụng hoặc đã hết hạn.");
        }
        if ($total < (int) $coupon["don_toi_thieu"]) {
            fail(
                "Đơn chưa đạt mức tối thiểu " .
                    number_format(
                        (int) $coupon["don_toi_thieu"],
                        0,
                        ",",
                        ".",
                    ) .
                    "₫.",
            );
        }
        $userId ??= isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        if ($userId !== null && \App\Support\VoucherWallet::balance($this->db, $userId, $coupon) < 1) {
            fail("Ví của bạn chưa có lượt mã này. Mua đủ điều kiện để nhận thêm mã cho lần sau.");
        }
        $amount =
            $coupon["loai_giam"] === "phan_tram"
                ? (int) round(
                    ($total * (float) $coupon["gia_tri"]) / 100,
                    0,
                    PHP_ROUND_HALF_UP,
                )
                : (int) $coupon["gia_tri"];
        if (
            $coupon["loai_giam"] === "phan_tram" &&
            $coupon["giam_toi_da"] !== null
        ) {
            $amount = min($amount, (int) $coupon["giam_toi_da"]);
        }
        return [
            "id" => (int) $coupon["id_ma_giam_gia"],
            "amount" => min($amount, $total),
            "code" => $coupon["ma_code"],
        ];
    }

    public function quote(array $body, ?array $user = null): array
    {
        $priced = pricedItems($this->db, $body);
        $off = $this->discount(text($body, "code", 50), $priced['total'], false, $user ? (int) $user['id_nguoi_dung'] : null);
        return ['code'=>$off['code'], 'discount'=>$off['amount'], 'subtotal'=>$priced['total'], 'total'=>$priced['total']-$off['amount']];
    }

    public function save(array $body, bool $update): array
    {
        $id = $update ? num($body, "id", 1) : null;
        $code = mb_strtoupper(text($body, "code", 50));
        if (!preg_match('/^[A-Z0-9_-]+$/', $code)) {
            fail("Mã chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.");
        }
        $type = text($body, "type", 20);
        if (!in_array($type, ["percent", "fixed"], true)) {
            fail("Loại mã không hợp lệ.");
        }
        $value = num($body, "value", 1, 9999999999);
        if ($type === "percent" && $value > 100) {
            fail("Phần trăm không vượt quá 100.");
        }
        $min = num($body, "min", 0, 9999999999);
        $max = num($body, "max", 0, 9999999999);
        $initial = num(['initial'=>$body['initial'] ?? $body['limit'] ?? 1], 'initial', 0, 10000);
        $earnMin = num(['earn_min'=>$body['earn_min'] ?? 0], 'earn_min', 0, 9999999999);
        $earnQty = num(['earn_qty'=>$body['earn_qty'] ?? 1], 'earn_qty', 1, 1000);
        $active = num($body, "active", 0, 1);
        $start = str_replace("T", " ", text($body, "start", 19));
        $end = str_replace("T", " ", text($body, "end", 19));
        if (strlen($start) === 16) {
            $start .= ":00";
        }
        if (strlen($end) === 16) {
            $end .= ":00";
        }
        foreach ([$start, $end] as $date) {
            $dt = DateTimeImmutable::createFromFormat(
                "!Y-m-d H:i:s",
                $date,
            );
            if (!$dt || $dt->format("Y-m-d H:i:s") !== $date) {
                fail("Ngày giờ của mã không hợp lệ.");
            }
        }
        if ($start >= $end) {
            fail("Thời điểm kết thúc phải sau bắt đầu.");
        }

        $model = new CouponModel($this->db);
        $this->db->beginTransaction();
        try {
            if ($id !== null) {
                $old = $model->findById($id, true);
                if (!$old) {
                    fail("Không tìm thấy mã.", 404);
                }
                $everUsed = $model->usageCount($id, true) + $model->issuanceCount($id);
                if ($everUsed && $old["ma_code"] !== $code) {
                    fail("Mã đã phát vào ví không được đổi tên.");
                }
            }

            $values = [
                $code,
                $type === "percent" ? "phan_tram" : "so_tien",
                $value,
                $min,
                $type === "percent" && $max ? $max : null,
                $start,
                $end,
                null,
                $active ? "bat" : "tat",
                $initial, $earnMin ?: null, $earnQty,
            ];
            if ($id !== null) {
                $model->update($id, $values);
            } else {
                $model->create($values);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return ["ok" => true];
    }

    public function delete(int $id): array
    {
        $model = new CouponModel($this->db);
        $this->db->beginTransaction();
        try {
            if (!$model->findById($id, true)) {
                fail("Không tìm thấy mã.", 404);
            }
            if ($model->usageCount($id, true) + $model->issuanceCount($id) > 0) {
                fail("Mã đã phát vào ví hoặc gắn với đơn, không thể xóa. Hãy tắt mã.", 409);
            }
            $model->delete($id);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return ["ok" => true];
    }
}
