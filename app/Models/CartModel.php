<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class CartModel extends BaseModel
{
    public function forUser(int $userId): array
    {
        return array_map(
            static fn(array $row): array => [
                "id" => (int) $row["id_san_pham"],
                "qty" => (int) $row["so_luong"],
            ],
            $this->rows(
                "SELECT g.id_san_pham,g.so_luong FROM gio_hang g JOIN san_pham p USING(id_san_pham) WHERE g.id_nguoi_dung=? AND p.trang_thai='hien'",
                [$userId],
            ),
        );
    }

    public function replace(int $userId, array $items): void
    {
        $this->db->beginTransaction();
        try {
            $this->run(
                "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=? FOR UPDATE",
                [$userId],
            );
            $rows = $items ? \pricedItems($this->db, ["items" => $items])["rows"] : [];
            $this->run("DELETE FROM gio_hang WHERE id_nguoi_dung=?", [$userId]);
            foreach ($rows as $row) {
                $this->run(
                    "INSERT INTO gio_hang(id_nguoi_dung,id_san_pham,so_luong) VALUES(?,?,?)",
                    [$userId, $row["id"], $row["qty"]],
                );
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}