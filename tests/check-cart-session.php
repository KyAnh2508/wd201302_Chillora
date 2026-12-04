<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkCartSession(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectCartError(callable $run, int $status, string $message): void
{
    try {
        $run();
    } catch (ApiError $e) {
        checkCartSession(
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
        "CREATE TABLE san_pham (
            id_san_pham INTEGER PRIMARY KEY,
            ten_san_pham TEXT NOT NULL,
            gia_ban INTEGER NOT NULL,
            trang_thai TEXT NOT NULL
        )",
    );
    $db->exec(
        "CREATE TABLE nguoi_dung (
            id_nguoi_dung INTEGER PRIMARY KEY
        )",
    );
    $db->exec(
        "CREATE TABLE gio_hang (
            id_nguoi_dung INTEGER NOT NULL,
            id_san_pham INTEGER NOT NULL,
            so_luong INTEGER NOT NULL,
            PRIMARY KEY(id_nguoi_dung,id_san_pham)
        )",
    );
    $db->exec(
        "INSERT INTO san_pham VALUES (1,'Game one',10000,'hien'),(2,'Game two',20000,'an')",
    );
    $db->exec("INSERT INTO nguoi_dung VALUES (7)");
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $controller = new App\Controllers\CartController($db);
    $model = new App\Models\CartModel($db);
    checkCartSession(
        $controller->items(null)["items"] === [],
        "Giỏ session ban đầu phải rỗng.",
    );
    checkCartSession(
        $controller->replace(null, [
            "items" => [["id" => 1, "qty" => 2]],
        ]) === ["ok" => true] &&
            $controller->items(null)["items"] === [
                ["id" => 1, "qty" => 2],
            ],
        "Không lưu/đọc được giỏ khách từ PHP session.",
    );
    expectCartError(
        fn() => $controller->replace(null, [
            "items" => [
                ["id" => 1, "qty" => 1],
                ["id" => 1, "qty" => 1],
            ],
        ]),
        400,
        "sản phẩm trùng",
    );
    expectCartError(
        fn() => $controller->replace(null, [
            "items" => [["id" => 2, "qty" => 1]],
        ]),
        400,
        "sản phẩm bị ẩn",
    );
    expectCartError(
        fn() => $controller->replace(null, [
            "items" => [["id" => 1, "qty" => 100]],
        ]),
        400,
        "số lượng vượt giới hạn",
    );

    checkCartSession(
        $controller->replace(["id_nguoi_dung" => 7], [
            "items" => [["id" => 1, "qty" => 3]],
        ]) === ["ok" => true] &&
            $controller->items(["id_nguoi_dung" => 7])["items"] === [
                ["id" => 1, "qty" => 3],
            ],
        "Giỏ tài khoản MySQL không còn hoạt động.",
    );
    checkCartSession(
        $model->sessionItems() === [["id" => 1, "qty" => 2]] &&
            !$db->inTransaction(),
        "Lưu session cart ảnh hưởng dữ liệu account hoặc để transaction mở.",
    );
    echo "PASS: Guest PHP-session cart, product/quantity validation and account MySQL cart.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
