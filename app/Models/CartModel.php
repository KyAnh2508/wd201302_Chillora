<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class CartModel extends BaseModel
{
    public function sessionItems(): array
    {
        $items = $_SESSION["cart"] ?? [];
        if (!is_array($items) || !array_is_list($items)) {
            throw new \RuntimeException("Dữ liệu giỏ trong phiên không hợp lệ.");
        }
        $seen = [];
        foreach ($items as $item) {
            if (
                !is_array($item) ||
                !isset($item["id"], $item["qty"]) ||
                !is_int($item["id"]) ||
                !is_int($item["qty"]) ||
                $item["id"] < 1 ||
                $item["qty"] < 1 ||
                $item["qty"] > 99 ||
                isset($seen[$item["id"]])
            ) {
                throw new \RuntimeException("Dữ liệu giỏ trong phiên không hợp lệ.");
            }
            $seen[$item["id"]] = true;
        }
        return $items;
    }

    public function replaceSessionItems(array $items): void
    {
        $_SESSION["cart"] = array_map(
            static fn(array $item): array => [
                "id" => (int) $item["id"],
                "qty" => (int) $item["qty"],
            ],
            $items,
        );
    }

    public function clearSession(): void
    {
        unset($_SESSION["cart"]);
    }

    public function itemsForUser(int $userId): array
    {
        return array_map(
            static fn(array $row): array => [
                "id" => (int) $row["id_san_pham"],
                "qty" => (int) $row["so_luong"],
            ],
            $this->rows(
                "SELECT g.id_san_pham,g.so_luong FROM gio_hang g JOIN san_pham p USING(id_san_pham) WHERE g.id_nguoi_dung=? AND p.trang_thai='hien' ORDER BY g.id_san_pham",
                [$userId],
            ),
        );
    }

    public function mergeSessionIntoUser(int $userId): void
    {
        $guestItems = $this->sessionItems();
        if (!$guestItems) {
            $this->clearSession();
            return;
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $lock = $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME) === "mysql"
                ? " FOR UPDATE"
                : "";
            $this->row(
                "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=?" .
                    $lock,
                [$userId],
            );

            $ids = array_column($guestItems, "id");
            $marks = implode(",", array_fill(0, count($ids), "?"));
            $available = array_fill_keys(
                array_map(
                    static fn(array $row): int => (int) $row["id_san_pham"],
                    $this->rows(
                        "SELECT id_san_pham FROM san_pham WHERE trang_thai='hien' AND id_san_pham IN ($marks)",
                        $ids,
                    ),
                ),
                true,
            );
            $merged = [];
            foreach (
                $this->rows(
                    "SELECT g.id_san_pham,g.so_luong FROM gio_hang g JOIN san_pham p USING(id_san_pham) WHERE g.id_nguoi_dung=? AND p.trang_thai='hien'" .
                        $lock,
                    [$userId],
                )
                as $row
            ) {
                $id = (int) $row["id_san_pham"];
                $merged[$id] = (int) $row["so_luong"];
            }
            foreach ($guestItems as $item) {
                $id = $item["id"];
                if (isset($available[$id])) {
                    $merged[$id] = min(99, ($merged[$id] ?? 0) + $item["qty"]);
                }
            }
            if (count($merged) > 100) {
                fail(
                    "Không thể gộp giỏ vì vượt quá giới hạn 100 sản phẩm. Hãy xóa bớt sản phẩm rồi đăng nhập lại.",
                );
            }

            $this->run("DELETE FROM gio_hang WHERE id_nguoi_dung=?", [
                $userId,
            ]);
            foreach ($merged as $id => $qty) {
                $this->run("INSERT INTO gio_hang VALUES(?,?,?)", [
                    $userId,
                    $id,
                    $qty,
                ]);
            }
            if ($ownsTransaction) {
                $this->db->commit();
            }
            $this->clearSession();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
