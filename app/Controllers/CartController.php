<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\CartModel;

final class CartController
{
    public function __construct(private \PDO $db) {}

    public function items(?array $user): array
    {
        $model = new CartModel($this->db);
        if (!$user) {
            return ["items" => $model->sessionItems()];
        }
        return [
            "items" => $model->userItems((int) $user["id_nguoi_dung"]),
        ];
    }

    public function replace(?array $user, array $body): array
    {
        $items = $body["items"] ?? null;
        if (
            !is_array($items) ||
            !array_is_list($items) ||
            count($items) > 100
        ) {
            fail("Giỏ hàng không hợp lệ.");
        }

        if (!$user) {
            $rows = $items ? pricedItems($this->db, $body)["rows"] : [];
            $sessionItems = array_map(
                static fn(array $row): array => [
                    "id" => (int) $row["id"],
                    "qty" => (int) $row["qty"],
                ],
                $rows,
            );
            (new CartModel($this->db))->saveSessionItems($sessionItems);
            return ["ok" => true];
        }

        $userId = (int) $user["id_nguoi_dung"];
        $model = new CartModel($this->db);
        $this->db->beginTransaction();
        try {
            $model->lockUser($userId);
            $rows = $items ? pricedItems($this->db, $body)["rows"] : [];
            $model->replaceUserItems($userId, $rows);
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
