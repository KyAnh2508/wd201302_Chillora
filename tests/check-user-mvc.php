<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkUserMvc(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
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
            id_nguoi_dung INTEGER PRIMARY KEY AUTOINCREMENT,
            ho_ten TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            mat_khau_hash TEXT NOT NULL,
            so_dien_thoai TEXT NOT NULL DEFAULT '',
            vai_tro TEXT NOT NULL DEFAULT 'khach_hang',
            trang_thai TEXT NOT NULL DEFAULT 'hoat_dong',
            ngay_tao TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
    );
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION["csrf"] = bin2hex(random_bytes(24));

    $controller = new App\Controllers\UserController($db);
    $registered = $controller->register([
        "name" => "Test User",
        "email" => "TEST@example.com",
        "password" => "test-password",
    ]);
    $user = $registered["user"];
    checkUserMvc(
        $user["email"] === "test@example.com" &&
            !isset($user["mat_khau_hash"]),
        "Thông tin đăng ký trả về không đúng.",
    );

    $model = new App\Models\UserModel($db);
    checkUserMvc(
        count($controller->customers()) === 1 &&
            $model->findActiveById($user["id"]) !== null,
        "Không tìm thấy người dùng vừa tạo.",
    );

    try {
        $controller->login([
            "email" => "test@example.com",
            "password" => "wrong-password",
        ]);
        checkUserMvc(false, "Đăng nhập sai mật khẩu nhưng không bị từ chối.");
    } catch (ApiError $e) {
        checkUserMvc($e->status === 401, "Sai mã trạng thái đăng nhập.");
    }

    $controller->setCustomerActive($user["id"], ["active" => 0]);
    checkUserMvc(
        $model->findActiveById($user["id"]) === null &&
            $controller->customers()[0]["active"] === 0,
        "Khóa tài khoản không có hiệu lực.",
    );
    try {
        $controller->login([
            "email" => "test@example.com",
            "password" => "test-password",
        ]);
        checkUserMvc(false, "Tài khoản bị khóa nhưng vẫn đăng nhập được.");
    } catch (ApiError $e) {
        checkUserMvc($e->status === 403, "Sai mã trạng thái tài khoản khóa.");
    }

    $controller->setCustomerActive($user["id"], ["active" => 1]);
    checkUserMvc(
        $controller->login([
            "email" => "test@example.com",
            "password" => "test-password",
        ])["user"]["id"] === $user["id"],
        "Không đăng nhập lại được sau khi mở khóa.",
    );
    checkUserMvc(
        $controller->logout() === ["ok" => true] &&
            !isset($_SESSION["user_id"]),
        "Đăng xuất không xóa phiên đăng nhập.",
    );
    echo "PASS: User registration, login, account status, customer listing, session lookup and logout.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
