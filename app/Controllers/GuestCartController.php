<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProductModel;

final class GuestCartController
{
    public function __construct(private ProductModel $products)
    {
    }

    public function add(array $body): array
    {
        $id = num($body, "id", 1);
        $quantity = num($body, "qty", 1, 99);
        if ($this->products->find($id) === null) {
            fail("Sản phẩm không còn được hiển thị.", 404);
        }
        $cart = $_SESSION["guest_cart"] ?? [];
        $next = ($cart[$id] ?? 0) + $quantity;
        if ($next > 99) {
            fail("Tối đa 99 sản phẩm mỗi dòng.");
        }
        $cart[$id] = $next;
        $_SESSION["guest_cart"] = $cart;
        return ["id" => $id, "qty" => $next];
    }

    public function update(array $body): array
    {
        $id = num($body, "id", 1);
        $quantity = num($body, "qty", 0, 99);
        $cart = $_SESSION["guest_cart"] ?? [];
        if ($quantity === 0) {
            unset($cart[$id]);
        } else {
            if ($this->products->find($id) === null) {
                fail("Sản phẩm không còn được hiển thị.", 404);
            }
            $cart[$id] = $quantity;
        }
        $_SESSION["guest_cart"] = $cart;
        return ["id" => $id, "qty" => $quantity];
    }
}
