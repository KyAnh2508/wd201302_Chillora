<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function featureCheck(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectApiError(callable $callback, int $status): void
{
    try {
        $callback();
    } catch (ApiError $e) {
        featureCheck($e->status === $status, "Sai mã lỗi API.");
        return;
    }
    throw new RuntimeException("Mong đợi lỗi API $status.");
}

$config = App\Core\Database::configuration();
$adminDsn = preg_replace("/;dbname=[^;]+/", "", $config["dsn"]);
$database = "chillora_feature_qa_" . bin2hex(random_bytes(5));
$admin = new PDO($adminDsn, $config["user"], $config["password"], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$created = false;
try {
    $admin->exec(
        "CREATE DATABASE $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    );
    $created = true;
    $dsn = preg_replace(
        "/dbname=[^;]+/",
        "dbname=" . $database,
        $config["dsn"],
    );
    $db = new PDO($dsn, $config["user"], $config["password"], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec(file_get_contents(__DIR__ . "/../database/schema.sql"));

    session_start();
    $_SESSION = [];
    $users = new App\Controllers\UserController($db);
    $registered = $users->register([
        "name" => "Test Customer",
        "email" => "test@example.local",
        "password" => "test-password",
    ]);
    featureCheck(
        $registered["user"]["role"] === "customer" &&
            !array_key_exists("mat_khau_hash", $registered["user"]),
        "Thông tin đăng ký trả về sai hoặc lộ hash.",
    );
    $userId = $registered["user"]["id"];
    $users->logout();
    featureCheck(
        $users->login([
            "email" => "test@example.local",
            "password" => "test-password",
        ])["user"]["id"] === $userId,
        "Đăng nhập thất bại.",
    );
    expectApiError(
        fn() => $users->login([
            "email" => "test@example.local",
            "password" => "wrong-password",
        ]),
        401,
    );
    $users->setCustomerActive($userId, ["active" => 0]);
    expectApiError(
        fn() => $users->login([
            "email" => "test@example.local",
            "password" => "test-password",
        ]),
        403,
    );
    $users->setCustomerActive($userId, ["active" => 1]);
    featureCheck(
        count($users->customers()) === 1 &&
            $users->customers()[0]["active"] === 1,
        "Xem hoặc mở khóa tài khoản thất bại.",
    );

    $coupons = new App\Controllers\CouponController($db);
    $coupons->save(
        [
            "code" => "TEST10",
            "type" => "percent",
            "value" => 10,
            "min" => 100000,
            "max" => 50000,
            "limit" => 2,
            "active" => 1,
            "start" => date("Y-m-d\\TH:i", time() - 3600),
            "end" => date("Y-m-d\\TH:i", time() + 86400),
        ],
        "POST",
    );
    featureCheck(
        $coupons->check("TEST10", 300000)["discount"] === 30000,
        "Tính giảm giá phần trăm thất bại.",
    );
    featureCheck(
        $coupons->check("TEST10", 1000000)["discount"] === 50000,
        "Không áp dụng mức giảm tối đa.",
    );
    $coupon = $coupons->list()[0];
    $coupons->save(
        [
            "id" => $coupon["id"],
            "code" => "TEST10",
            "type" => "fixed",
            "value" => 25000,
            "min" => 100000,
            "max" => 0,
            "limit" => 2,
            "active" => 1,
            "start" => $coupon["start"],
            "end" => $coupon["end"],
        ],
        "PUT",
    );
    featureCheck(
        $coupons->check("TEST10", 300000)["discount"] === 25000,
        "Sửa mã giảm giá thất bại.",
    );
    expectApiError(
        fn() => $coupons->check("TEST10", 50000),
        400,
    );
    $coupons->delete($coupon["id"]);
    featureCheck($coupons->list() === [], "Xóa mã giảm giá thất bại.");

    $users->register([
        "name" => "Other Customer",
        "email" => "other@example.local",
        "password" => "other-password",
    ]);
    $other = one($db, "SELECT * FROM nguoi_dung WHERE email=?", [
        "other@example.local",
    ]);
    $db->exec("INSERT INTO danh_muc(ten_danh_muc) VALUES('Test Category')");
    $categoryId = (int) $db->lastInsertId();
    query(
        $db,
        "INSERT INTO san_pham(id_danh_muc,ten_san_pham,mo_ta,gia_ban,anh_dai_dien,so_nguoi_min,so_nguoi_max,do_tuoi_min,thoi_gian_phut) VALUES(?,?,?,?,?,?,?,?,?)",
        [
            $categoryId,
            "Test Game",
            "",
            1000,
            "assets/placeholder.svg",
            1,
            2,
            8,
            30,
        ],
    );
    $productId = (int) $db->lastInsertId();
    query(
        $db,
        "INSERT INTO don_hang(id_nguoi_dung,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tong_tien,trang_thai) VALUES(?,?,?,?,?,?,?,'hoan_tat')",
        [
            $userId,
            "TEST-ORDER",
            "Test Customer",
            "test@example.local",
            "0123456789",
            "",
            1000,
        ],
    );
    $orderId = (int) $db->lastInsertId();
    query(
        $db,
        "INSERT INTO chi_tiet_don_hang(id_don_hang,id_san_pham,ten_san_pham,don_gia,so_luong) VALUES(?,?,?,?,?)",
        [$orderId, $productId, "Test Game", 1000, 1],
    );
    query(
        $db,
        "INSERT INTO don_hang(id_nguoi_dung,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tong_tien) VALUES(?,?,?,?,?,?,?)",
        [
            $userId,
            "TEST-PENDING",
            "Test Customer",
            "test@example.local",
            "0123456789",
            "",
            1000,
        ],
    );
    $pendingOrderId = (int) $db->lastInsertId();
    query(
        $db,
        "INSERT INTO chi_tiet_don_hang(id_don_hang,id_san_pham,ten_san_pham,don_gia,so_luong) VALUES(?,?,?,?,?)",
        [$pendingOrderId, $productId, "Test Game", 1000, 1],
    );

    $reviews = new App\Controllers\ReviewController($db);
    $reviewUser = one(
        $db,
        "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=?",
        [$userId],
    );
    $review = [
        "order_id" => $orderId,
        "product_id" => $productId,
        "score" => 5,
        "content" => "Great game",
    ];
    $uncompletedReview = $review;
    $uncompletedReview["order_id"] = $pendingOrderId;
    expectApiError(
        fn() => $reviews->save($reviewUser, $uncompletedReview, "POST"),
        403,
    );
    $unboughtReview = $review;
    $unboughtReview["product_id"] = $productId + 9999;
    expectApiError(
        fn() => $reviews->save($reviewUser, $unboughtReview, "POST"),
        403,
    );
    $reviews->save($reviewUser, $review, "POST");
    expectApiError(
        fn() => $reviews->save($reviewUser, $review, "POST"),
        409,
    );
    expectApiError(
        fn() => $reviews->save($other, $review, "PUT"),
        403,
    );
    $review["score"] = 4;
    $reviews->save($reviewUser, $review, "PUT");
    $result = $reviews->show($productId);
    featureCheck(
        $result["average"] === 4.0 && count($result["reviews"]) === 1,
        "Đọc hoặc sửa đánh giá thất bại.",
    );
    expectApiError(fn() => $reviews->save(null, $review, "POST"), 401);

    echo "PASS: User, coupon và review Model/Controller.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e . "\n");
    $failed = true;
} finally {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    unset($db);
    if ($created) {
        $admin->exec("DROP DATABASE $database");
    }
}
if (!empty($failed)) {
    exit(1);
}
