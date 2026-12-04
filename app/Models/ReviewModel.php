<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class ReviewModel extends BaseModel
{
    public function forProduct(int $productId): array
    {
        $reviews = $this->rows(
            "SELECT dg.so_sao score,dg.noi_dung content,dg.ngay_danh_gia created,u.ho_ten name FROM danh_gia dg JOIN don_hang d USING(id_don_hang) JOIN nguoi_dung u USING(id_nguoi_dung) WHERE dg.id_san_pham=? AND d.trang_thai='hoan_tat' ORDER BY dg.ngay_danh_gia DESC",
            [$productId],
        );
        foreach ($reviews as &$review) {
            $review["score"] = (int) $review["score"];
        }
        unset($review);
        return [
            "reviews" => $reviews,
            "average" => $reviews
                ? round(
                    array_sum(array_column($reviews, "score")) /
                        count($reviews),
                    1,
                )
                : null,
        ];
    }

    public function completedOrder(int $orderId, bool $lock = false): ?array
    {
        return $this->row(
            "SELECT * FROM don_hang WHERE id_don_hang=?" .
                $this->lockClause($lock),
            [$orderId],
        );
    }

    public function wasPurchased(int $orderId, int $productId): bool
    {
        return $this->row(
            "SELECT 1 FROM chi_tiet_don_hang WHERE id_don_hang=? AND id_san_pham=?",
            [$orderId, $productId],
        ) !== null;
    }

    public function find(int $orderId, int $productId): ?array
    {
        return $this->row(
            "SELECT * FROM danh_gia WHERE id_don_hang=? AND id_san_pham=?",
            [$orderId, $productId],
        );
    }

    public function create(
        int $orderId,
        int $productId,
        int $score,
        string $content,
    ): void {
        $this->run(
            "INSERT INTO danh_gia(id_don_hang,id_san_pham,so_sao,noi_dung) VALUES(?,?,?,?)",
            [$orderId, $productId, $score, $content],
        );
    }

    public function update(
        int $orderId,
        int $productId,
        int $score,
        string $content,
    ): void {
        $this->run(
            "UPDATE danh_gia SET so_sao=?,noi_dung=? WHERE id_don_hang=? AND id_san_pham=?",
            [$score, $content, $orderId, $productId],
        );
    }

    private function lockClause(bool $lock): string
    {
        return $lock &&
            $this->db->getAttribute(\PDO::ATTR_DRIVER_NAME) === "mysql"
            ? " FOR UPDATE"
            : "";
    }
}
