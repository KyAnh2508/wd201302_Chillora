<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class CouponModel extends BaseModel
{
    public function discount(string $code, int $total, bool $lock = false): array
    {
        if ($code === "") {
            return ["id" => null, "amount" => 0, "code" => ""];
        }
        $code = mb_strtoupper(trim($code));
        $coupon = $this->row(
            "SELECT * FROM ma_giam_gia WHERE ma_code=?" .
                ($lock ? " FOR UPDATE" : ""),
            [$code],
        );
        if (!$coupon) {
            \fail("Mã giảm giá không tồn tại.");
        }
        if ($coupon["trang_thai"] !== "bat") {
            \fail("Mã giảm giá đã tắt.");
        }
        $now = date("Y-m-d H:i:s");
        if ($now < $coupon["bat_dau"] || $now >= $coupon["ket_thuc"]) {
            \fail("Mã chưa đến thời gian sử dụng hoặc đã hết hạn.");
        }
        if ($total < (int) $coupon["don_toi_thieu"]) {
            \fail(
                "Đơn chưa đạt mức tối thiểu " .
                    number_format((int) $coupon["don_toi_thieu"], 0, ",", ".") .
                    "₫.",
            );
        }
        $used = (int) $this->run(
            "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=? AND trang_thai<>'da_huy'",
            [$coupon["id_ma_giam_gia"]],
        )->fetchColumn();
        if (
            $coupon["gioi_han_luot"] !== null &&
            $used >= (int) $coupon["gioi_han_luot"]
        ) {
            \fail("Mã giảm giá đã hết lượt.");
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

    public function list(): array
    {
        return array_map(
            static fn(array $coupon): array => [
                "id" => (int) $coupon["id_ma_giam_gia"],
                "code" => $coupon["ma_code"],
                "type" =>
                    $coupon["loai_giam"] === "phan_tram" ? "percent" : "fixed",
                "value" => (int) $coupon["gia_tri"],
                "min" => (int) $coupon["don_toi_thieu"],
                "max" =>
                    $coupon["giam_toi_da"] !== null
                        ? (int) $coupon["giam_toi_da"]
                        : 0,
                "limit" =>
                    $coupon["gioi_han_luot"] !== null
                        ? (int) $coupon["gioi_han_luot"]
                        : 0,
                "start" => str_replace(
                    " ",
                    "T",
                    substr($coupon["bat_dau"], 0, 16),
                ),
                "end" => str_replace(
                    " ",
                    "T",
                    substr($coupon["ket_thuc"], 0, 16),
                ),
                "active" => $coupon["trang_thai"] === "bat" ? 1 : 0,
                "used" => (int) $coupon["used"],
                "ever_used" => (int) $coupon["ever_used"],
            ],
            $this->rows(
                "SELECT m.*,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia AND d.trang_thai<>'da_huy') used,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia) ever_used FROM ma_giam_gia m ORDER BY m.id_ma_giam_gia DESC",
            ),
        );
    }

    public function save(?int $id, array $coupon): void
    {
        if ($id !== null) {
            $old = $this->row(
                "SELECT * FROM ma_giam_gia WHERE id_ma_giam_gia=? FOR UPDATE",
                [$id],
            );
            if (!$old) {
                \fail("Không tìm thấy mã.", 404);
            }
            $everUsed = (int) $this->run(
                "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=?",
                [$id],
            )->fetchColumn();
            if ($everUsed && $old["ma_code"] !== $coupon["code"]) {
                \fail("Mã đã dùng không được đổi tên.");
            }
            $used = (int) $this->run(
                "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=? AND trang_thai<>'da_huy'",
                [$id],
            )->fetchColumn();
            if ($coupon["limit"] && $coupon["limit"] < $used) {
                \fail("Giới hạn lượt nhỏ hơn số lượt đã dùng.");
            }
        }
        $values = [
            $coupon["code"],
            $coupon["type"] === "percent" ? "phan_tram" : "so_tien",
            $coupon["value"],
            $coupon["min"],
            $coupon["type"] === "percent" && $coupon["max"]
                ? $coupon["max"]
                : null,
            $coupon["start"],
            $coupon["end"],
            $coupon["limit"] ?: null,
            $coupon["active"] ? "bat" : "tat",
        ];
        if ($id !== null) {
            $this->run(
                "UPDATE ma_giam_gia SET ma_code=?,loai_giam=?,gia_tri=?,don_toi_thieu=?,giam_toi_da=?,bat_dau=?,ket_thuc=?,gioi_han_luot=?,trang_thai=? WHERE id_ma_giam_gia=?",
                [...$values, $id],
            );
            return;
        }
        $this->run(
            "INSERT INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,trang_thai) VALUES(?,?,?,?,?,?,?,?,?)",
            $values,
        );
    }

    public function delete(int $id): void
    {
        $this->run(
            "DELETE FROM ma_giam_gia WHERE id_ma_giam_gia=?",
            [$id],
        );
    }
}
