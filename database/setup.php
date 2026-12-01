<?php
// [GD1-DB] Phụ trách: Kỳ Anh | Tạo schema và seed tối thiểu cho DB cấu hình; bộ demo đủ đơn/đánh giá ở db.json.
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
$pdo->beginTransaction();
try {
    if (!(int) $pdo->query("SELECT COUNT(*) FROM danh_muc")->fetchColumn()) {
        $q = $pdo->prepare("INSERT INTO danh_muc(ten_danh_muc) VALUES(?)");
        foreach (
            [
                "Chiến thuật",
                "Thẻ bài",
                "Hội nhóm",
                "Gia đình",
                "Hợp tác",
                "Bản mở rộng",
            ]
            as $name
        ) {
            $q->execute([$name]);
        }
        $q = $pdo->prepare(
            "INSERT INTO san_pham(id_danh_muc,ten_san_pham,gia_ban,so_nguoi_min,so_nguoi_max,thoi_gian_phut,do_tuoi_min,mo_ta,anh_dai_dien) VALUES(?,?,?,?,?,?,?,?,?)",
        );
        foreach (
            [
                [
                    1,
                    "CATAN",
                    850000,
                    3,
                    4,
                    60,
                    10,
                    "Xây dựng khu định cư, trao đổi tài nguyên và mở rộng vùng đất của bạn.",
                    "assets/catan.webp",
                ],
                [
                    4,
                    "Ticket to Ride",
                    950000,
                    2,
                    5,
                    45,
                    8,
                    "Thu thập thẻ tàu, kết nối các thành phố và xây dựng tuyến đường dài nhất.",
                    "assets/ticket.webp",
                ],
                [
                    3,
                    "Dixit",
                    690000,
                    3,
                    6,
                    30,
                    8,
                    "Khám phá thế giới hình ảnh và kể những câu chuyện đầy trí tưởng tượng.",
                    "assets/dixit.webp",
                ],
                [
                    2,
                    "Codenames",
                    450000,
                    2,
                    8,
                    15,
                    10,
                    "Dùng manh mối thông minh để giúp đội của bạn tìm ra các mật danh.",
                    "assets/codenames.webp",
                ],
                [
                    5,
                    "Pandemic",
                    890000,
                    2,
                    4,
                    45,
                    8,
                    "Cùng đồng đội ngăn chặn dịch bệnh và giải cứu thế giới.",
                    "assets/pandemic.webp",
                ],
            ]
            as $p
        ) {
            $q->execute($p);
        }
    }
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
        "INSERT IGNORE INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot) VALUES(?,?,?,?,?,?,?,?)",
    );
    $q->execute([
        "CHILL10",
        "phan_tram",
        10,
        300000,
        100000,
        "2020-01-01",
        "2036-01-01",
        100,
    ]);
    $q->execute([
        "CHILL50",
        "so_tien",
        50000,
        500000,
        null,
        "2020-01-01",
        "2036-01-01",
        100,
    ]);
    $pdo->commit();
    echo "Chillora MySQL ready: 8 tables, original products, admin account and 2 coupon codes.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
