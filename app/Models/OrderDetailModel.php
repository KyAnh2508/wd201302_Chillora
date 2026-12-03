<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\BaseModel;

final class OrderDetailModel extends BaseModel
{
    public function forOrder(int $id): array
    {
        return array_map(
            fn($r) => [
                "order_id" => (int) $r["id_don_hang"],
                "product_id" => (int) $r["id_san_pham"],
                "name" => $r["ten_san_pham"],
                "price" => (int) $r["don_gia"],
                "qty" => (int) $r["so_luong"],
                "image" => $r["anh_dai_dien"],
                "review" =>
                    $r["so_sao"] !== null
                        ? [
                            "score" => (int) $r["so_sao"],
                            "content" => $r["noi_dung"],
                        ]
                        : null,
            ],
            $this->rows(
                "SELECT ct.*,p.anh_dai_dien,dg.so_sao,dg.noi_dung FROM chi_tiet_don_hang ct JOIN san_pham p USING(id_san_pham) LEFT JOIN danh_gia dg ON dg.id_don_hang=ct.id_don_hang AND dg.id_san_pham=ct.id_san_pham WHERE ct.id_don_hang=?",
                [$id],
            ),
        );
    }

    public function add(int $orderId, array $item): void
    {
        $this->run(
            "INSERT INTO chi_tiet_don_hang(id_don_hang,id_san_pham,ten_san_pham,don_gia,so_luong) VALUES(?,?,?,?,?)",
            [$orderId, $item["id"], $item["name"], $item["price"], $item["qty"]],
        );
    }
}
