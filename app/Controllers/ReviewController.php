<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\ReviewModel;

final class ReviewController
{
    public function __construct(private ?\PDO $db = null) {}

    public function show(int $productId): array
    {
        $reviews = (new ReviewModel($this->db))->listForProduct($productId);
        return [
            "reviews" => $reviews,
            "average" => $reviews
                ? round(
                    array_sum(array_column($reviews, "score")) / count($reviews),
                    1,
                )
                : null,
        ];
    }

    public function save(?array $user, array $body, string $method): array
    {
        $user = \authenticated($user);
        $db = $this->db ?? \App\Core\Database::connection();
        $db->beginTransaction();
        try {
            (new ReviewModel($db))->save(
                \num($body, "order_id", 1),
                \num($body, "product_id", 1),
                \num($body, "score", 1, 5),
                \text($body, "content", 3000, false),
                (int) $user["id_nguoi_dung"],
                $method,
            );
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        return ["ok" => true];
    }
}
