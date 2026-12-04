<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\CouponModel;
use DateTimeImmutable;

final class CouponController
{
    public function __construct(private ?\PDO $db = null) {}

    public function check(string $code, int $subtotal): array
    {
        $discount = (new CouponModel($this->db))->discount($code, $subtotal);
        return [
            "code" => $discount["code"],
            "discount" => $discount["amount"],
            "subtotal" => $subtotal,
            "total" => $subtotal - $discount["amount"],
        ];
    }

    public function list(): array
    {
        return (new CouponModel($this->db))->list();
    }

    public function save(array $body, string $method): array
    {
        $id = $method === "PUT" ? \num($body, "id", 1) : null;
        $coupon = $this->validatedCoupon($body);
        $db = $this->db ?? \App\Core\Database::connection();
        $db->beginTransaction();
        try {
            (new CouponModel($db))->save($id, $coupon);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        return ["ok" => true];
    }

    public function delete(int $id): array
    {
        (new CouponModel($this->db))->delete($id);
        return ["ok" => true];
    }

    private function validatedCoupon(array $body): array
    {
        $code = mb_strtoupper(\text($body, "code", 50));
        if (!preg_match('/^[A-Z0-9_-]+$/', $code)) {
            \fail("Mã chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.");
        }
        $type = \text($body, "type", 20);
        if (!in_array($type, ["percent", "fixed"], true)) {
            \fail("Loại mã không hợp lệ.");
        }
        $value = \num($body, "value", 1, 9999999999);
        if ($type === "percent" && $value > 100) {
            \fail("Phần trăm không vượt quá 100.");
        }
        $start = $this->dateTime(\text($body, "start", 19));
        $end = $this->dateTime(\text($body, "end", 19));
        if ($start >= $end) {
            \fail("Thời điểm kết thúc phải sau bắt đầu.");
        }
        return [
            "code" => $code,
            "type" => $type,
            "value" => $value,
            "min" => \num($body, "min", 0, 9999999999),
            "max" => \num($body, "max", 0, 9999999999),
            "limit" => \num($body, "limit", 0, 100000000),
            "active" => \num($body, "active", 0, 1),
            "start" => $start,
            "end" => $end,
        ];
    }

    private function dateTime(string $value): string
    {
        $value = str_replace("T", " ", $value);
        if (strlen($value) === 16) {
            $value .= ":00";
        }
        $date = DateTimeImmutable::createFromFormat("!Y-m-d H:i:s", $value);
        if (!$date || $date->format("Y-m-d H:i:s") !== $value) {
            \fail("Ngày giờ của mã không hợp lệ.");
        }
        return $value;
    }
}
