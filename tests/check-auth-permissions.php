<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkAuthPermissions(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectAuthError(callable $run, int $status, string $message): void
{
    try {
        $run();
    } catch (ApiError $e) {
        checkAuthPermissions(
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
            ho_ten TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            mat_khau_hash TEXT NOT NULL,
            vai_tro TEXT NOT NULL,
            trang_thai TEXT NOT NULL
        )",
    );
    $insert = $db->prepare(
        "INSERT INTO nguoi_dung VALUES(?,?,?,?,?,?)",
    );
    $insert->execute([
        1,
        "Admin",
        "admin@example.com",
        password_hash("admin-password", PASSWORD_DEFAULT),
        "quan_tri",
        "hoat_dong",
    ]);
    $insert->execute([
        2,
        "Customer",
        "customer@example.com",
        password_hash("customer-password", PASSWORD_DEFAULT),
        "khach_hang",
        "hoat_dong",
    ]);
    $insert->execute([
        3,
        "Locked",
        "locked@example.com",
        password_hash("locked-password", PASSWORD_DEFAULT),
        "quan_tri",
        "khoa",
    ]);

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION["csrf"] = bin2hex(random_bytes(24));
    $users = new App\Models\UserModel($db);
    $controller = new App\Controllers\UserController($db);

    $admin = $controller->login([
        "email" => " ADMIN@example.com ",
        "password" => "admin-password",
    ]);
    checkAuthPermissions(
        $admin["user"]["role"] === "admin" &&
            !isset($admin["user"]["mat_khau_hash"]) &&
            isset($_SESSION["user_id"]) &&
            strlen($_SESSION["csrf"]) === 48,
        "Đăng nhập Admin không trả vai trò/phiên an toàn.",
    );
    checkAuthPermissions(
        administrator($users->findByEmail("admin@example.com"))[
            "vai_tro"
        ] === "quan_tri",
        "Tài khoản Admin hợp lệ bị từ chối.",
    );

    $customer = $controller->login([
        "email" => "customer@example.com",
        "password" => "customer-password",
    ]);
    checkAuthPermissions(
        $customer["user"]["role"] === "customer" &&
            $controller->current($users->findActiveById(2))["user"]["id"] ===
                2,
        "Đăng nhập khách hàng không trả đúng danh tính.",
    );
    expectAuthError(
        fn() => administrator($users->findByEmail("customer@example.com")),
        403,
        "khách hàng không được quyền Admin",
    );
    expectAuthError(
        fn() => authenticated(null),
        401,
        "tài khoản chưa đăng nhập",
    );
    expectAuthError(
        fn() => $controller->login([
            "email" => "admin@example.com",
            "password" => "wrong-password",
        ]),
        401,
        "mật khẩu sai",
    );
    expectAuthError(
        fn() => $controller->login([
            "email" => "locked@example.com",
            "password" => "locked-password",
        ]),
        403,
        "tài khoản bị khóa",
    );
    checkAuthPermissions(
        $users->findActiveById(3) === null,
        "Phiên tài khoản bị khóa vẫn được xem là hợp lệ.",
    );
    checkAuthPermissions(
        $controller->logout() === ["ok" => true] &&
            !isset($_SESSION["user_id"]),
        "Đăng xuất không hủy phiên.",
    );
    echo "PASS: Login, active status, session lifecycle and Admin authorization.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
