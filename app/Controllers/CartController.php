<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CartModel;

final class CartController
{
    public function __construct(private CartModel $cart)
    {
    }

    public function dispatch(?array $user, string $method, array $body): never
    {
        $userId = (int) authenticated($user)["id_nguoi_dung"];
        if ($method === "GET") {
            respond(["items" => $this->cart->forUser($userId)]);
        }
        if ($method !== "PUT") {
            fail("Không tìm thấy chức năng.", 404);
        }

        $items = $body["items"] ?? null;
        if (!is_array($items) || !array_is_list($items) || count($items) > 100) {
            fail("Giỏ hàng không hợp lệ.");
        }
        $this->cart->replace($userId, $items);
        respond(["ok" => true]);
    }
}