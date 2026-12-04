<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class CartModel extends BaseModel
{
    public function sessionItems(): array
    {
        $items = $_SESSION["cart"] ?? [];
        if (!is_array($items)) {
            throw new \RuntimeException("Dữ liệu giỏ hàng trong phiên không hợp lệ.");
        }
        return $items;
    }

    public function saveSessionItems(array $items): void
    {
        $_SESSION["cart"] = $items;
    }

    public function userItems(int $userId): array
    {
        return array_map(
            static fn(array $item): array => [
                "id" => (int) $item["id_san_pham"],
                "qty" => (int) $item["so_luong"],
            ],
            $this->rows(
                "SELECT g.id_san_pham,g.so_luong FROM gio_hang g JOIN san_pham p USING(id_san_pham) WHERE g.id_nguoi_dung=? AND p.trang_thai='hien'",
                [$userId],
            ),
        );
    }

    public function lockUser(int $userId): void
    {
        $lock =
            $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME) === "mysql"
                ? " FOR UPDATE"
                : "";
        $this->run(
            "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=?" .
                $lock,
            [$userId],
        );
    }

    public function replaceUserItems(int $userId, array $items): void
    {
        $this->run("DELETE FROM gio_hang WHERE id_nguoi_dung=?", [$userId]);
        foreach ($items as $item) {
            $this->run("INSERT INTO gio_hang VALUES(?,?,?)", [
                $userId,
                $item["id"],
                $item["qty"],
            ]);
        }
    }
}
