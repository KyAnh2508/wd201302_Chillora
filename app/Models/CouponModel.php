<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

// [COUPON-TICH-HOP] Tuấn Kiệt: Model CRUD; Kỳ Anh: chính sách ví, thưởng và bảo vệ mã đã phát.
final class CouponModel extends BaseModel
{
    public function list(): array
    {
        return array_map(
            [$this, "present"],
            $this->rows(
                "SELECT m.*,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia AND d.trang_thai<>'da_huy') used,((SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia)+(SELECT COUNT(*) FROM bien_dong_ma v WHERE v.id_ma_giam_gia=m.id_ma_giam_gia)) ever_used FROM ma_giam_gia m ORDER BY m.id_ma_giam_gia DESC",
            ),
        );
    }

    public function findById(int $id, bool $lock = false): ?array
    {
        return $this->row(
            "SELECT * FROM ma_giam_gia WHERE id_ma_giam_gia=?" .
                $this->lockClause($lock),
            [$id],
        );
    }

    public function findByCode(string $code, bool $lock = false): ?array
    {
        return $this->row(
            "SELECT * FROM ma_giam_gia WHERE ma_code=?" .
                $this->lockClause($lock),
            [$code],
        );
    }

    public function usageCount(int $id, bool $includeCancelled = false): int
    {
        return (int) $this->run(
            "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=?" .
                ($includeCancelled ? "" : " AND trang_thai<>'da_huy'"),
            [$id],
        )->fetchColumn();
    }

    public function issuanceCount(int $id): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM bien_dong_ma WHERE id_ma_giam_gia=?', [$id])->fetchColumn();
    }

    public function create(array $values): void
    {
        $this->run(
            "INSERT INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,trang_thai,luot_ban_dau,nguong_nhan,luot_thuong) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)",
            $values,
        );
    }

    public function update(int $id, array $values): void
    {
        $this->run(
            "UPDATE ma_giam_gia SET ma_code=?,loai_giam=?,gia_tri=?,don_toi_thieu=?,giam_toi_da=?,bat_dau=?,ket_thuc=?,gioi_han_luot=?,trang_thai=?,luot_ban_dau=?,nguong_nhan=?,luot_thuong=? WHERE id_ma_giam_gia=?",
            [...$values, $id],
        );
    }

    public function delete(int $id): void
    {
        $this->run("DELETE FROM ma_giam_gia WHERE id_ma_giam_gia=?", [$id]);
    }

    private function present(array $coupon): array
    {
        return [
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
            'initial' => (int) $coupon['luot_ban_dau'],
            'earn_min' => $coupon['nguong_nhan'] === null ? 0 : (int) $coupon['nguong_nhan'],
            'earn_qty' => (int) $coupon['luot_thuong'],
            "start" => str_replace(
                " ",
                "T",
                substr($coupon["bat_dau"], 0, 16),
            ),
            "end" => str_replace(" ", "T", substr($coupon["ket_thuc"], 0, 16)),
            "active" => $coupon["trang_thai"] === "bat" ? 1 : 0,
            "used" => (int) $coupon["used"],
            "ever_used" => (int) $coupon["ever_used"],
        ];
    }

    private function lockClause(bool $lock): string
    {
        return $lock &&
            $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME) === "mysql"
            ? " FOR UPDATE"
            : "";
    }
}
