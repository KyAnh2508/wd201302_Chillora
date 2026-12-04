<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}

require dirname(__DIR__) . "/app/bootstrap.php";
require dirname(__DIR__) . "/app/Support/api_helpers.php";

function checkReview(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectReviewError(callable $run, int $status, string $message): void
{
    try {
        $run();
    } catch (ApiError $e) {
        checkReview($e->status === $status, "Sai HTTP status: " . $message);
        return;
    }
    throw new RuntimeException("Thiếu lỗi mong đợi: " . $message);
}

if (!in_array("sqlite", PDO::getAvailableDrivers(), true)) {
    echo "SKIP: PDO SQLite chưa được cài đặt.\n";
    exit();
}

try {
    $db = new PDO("sqlite::memory:");
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec(
        "CREATE TABLE nguoi_dung (id_nguoi_dung INTEGER PRIMARY KEY, ho_ten TEXT NOT NULL)",
    );
    $db->exec(
        "CREATE TABLE don_hang (id_don_hang INTEGER PRIMARY KEY, id_nguoi_dung INTEGER NOT NULL, trang_thai TEXT NOT NULL)",
    );
    $db->exec(
        "CREATE TABLE chi_tiet_don_hang (id_don_hang INTEGER NOT NULL, id_san_pham INTEGER NOT NULL, PRIMARY KEY(id_don_hang,id_san_pham))",
    );
    $db->exec(
        "CREATE TABLE danh_gia (id_don_hang INTEGER NOT NULL, id_san_pham INTEGER NOT NULL, so_sao INTEGER NOT NULL, noi_dung TEXT NOT NULL, ngay_danh_gia TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id_don_hang,id_san_pham))",
    );
    $db->exec(
        "INSERT INTO nguoi_dung VALUES (10, 'Buyer One'), (20, 'Buyer Two')",
    );
    $db->exec(
        "INSERT INTO don_hang VALUES (1, 10, 'hoan_tat'), (2, 10, 'cho_xac_nhan'), (3, 20, 'hoan_tat')",
    );
    $db->exec(
        "INSERT INTO chi_tiet_don_hang VALUES (1, 101), (1, 102), (2, 101), (3, 101)",
    );

    $controller = new App\Controllers\ReviewController($db);
    $model = new App\Models\ReviewModel($db);
    $buyerOne = ["id_nguoi_dung" => 10];
    $buyerTwo = ["id_nguoi_dung" => 20];
    $review = [
        "order_id" => 1,
        "product_id" => 101,
        "score" => 5,
        "content" => "Great game.",
    ];

    checkReview(
        $controller->save($buyerOne, $review, "POST") === ["ok" => true],
        "Không tạo được đánh giá sau mua.",
    );
    expectReviewError(
        fn() => $controller->save($buyerOne, $review, "POST"),
        409,
        "đánh giá trùng",
    );

    $review["score"] = 3;
    $review["content"] = "Updated after playing again.";
    checkReview(
        $controller->save($buyerOne, $review, "PUT") === ["ok" => true],
        "Không cập nhật được đánh giá.",
    );
    $saved = $model->find(1, 101);
    checkReview(
        (int) $saved["so_sao"] === 3 &&
            $saved["noi_dung"] === "Updated after playing again.",
        "Nội dung hoặc số sao cập nhật không được lưu.",
    );

    expectReviewError(
        fn() => $controller->save(
            $buyerOne,
            ["order_id" => 1, "product_id" => 102, "score" => 5, "content" => ""],
            "PUT",
        ),
        404,
        "sửa đánh giá chưa tồn tại",
    );
    expectReviewError(
        fn() => $controller->save($buyerTwo, $review, "PUT"),
        403,
        "người khác sửa đánh giá",
    );
    expectReviewError(
        fn() => $controller->save(
            $buyerOne,
            ["order_id" => 2, "product_id" => 101, "score" => 5, "content" => ""],
            "POST",
        ),
        403,
        "đơn chưa hoàn tất",
    );
    expectReviewError(
        fn() => $controller->save(
            $buyerOne,
            ["order_id" => 1, "product_id" => 999, "score" => 5, "content" => ""],
            "POST",
        ),
        403,
        "sản phẩm không nằm trong đơn",
    );
    expectReviewError(
        fn() => $controller->save(
            $buyerOne,
            ["order_id" => 1, "product_id" => 101, "score" => 6, "content" => ""],
            "PUT",
        ),
        400,
        "điểm đánh giá ngoài giới hạn",
    );
    checkReview(!$db->inTransaction(), "Transaction đánh giá chưa được đóng.");

    $otherReview = [
        "order_id" => 3,
        "product_id" => 101,
        "score" => 4,
        "content" => "Good for two players.",
    ];
    $controller->save($buyerTwo, $otherReview, "POST");
    $public = $controller->forProduct(101);
    checkReview(
        count($public["reviews"]) === 2 && $public["average"] === 3.5,
        "Danh sách công khai hoặc điểm trung bình không cập nhật.",
    );
    checkReview(
        $controller->forProduct(102) === ["reviews" => [], "average" => null],
        "Contract khi sản phẩm chưa có đánh giá không đúng.",
    );

    echo "PASS: Review create/edit, purchase eligibility, ownership, and public ratings.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
