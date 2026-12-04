<?php
declare(strict_types=1);
namespace App\Support;

use PDO;
use RuntimeException;

// [DATA-50] Phụ trách: Kỳ Anh | Bổ sung catalog từ db.json theo tên; giữ sản phẩm, danh mục và đơn có sẵn.
final class DemoCatalog
{
    public static function seed(PDO $db): array
    {
        $fixture = json_decode(file_get_contents(__DIR__ . '/../../database/db.json'), true, 64, JSON_THROW_ON_ERROR);
        $products = $fixture['san_pham'] ?? [];
        if (count($products) !== 50) {
            throw new RuntimeException('Bộ dữ liệu mẫu phải có đúng 50 sản phẩm.');
        }
        if ($db->inTransaction()) {
            throw new RuntimeException('Chạy seed catalog ngoài transaction của nghiệp vụ.');
        }
        $database = (string) $db->query('SELECT DATABASE()')->fetchColumn();
        $lock = 'chillora_catalog_' . sha1($database);
        $statement = $db->prepare('SELECT GET_LOCK(?, 5)');
        $statement->execute([$lock]);
        if ((int) $statement->fetchColumn() !== 1) {
            throw new RuntimeException('Có một lần bổ sung dữ liệu khác đang chạy.');
        }
        try {
            $db->beginTransaction();
            $before = (int) $db->query('SELECT COUNT(*) FROM san_pham')->fetchColumn();
            $total = $before;
            if ($total < 50) {
                $categoryNames = array_column($fixture['danh_muc'], 'ten_danh_muc', 'id_danh_muc');
                $categoryIds = [];
                $findCategory = $db->prepare('SELECT id_danh_muc FROM danh_muc WHERE ten_danh_muc=?');
                $createCategory = $db->prepare('INSERT INTO danh_muc(ten_danh_muc) VALUES(?)');
                $findProduct = $db->prepare('SELECT id_san_pham FROM san_pham WHERE ten_san_pham=? LIMIT 1');
                $insert = $db->prepare('INSERT INTO san_pham(id_danh_muc,ten_san_pham,gia_ban,so_nguoi_min,so_nguoi_max,thoi_gian_phut,do_tuoi_min,mo_ta,anh_dai_dien,trang_thai,ngay_tao) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
                foreach ($products as $product) {
                    if ($total >= 50) break;
                    $findProduct->execute([$product['ten_san_pham']]);
                    if ($findProduct->fetchColumn() !== false) continue;
                    $categoryName = $categoryNames[$product['id_danh_muc']] ?? null;
                    $image = $product['anh_dai_dien'];
                    $remoteImage = filter_var($image, FILTER_VALIDATE_URL) && parse_url($image, PHP_URL_SCHEME) === 'https';
                    if ($categoryName === null || (!$remoteImage && !is_file(__DIR__ . '/../../' . $image))) {
                        throw new RuntimeException('Sản phẩm mẫu thiếu danh mục hoặc ảnh: ' . $product['ten_san_pham']);
                    }
                    if (!isset($categoryIds[$categoryName])) {
                        $findCategory->execute([$categoryName]);
                        $id = $findCategory->fetchColumn();
                        if ($id === false) {
                            $createCategory->execute([$categoryName]);
                            $id = $db->lastInsertId();
                        }
                        $categoryIds[$categoryName] = (int) $id;
                    }
                    $insert->execute([
                        $categoryIds[$categoryName], $product['ten_san_pham'], $product['gia_ban'],
                        $product['so_nguoi_min'], $product['so_nguoi_max'], $product['thoi_gian_phut'],
                        $product['do_tuoi_min'], $product['mo_ta'], $product['anh_dai_dien'],
                        $product['trang_thai'], $product['ngay_tao'],
                    ]);
                    $total++;
                }
            }
            $db->commit();
            return ['before' => $before, 'added' => $total - $before, 'total' => $total];
        } finally {
            if ($db->inTransaction()) $db->rollBack();
            $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }
}
