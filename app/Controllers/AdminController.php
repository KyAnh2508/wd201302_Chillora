<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\BaseController;
// [GD1-ADMIN,T10] Phụ trách: Kỳ Anh | Cấp layout/template Admin; API vẫn là nơi kiểm tra quyền quản trị.
final class AdminController extends BaseController
{
    public function index(): void
    {
        $tabs = [
            ["dashboard", "◫", "Tổng quan"],
            ["products", "◇", "Sản phẩm"],
            ["categories", "▤", "Danh mục"],
            ["orders", "▣", "Đơn hàng"],
            ["customers", "♙", "Khách hàng"],
            ["coupons", "%", "Mã giảm giá"],
        ];
        $this->view(
            "admin/pages/app",
            ["title" => "Chillora — Quản trị", "tabs" => $tabs],
            "admin",
        );
    }
}
