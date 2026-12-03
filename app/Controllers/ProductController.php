<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\ProductModel;
use App\Models\CategoryModel;
// [T06,T07] Phụ trách theo phân công: Kỳ Anh | Nhận điều kiện từ API, gọi Model và trả cấu trúc JSON cho view JavaScript.
final class ProductController
{
    public function __construct(private ?\PDO $db = null) {}
    public function catalog(): array
    {
        return [
            "products" => (new ProductModel($this->db))->list(),
            "categories" => (new CategoryModel($this->db))->list(),
        ];
    }
    public function index(array $filters): array
    {
        foreach (
            ["category", "q", "players", "duration", "sort", "new"]
            as $key
        ) {
            if (isset($filters[$key]) && !is_string($filters[$key])) {
                \fail("Bộ lọc không hợp lệ.");
            }
        }
        try {
            return [
                "products" => (new ProductModel($this->db))->list($filters),
            ];
        } catch (\InvalidArgumentException $e) {
            \fail($e->getMessage());
        }
    }
    public function show(int $id): array
    {
        if ($id < 1 || $id > 4294967295) {
            \fail("Không tìm thấy sản phẩm.", 404);
        }
        $p = (new ProductModel($this->db))->find($id);
        if (!$p) {
            \fail("Không tìm thấy sản phẩm.", 404);
        }
        return ["product" => $p];
    }
}
