<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Database;
use App\Models\ReviewModel;

final class ReviewController
{
    private \PDO $db;

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function forProduct(int $productId): array
    {
        $reviews = (new ReviewModel($this->db))->forProduct($productId);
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

    public function save(array $user, array $body, string $method): array
    {
        if (!in_array($method, ["POST", "PUT"], true)) {
            fail("Phương thức đánh giá không được hỗ trợ.", 405);
        }
        $orderId = num($body, "order_id", 1);
        $productId = num($body, "product_id", 1);
        $score = num($body, "score", 1, 5);
        $content = text($body, "content", 3000, false);
        $model = new ReviewModel($this->db);

        $this->db->beginTransaction();
        try {
            $order = $model->orderForUpdate($orderId);
            if (
                !$order ||
                (int) $order["id_nguoi_dung"] !==
                    (int) $user["id_nguoi_dung"] ||
                $order["trang_thai"] !== "hoan_tat"
            ) {
                fail(
                    "Chỉ chủ đơn đã hoàn tất được đánh giá sản phẩm.",
                    403,
                );
            }
            if (!$model->purchased($orderId, $productId)) {
                fail("Sản phẩm không nằm trong đơn đã mua.", 403);
            }

            $existing = $model->find($orderId, $productId);
            if ($method === "POST" && $existing) {
                fail("Bạn đã đánh giá món này. Hãy chọn sửa đánh giá.", 409);
            }
            if ($method === "PUT" && !$existing) {
                fail("Chưa có đánh giá để sửa.", 404);
            }
            if ($existing) {
                $model->update($orderId, $productId, $score, $content);
            } else {
                $model->create($orderId, $productId, $score, $content);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return ["ok" => true];
    }
}
