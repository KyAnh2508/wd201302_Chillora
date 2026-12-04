<?php
declare(strict_types=1);
namespace App\Models;

final class CartModel
{
    public function sessionItems(): array
    {
        $items = $_SESSION["cart"] ?? [];
        if (!is_array($items)) {
            throw new \RuntimeException("Dữ liệu giỏ trong phiên không hợp lệ.");
        }
        foreach ($items as $item) {
            if (
                !is_array($item) ||
                !isset($item["id"], $item["qty"]) ||
                !is_int($item["id"]) ||
                !is_int($item["qty"]) ||
                $item["id"] < 1 ||
                $item["qty"] < 1 ||
                $item["qty"] > 99
            ) {
                throw new \RuntimeException("Dữ liệu giỏ trong phiên không hợp lệ.");
            }
        }
        return array_values($items);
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
}