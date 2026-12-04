<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkUserManagement(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectUserManagementError(
    callable $run,
    int $status,
    string $message,
): void {
    try {
        $run();
    } catch (ApiError $e) {
        checkUserManagement(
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
            so_dien_thoai TEXT NOT NULL DEFAULT '',
            vai_tro TEXT NOT NULL,
            trang_thai TEXT NOT NULL,
            ngay_tao TEXT NOT NULL
        )",
    );
    $db->exec(
        "INSERT INTO nguoi_dung VALUES
            (1,'Admin','admin@example.com','','quan_tri','hoat_dong','2026-01-01 10:00:00'),
            (2,'Khách hàng','user@example.com','0900000000','khach_hang','hoat_dong','2026-02-02 12:30:00'),
            (3,'Tài khoản khóa','locked@example.com','','khach_hang','khoa','2026-03-03 14:45:00')",
    );

    $controller = new App\Controllers\UserController($db);
    $model = new App\Models\UserModel($db);
    $customers = $controller->customers();
    checkUserManagement(
        count($customers) === 2 &&
            $customers[0]["id"] === 3 &&
            $customers[1]["phone"] === "0900000000" &&
            $customers[1]["created"] === "2026-02-02T12:30:00" &&
            $customers[1]["active"] === 1,
        "Danh sách khách hàng không đúng hoặc lẫn tài khoản Admin.",
    );

    checkUserManagement(
        $controller->setCustomerActive(2, ["active" => 0]) === ["ok" => true] &&
            $controller->customers()[1]["active"] === 0 &&
            $model->findActiveById(2) === null,
        "Không khóa được tài khoản.",
    );
    checkUserManagement(
        $controller->setCustomerActive(2, ["active" => 1]) === ["ok" => true] &&
            $controller->customers()[1]["active"] === 1 &&
            $model->findActiveById(2) !== null,
        "Không mở khóa được tài khoản.",
    );
    expectUserManagementError(
        fn() => $controller->setCustomerActive(1, ["active" => 0]),
        404,
        "không được khóa tài khoản Admin qua route khách hàng",
    );
    expectUserManagementError(
        fn() => $controller->setCustomerActive(999, ["active" => 0]),
        404,
        "tài khoản không tồn tại",
    );
    expectUserManagementError(
        fn() => $controller->setCustomerActive(2, ["active" => 2]),
        400,
        "trạng thái ngoài phạm vi",
    );
    echo "PASS: Customer list/details fields, lock/unlock and invalid-account guards.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
