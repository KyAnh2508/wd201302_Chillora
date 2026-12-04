<?php
// [GD1-DB] Phụ trách: Kỳ Anh | Tạo schema và seed 50 sản phẩm cho DB cấu hình; bộ demo đủ đơn/đánh giá ở db.json.
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
$config = App\Core\Database::configuration();
if (
    !preg_match(
        '/(?:^|;)dbname=([a-zA-Z0-9_]+)(?:;|$)/',
        $config["dsn"],
        $match,
    )
) {
    throw new RuntimeException("Tên DB trong cấu hình không hợp lệ.");
}
$databaseName = $match[1];
$pdo = new PDO(
    preg_replace("/;dbname=[^;]+/", "", $config["dsn"]),
    $config["user"],
    $config["password"],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$pdo->exec(
    "CREATE DATABASE IF NOT EXISTS `$databaseName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
);
$pdo->exec("USE `$databaseName`");
$pdo->exec(file_get_contents(__DIR__ . "/schema.sql"));
App\Support\VoucherSchema::migrate($pdo);
$catalog = App\Support\DemoCatalog::seed($pdo);
$pdo->beginTransaction();
try {
    $q = $pdo->prepare("SELECT id_nguoi_dung FROM nguoi_dung WHERE email=?");
    $q->execute(["admin@chillora.local"]);
    if (!$q->fetchColumn()) {
        $pdo->prepare(
            "INSERT INTO nguoi_dung(ho_ten,email,mat_khau_hash,vai_tro) VALUES(?,?,?,?)",
        )->execute([
            "Quản trị viên",
            "admin@chillora.local",
            password_hash("Chillora@2026", PASSWORD_DEFAULT),
            "quan_tri",
        ]);
    }
    $q = $pdo->prepare(
        "INSERT IGNORE INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,luot_ban_dau,nguong_nhan,luot_thuong) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
    );
    $q->execute([
        "CHILL10",
        "phan_tram",
        10,
        300000,
        100000,
        "2020-01-01",
        "2036-01-01",
        null, 1, 500000, 1,
    ]);
    $q->execute([
        "CHILL50",
        "so_tien",
        50000,
        500000,
        null,
        "2020-01-01",
        "2036-01-01",
        null, 1, null, 1,
    ]);
    $pdo->commit();
    echo "Chillora MySQL ready: 9 tables, {$catalog['total']} products, admin account and 2 coupon codes.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
