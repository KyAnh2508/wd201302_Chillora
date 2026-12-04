<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkReviewMvc(bool $ok, string $message): void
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
        checkReviewMvc(
            $e->status === $status,
            "Mã trạng thái không đúng: " . $message,
        );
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
        "CREATE TABLE nguoi_dung (
            id_nguoi_dung INTEGER PRIMARY KEY,
            ho_ten TEXT NOT NULL
        )",
    );
    $db->exec(
        "CREATE TABLE don_hang (
            id_don_hang INTEGER PRIMARY KEY,
            id_nguoi_dung INTEGER NOT NULL,
            trang_thai TEXT NOT NULL
        )",
    );
    $db->exec(
        "CREATE TABLE chi_tiet_don_hang (
            id_don_hang INTEGER NOT NULL,
            id_san_pham INTEGER NOT NULL,
            PRIMARY KEY(id_don_hang,id_san_pham)
        )",
    );
    $db->exec(
        "CREATE TABLE danh_gia (
            id_don_hang INTEGER NOT NULL,
            id_san_pham INTEGER NOT NULL,
            so_sao INTEGER NOT NULL,
            noi_dung TEXT NOT NULL,
            ngay_danh_gia TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id_don_hang,id_san_pham)
        )",
    );
    $db->exec(
        "INSERT INTO nguoi_dung VALUES (1,'Người mua'),(2,'Người khác')",
    );
    $db->exec(
        "INSERT INTO don_hang VALUES
            (10,1,'hoan_tat'),
            (11,1,'cho_xac_nhan'),
            (12,2,'hoan_tat')",
    );
    $db->exec(
        "INSERT INTO chi_tiet_don_hang VALUES
            (10,101),
            (10,102),
            (11,101),
            (12,101)",
    );
    $db->exec(
        "INSERT INTO danh_gia(id_don_hang,id_san_pham,so_sao,noi_dung)
            VALUES (12,101,3,'Đánh giá khác')",
    );

    $controller = new App\Controllers\ReviewController($db);
    $model = new App\Models\ReviewModel($db);
    $owner = ["id_nguoi_dung" => 1];
    $body = [
        "order_id" => 10,
        "product_id" => 101,
        "score" => 5,
        "content" => "Trò chơi hay.",
    ];

    $initial = $controller->forProduct(101);
    checkReviewMvc(
        count($initial["reviews"]) === 1 &&
            $initial["reviews"][0]["score"] === 3 &&
            $initial["average"] === 3.0,
        "Danh sách công khai phải chỉ tính đơn đã hoàn tất.",
    );
    expectReviewError(
        fn() => $controller->save(null, $body, "POST"),
        401,
        "chưa đăng nhập",
    );
    expectReviewError(
        fn() => $controller->save($owner, [...$body, "score" => 6], "POST"),
        400,
        "điểm sao ngoài giới hạn",
    );
    expectReviewError(
        fn() => $controller->save($owner, [...$body, "order_id" => 11], "POST"),
        403,
        "đơn chưa hoàn tất",
    );
    expectReviewError(
        fn() => $controller->save($owner, [...$body, "order_id" => 12], "POST"),
        403,
        "không phải chủ đơn",
    );
    expectReviewError(
        fn() => $controller->save($owner, [...$body, "product_id" => 999], "POST"),
        403,
        "chưa mua sản phẩm",
    );

    checkReviewMvc(
        $controller->save($owner, $body, "POST") === ["ok" => true],
        "Không tạo được đánh giá.",
    );
    checkReviewMvc(
        $controller->forProduct(101)["average"] === 4.0,
        "Điểm trung bình không tính đúng sau khi tạo.",
    );
    expectReviewError(
        fn() => $controller->save($owner, $body, "POST"),
        409,
        "gửi trùng đánh giá",
    );
    expectReviewError(
        fn() => $controller->save(
            $owner,
            [...$body, "product_id" => 102],
            "PUT",
        ),
        404,
        "sửa đánh giá chưa có",
    );

    $updated = [...$body, "score" => 4, "content" => "Đã cập nhật."];
    checkReviewMvc(
        $controller->save($owner, $updated, "PUT") === ["ok" => true],
        "Không cập nhật được đánh giá.",
    );
    $reviews = $controller->forProduct(101);
    checkReviewMvc(
        $reviews["average"] === 3.5 &&
            count($reviews["reviews"]) === 2 &&
            $model->find(10, 101)["noi_dung"] === "Đã cập nhật.",
        "Đánh giá cập nhật hoặc điểm trung bình không đúng.",
    );
    checkReviewMvc(
        !$db->inTransaction(),
        "Giao dịch đánh giá chưa được đóng.",
    );
    echo "PASS: Review listing, purchase/owner/status checks, create, update and rollback.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
