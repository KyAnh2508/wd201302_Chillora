<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
require __DIR__ . "/../app/Support/api_helpers.php";

function checkCouponMvc(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function expectCouponError(callable $run, int $status, string $message): void
{
    try {
        $run();
    } catch (ApiError $e) {
        checkCouponMvc(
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
        "CREATE TABLE ma_giam_gia (
            id_ma_giam_gia INTEGER PRIMARY KEY AUTOINCREMENT,
            ma_code TEXT NOT NULL UNIQUE,
            loai_giam TEXT NOT NULL,
            gia_tri INTEGER NOT NULL,
            don_toi_thieu INTEGER NOT NULL DEFAULT 0,
            giam_toi_da INTEGER NULL,
            bat_dau TEXT NOT NULL,
            ket_thuc TEXT NOT NULL,
            gioi_han_luot INTEGER NULL,
            trang_thai TEXT NOT NULL
        )",
    );
    $db->exec(
        "CREATE TABLE don_hang (
            id_don_hang INTEGER PRIMARY KEY AUTOINCREMENT,
            id_ma_giam_gia INTEGER NULL,
            trang_thai TEXT NOT NULL
        )",
    );

    $now = time();
    $start = date("Y-m-d H:i:s", $now - 86400);
    $end = date("Y-m-d H:i:s", $now + 86400);
    $seed = $db->prepare(
        "INSERT INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,trang_thai) VALUES(?,?,?,?,?,?,?,?,?)",
    );
    $seed->execute(["PERCENT", "phan_tram", 10, 1000, 5000, $start, $end, null, "bat"]);
    $percentId = (int) $db->lastInsertId();
    $seed->execute(["FIXED", "so_tien", 20000, 0, null, $start, $end, null, "bat"]);
    $fixedId = (int) $db->lastInsertId();
    $seed->execute(["LIMITED", "so_tien", 5000, 0, null, $start, $end, 1, "bat"]);
    $limitedId = (int) $db->lastInsertId();
    $seed->execute(["OFF", "so_tien", 5000, 0, null, $start, $end, null, "tat"]);
    $seed->execute([
        "EXPIRED",
        "so_tien",
        5000,
        0,
        null,
        date("Y-m-d H:i:s", $now - 172800),
        date("Y-m-d H:i:s", $now - 86400),
        null,
        "bat",
    ]);
    $seed->execute([
        "SCHEDULED",
        "so_tien",
        5000,
        0,
        null,
        date("Y-m-d H:i:s", $now + 86400),
        date("Y-m-d H:i:s", $now + 172800),
        null,
        "bat",
    ]);
    $controller = new App\Controllers\CouponController($db);
    $model = new App\Models\CouponModel($db);

    $percent = $controller->discount(" percent ", 100000);
    checkCouponMvc(
        $percent["id"] === $percentId &&
            $percent["code"] === "PERCENT" &&
            $percent["amount"] === 5000,
        "Không áp dụng đúng phần trăm và mức giảm tối đa.",
    );
    $db->beginTransaction();
    $fixed = $controller->discount("FIXED", 10000, true);
    $db->commit();
    checkCouponMvc(
        $fixed["amount"] === 10000,
        "Mức giảm cố định không được chặn ở tổng đơn.",
    );
    expectCouponError(
        fn() => $controller->discount("PERCENT", 999),
        400,
        "đơn dưới mức tối thiểu",
    );
    expectCouponError(
        fn() => $controller->discount("OFF", 10000),
        400,
        "mã đã tắt",
    );
    expectCouponError(
        fn() => $controller->discount("EXPIRED", 10000),
        400,
        "mã hết hạn",
    );
    expectCouponError(
        fn() => $controller->discount("SCHEDULED", 10000),
        400,
        "mã chưa đến thời gian sử dụng",
    );

    $order = $db->prepare(
        "INSERT INTO don_hang(id_ma_giam_gia,trang_thai) VALUES(?,?)",
    );
    $order->execute([$limitedId, "da_huy"]);
    checkCouponMvc(
        $controller->discount("LIMITED", 10000)["amount"] === 5000,
        "Đơn đã hủy vẫn bị tính vào lượt sử dụng.",
    );
    $order->execute([$limitedId, "cho_xac_nhan"]);
    expectCouponError(
        fn() => $controller->discount("LIMITED", 10000),
        400,
        "đã hết lượt",
    );

    $newCoupon = [
        "code" => "NEW_10",
        "type" => "percent",
        "value" => 10,
        "min" => 0,
        "max" => 0,
        "limit" => 0,
        "start" => date("Y-m-d\\TH:i", $now - 3600),
        "end" => date("Y-m-d\\TH:i", $now + 86400),
        "active" => 1,
    ];
    checkCouponMvc(
        $controller->save($newCoupon, false) === ["ok" => true],
        "Không tạo được mã giảm giá.",
    );
    $created = $model->findByCode("NEW_10");
    checkCouponMvc($created !== null, "Mã mới không được lưu.");
    $createdId = (int) $created["id_ma_giam_gia"];
    $newCoupon["id"] = $createdId;
    $newCoupon["code"] = "RENAMED";
    $controller->save($newCoupon, true);
    checkCouponMvc(
        $model->findByCode("RENAMED") !== null,
        "Không cập nhật được mã chưa sử dụng.",
    );

    $order->execute([$createdId, "cho_xac_nhan"]);
    $newCoupon["code"] = "CHANGED";
    expectCouponError(
        fn() => $controller->save($newCoupon, true),
        400,
        "không đổi tên mã đã dùng",
    );
    checkCouponMvc(
        !$db->inTransaction() && $model->findByCode("RENAMED") !== null,
        "Giao dịch cập nhật lỗi chưa được hoàn tác.",
    );

    $listed = [];
    foreach ($controller->coupons() as $coupon) {
        $listed[$coupon["code"]] = $coupon;
    }
    checkCouponMvc(
        $listed["OFF"]["type"] === "fixed" &&
            $listed["OFF"]["active"] === 0 &&
            $listed["LIMITED"]["used"] === 1 &&
            $listed["LIMITED"]["ever_used"] === 2,
        "Contract danh sách mã Admin không đúng.",
    );
    expectCouponError(
        fn() => $controller->delete($limitedId),
        409,
        "không xóa mã đã gắn với đơn hàng",
    );
    expectCouponError(
        fn() => $controller->delete(999999),
        404,
        "xóa mã không tồn tại",
    );
    $deleteCoupon = $newCoupon;
    $deleteCoupon["code"] = "DELETE_ME";
    $controller->save($deleteCoupon, false);
    $deleteId = (int) $model->findByCode("DELETE_ME")["id_ma_giam_gia"];
    $controller->delete($deleteId);
    checkCouponMvc(
        $model->findById($deleteId) === null,
        "Không xóa được mã chưa dùng.",
    );
    echo "PASS: Coupon discount rules, usage limits, Admin CRUD and rollback.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
