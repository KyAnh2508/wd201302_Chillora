<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class ReviewModel extends BaseModel
{
    public function listForProduct(int $productId): array
    {
        return array_map(
            static function (array $review): array {
                $review["score"] = (int) $review["score"];
                return $review;
            },
            $this->rows(
                "SELECT dg.so_sao score,dg.noi_dung content,dg.ngay_danh_gia created,u.ho_ten name FROM danh_gia dg JOIN don_hang d USING(id_don_hang) JOIN nguoi_dung u USING(id_nguoi_dung) WHERE dg.id_san_pham=? AND d.trang_thai='hoan_tat' ORDER BY dg.ngay_danh_gia DESC",
                [$productId],
            ),
        );
    }

    public function save(
        int $orderId,
        int $productId,
        int $score,
        string $content,
        int $userId,
        string $method,
    ): void {
        $order = $this->row(
            "SELECT * FROM don_hang WHERE id_don_hang=? FOR UPDATE",
            [$orderId],
        );
        if (
            !$order ||
            (int) $order["id_nguoi_dung"] !== $userId ||
            $order["trang_thai"] !== "hoan_tat"
        ) {
            \fail("Chỉ chủ đơn đã hoàn tất được đánh giá sản phẩm.", 403);
        }
        if (
            !$this->row(
                "SELECT 1 FROM chi_tiet_don_hang WHERE id_don_hang=? AND id_san_pham=?",
                [$orderId, $productId],
            )
        ) {
            \fail("Sản phẩm không nằm trong đơn đã mua.", 403);
        }
        $exists = $this->row(
            "SELECT 1 FROM danh_gia WHERE id_don_hang=? AND id_san_pham=?",
            [$orderId, $productId],
        ) !== null;
        if ($method === "POST" && $exists) {
            \fail("Bạn đã đánh giá món này. Hãy chọn sửa đánh giá.", 409);
        }
        if ($method === "PUT" && !$exists) {
            \fail("Chưa có đánh giá để sửa.", 404);
        }
        if ($exists) {
            $this->run(
                "UPDATE danh_gia SET so_sao=?,noi_dung=? WHERE id_don_hang=? AND id_san_pham=?",
                [$score, $content, $orderId, $productId],
            );
            return;
        }
        $this->run(
            "INSERT INTO danh_gia(id_don_hang,id_san_pham,so_sao,noi_dung) VALUES(?,?,?,?)",
            [$orderId, $productId, $score, $content],
        );
    }
}
