<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;
// [T06,T07] Phụ trách theo phân công: Kỳ Anh | Đọc sản phẩm/chi tiết/danh mục/tìm kiếm; ProductController nhận dữ liệu từ đây.
final class ProductModel extends BaseModel
{
    public function list(array $filters = [], bool $admin = false): array
    {
        $where = $admin ? [] : ["p.trang_thai='hien'"];
        $params = [];
        if (($filters["category"] ?? "") !== "") {
            $where[] = "p.id_danh_muc=?";
            $params[] = $this->positive($filters["category"]);
        }
        if (trim((string) ($filters["q"] ?? "")) !== "") {
            $where[] =
                "(p.ten_san_pham LIKE ? OR p.mo_ta LIKE ? OR c.ten_danh_muc LIKE ?)";
            $q = "%" . mb_substr(trim((string) $filters["q"]), 0, 150) . "%";
            array_push($params, $q, $q, $q);
        }
        if (($filters["players"] ?? "") !== "") {
            $n = $this->positive($filters["players"]);
            $where[] = "p.so_nguoi_min<=? AND p.so_nguoi_max>=?";
            array_push($params, $n, $n);
        }
        if (($filters["duration"] ?? "") !== "") {
            $where[] = "p.thoi_gian_phut<=?";
            $params[] = $this->positive($filters["duration"]);
        }
        $sort =
            [
                "default" => "p.id_san_pham ASC",
                "new" => "p.id_san_pham DESC",
                "low" => "p.gia_ban ASC,p.id_san_pham ASC",
                "high" => "p.gia_ban DESC,p.id_san_pham ASC",
            ][
                $filters["sort"] ?? (isset($filters["new"]) ? "new" : "default")
            ] ?? "p.id_san_pham ASC";
        $sql =
            "SELECT p.*,c.ten_danh_muc FROM san_pham p JOIN danh_muc c USING(id_danh_muc)" .
            ($where ? " WHERE " . implode(" AND ", $where) : "") .
            " ORDER BY " .
            $sort;
        return array_map([$this, "present"], $this->rows($sql, $params));
    }
    public function find(int $id): ?array
    {
        $r = $this->row(
            "SELECT p.*,c.ten_danh_muc FROM san_pham p JOIN danh_muc c USING(id_danh_muc) WHERE p.id_san_pham=? AND p.trang_thai='hien'",
            [$id],
        );
        return $r ? $this->present($r) : null;
    }
    public function exists(int $id): bool
    {
        return $this->row("SELECT id_san_pham FROM san_pham WHERE id_san_pham=?", [$id]) !== null;
    }

    public function create(array $values): void
    {
        $this->run(
            "INSERT INTO san_pham(ten_san_pham,id_danh_muc,gia_ban,so_nguoi_min,so_nguoi_max,thoi_gian_phut,do_tuoi_min,mo_ta,anh_dai_dien,trang_thai) VALUES(?,?,?,?,?,?,?,?,?,?)",
            $values,
        );
    }

    public function update(int $id, array $values): void
    {
        $this->run(
            "UPDATE san_pham SET ten_san_pham=?,id_danh_muc=?,gia_ban=?,so_nguoi_min=?,so_nguoi_max=?,thoi_gian_phut=?,do_tuoi_min=?,mo_ta=?,anh_dai_dien=?,trang_thai=? WHERE id_san_pham=?",
            [...$values, $id],
        );
    }
    private function positive(mixed $v): int
    {
        if (
            !is_scalar($v) ||
            !ctype_digit((string) $v) ||
            (int) $v < 1 ||
            (int) $v > 100000000
        ) {
            throw new \InvalidArgumentException("Bộ lọc không hợp lệ.");
        }
        return (int) $v;
    }
    // [T06] Phụ trách: Kỳ Anh | Map cột MySQL sang tên field đang được shop.js/admin.js sử dụng.
    private function present(array $r): array
    {
        return [
            "id" => (int) $r["id_san_pham"],
            "name" => $r["ten_san_pham"],
            "category" => (string) $r["id_danh_muc"],
            "category_name" => $r["ten_danh_muc"],
            "price" => (int) $r["gia_ban"],
            "min_players" => (int) $r["so_nguoi_min"],
            "max_players" => (int) $r["so_nguoi_max"],
            "minutes" => (int) $r["thoi_gian_phut"],
            "age" => (int) $r["do_tuoi_min"],
            "description" => $r["mo_ta"],
            "image" => $r["anh_dai_dien"],
            "active" => $r["trang_thai"] === "hien" ? 1 : 0,
        ];
    }
}
