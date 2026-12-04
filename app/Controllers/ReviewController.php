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
        return (new ReviewModel($this->db))->forProduct($productId);
    }

    public function save(?array $user, array $body, string $method): array
    {
        $user = authenticated($user);
        $orderId = num($body, "order_id", 1);
        $productId = num($body, "product_id", 1);
        $score = num($body, "score", 1, 5);
        $content = text($body, "content", 3000, false);

        $model = new ReviewModel($this->db);
        $this->db->beginTransaction();
        try {
            $order = $model->completedOrder($orderId, true);
            if (
                !$order ||
                (int) $order["id_nguoi_dung"] !==
                    (int) $user["id_nguoi_dung"] ||
                $order["trang_thai"] !== "hoan_tat"
            ) {
                fail("Chỉ chủ đơn đã hoàn tất được đánh giá sản phẩm.", 403);
            }
            if (!$model->wasPurchased($orderId, $productId)) {
                fail("Sản phẩm không nằm trong đơn đã mua.", 403);
            }

            $exists = $model->find($orderId, $productId) !== null;
            if ($method === "POST" && $exists) {
                fail("Bạn đã đánh giá món này. Hãy chọn sửa đánh giá.", 409);
            }
            if ($method === "PUT" && !$exists) {
                fail("Chưa có đánh giá để sửa.", 404);
            }
            if ($exists) {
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
