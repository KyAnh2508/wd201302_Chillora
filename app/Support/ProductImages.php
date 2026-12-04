<?php
declare(strict_types=1);
namespace App\Support;

use PDO;
use RuntimeException;

// [ANH-HD] Kỳ Anh | Chỉ đổi ảnh mẫu theo tên game, giữ ảnh do Admin tự sửa và dữ liệu nghiệp vụ.
final class ProductImages
{
    public static function update(PDO $db): array
    {
        $manifest = json_decode(file_get_contents(__DIR__ . '/../../database/product-images.json'), true, 64, JSON_THROW_ON_ERROR);
        $products = $manifest['products'] ?? [];
        if (count($products) !== 50 || $db->inTransaction()) {
            throw new RuntimeException('Cần đủ 50 ảnh mẫu và chạy ngoài transaction nghiệp vụ.');
        }
        $updated = 0;
        $db->beginTransaction();
        try {
            // Điều kiện ảnh cũ tránh ghi đè URL/upload riêng; không phụ thuộc ID sản phẩm.
            $statement = $db->prepare('UPDATE san_pham SET anh_dai_dien=? WHERE ten_san_pham=? AND anh_dai_dien=?');
            foreach ($products as $product) {
                $url = $product['url'];
                if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                    throw new RuntimeException('URL ảnh mẫu không hợp lệ: ' . $product['ten_san_pham']);
                }
                $statement->execute([$url, $product['ten_san_pham'], $product['previous_image']]);
                $updated += $statement->rowCount();
            }
            $db->commit();
            return ['updated' => $updated];
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }
}
