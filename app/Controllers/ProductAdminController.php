<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ProductModel;
use App\Support\ProductImage;

final class ProductAdminController
{
    public function __construct(private ProductModel $products)
    {
    }

    public function save(string $method, array $body): void
    {
        $min = num($body, "min_players", 1, 100);
        $max = num($body, "max_players", 1, 100);
        if ($min > $max) {
            fail("Số người tối thiểu lớn hơn tối đa.");
        }
        $image =
            text($body, "image", 255, false) ?:
            "assets/placeholder.svg";
        $image = preg_replace("#^/assets/#", "assets/", $image);
        if (
            !preg_match('#^assets/[a-zA-Z0-9_./-]+$#', $image) &&
            !preg_match('#^https://[^\s]+$#', $image)
        ) {
            fail("Ảnh phải thuộc assets/ hoặc dùng HTTPS.");
        }
        if (str_contains($image, "..")) {
            fail("Đường dẫn ảnh không hợp lệ.");
        }
        $v = [
            text($body, "name", 150),
            num($body, "category", 1),
            num($body, "price", 0, 9999999999),
            $min,
            $max,
            num($body, "minutes", 1, 10000),
            num($body, "age", 0, 99),
            text($body, "description", 3000),
            $image,
            num($body, "active", 0, 1) ? "hien" : "an",
        ];
        if ($method === "POST") {
            $upload = ProductImage::write($body["image_file"] ?? null);
            $v[8] = $upload ?? $v[8];
            try {
                $this->products->create($v);
            } catch (\Throwable $error) {
                ProductImage::remove($upload);
                throw $error;
            }
            return;
        }
        $id = num($body, "id", 1);
        if (!$this->products->exists($id)) {
            fail("Không tìm thấy sản phẩm.", 404);
        }
        $upload = ProductImage::write($body["image_file"] ?? null);
        $v[8] = $upload ?? $v[8];
        try {
            $this->products->update($id, $v);
        } catch (\Throwable $error) {
            ProductImage::remove($upload);
            throw $error;
        }
    }
}
