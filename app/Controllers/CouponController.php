<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Database;
use App\Models\CouponModel;
use DateTimeImmutable;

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
        $used = $model->usageCount((int) $coupon["id_ma_giam_gia"]);
        if (
            $coupon["gioi_han_luot"] !== null &&
            $used >= (int) $coupon["gioi_han_luot"]
        ) {
            fail("Mã giảm giá đã hết lượt.");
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
        $limit = num($body, "limit", 0, 100000000);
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
                $everUsed = $model->usageCount($id, true);
                if ($everUsed && $old["ma_code"] !== $code) {
                    fail("Mã đã dùng không được đổi tên.");
                }
                $used = $model->usageCount($id);
                if ($limit && $limit < $used) {
                    fail("Giới hạn lượt nhỏ hơn số lượt đã dùng.");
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
                $limit ?: null,
                $active ? "bat" : "tat",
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
            if ($model->usageCount($id, true) > 0) {
                fail("Mã đã được gắn với đơn hàng, không thể xóa.", 409);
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
