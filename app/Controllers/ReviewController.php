<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReviewModel;

final class ReviewController
{
    public function __construct(private ReviewModel $reviews)
    {
    }

    public function index(int $productId): array
    {
        $reviews = $this->reviews->forProduct($productId);
        return [
            "reviews" => $reviews,
            "average" => $reviews ? round(array_sum(array_column($reviews, "score")) / count($reviews), 1) : null,
        ];
    }
}