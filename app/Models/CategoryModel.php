<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;
// [T02] Phụ trách theo phân công: Võ Dũng | Đọc danh mục; catalog và bộ lọc User/Admin dùng kết quả này.
final class CategoryModel extends BaseModel
{
    public function list(): array
    {
        $images = [
            1 => "strategy",
            2 => "card",
            3 => "party",
            4 => "family",
            5 => "cooperative",
            6 => "expansion",
        ];
        return array_map(
            static fn($r) => [
                "id" => (string) $r["id_danh_muc"],
                "name" => $r["ten_danh_muc"],
                "image" =>
                    "assets/" .
                    ($images[(int) $r["id_danh_muc"]] ?? "placeholder") .
                    (isset($images[(int) $r["id_danh_muc"]])
                        ? ".webp"
                        : ".svg"),
            ],
            $this->rows("SELECT * FROM danh_muc ORDER BY id_danh_muc"),
        );
    }
}
