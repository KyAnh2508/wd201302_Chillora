<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\BaseController;
// [GD1-USER,T08,T09,T11] Phụ trách: Kỳ Anh | Cấp layout User; shop.js render các màn trong vùng #app của page.
final class ShopController extends BaseController
{
    public function index(): void
    {
        $this->view(
            "shop/pages/app",
            ["title" => "Chillora — Chơi cùng nhau"],
            "shop",
        );
    }
}
