<?php
declare(strict_types=1);
// [GD1-DB] Phụ trách: Kỳ Anh | Đọc db.json -> schema.sql -> INSERT theo thứ tự khóa ngoại; chỉ dùng CSDL demo riêng.
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require __DIR__ . "/../app/bootstrap.php";
$options = getopt("", ["database:", "file:"]);
$name = $options["database"] ?? "chillora_demo_du_an_01";
if (
    !is_string($name) ||
    !preg_match('/^chillora_demo_[a-zA-Z0-9_]{1,40}$/D', $name)
) {
    fwrite(
        STDERR,
        "Tên CSDL phải bắt đầu chillora_demo_ (ví dụ chillora_demo_du_an_01).\n",
    );
    exit(1);
}
$tables = [
    "nguoi_dung",
    "danh_muc",
    "san_pham",
    "gio_hang",
    "ma_giam_gia",
    "don_hang",
    "chi_tiet_don_hang",
    "danh_gia",
    "bien_dong_ma",
];
$pdo = null;
$locked = false;
try {
    $source = $options["file"] ?? __DIR__ . "/db.json";
    if (!is_string($source) || !is_file($source)) {
        throw new RuntimeException("Không tìm thấy file JSON.");
    }
    $data = json_decode(
        file_get_contents($source),
        true,
        64,
        JSON_THROW_ON_ERROR,
    );
    if (
        !is_array($data) ||
        array_diff(array_keys($data), ["_meta", ...$tables])
    ) {
        throw new RuntimeException("JSON có bảng không được hỗ trợ.");
    }
    foreach ($tables as $table) {
        if (
            !isset($data[$table]) ||
            !is_array($data[$table]) ||
            !array_is_list($data[$table])
        ) {
            throw new RuntimeException("Thiếu danh sách $table.");
        }
    }
    $config = App\Core\Database::configuration();
    if (
        preg_match("/(?:^|;)dbname=([^;]+)/", $config["dsn"], $m) &&
        $m[1] === $name
    ) {
        throw new RuntimeException(
            "Đây là CSDL ứng dụng đang dùng. Hãy chọn CSDL demo khác.",
        );
    }
    $dsn = preg_replace("/;dbname=[^;]+/", "", $config["dsn"]);
    $pdo = new PDO($dsn, $config["user"], $config["password"], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone='+07:00'");
    $lock = $pdo->prepare("SELECT GET_LOCK(?,5)");
    $lock->execute(["chillora_seed_" . $name]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException("Một lần nhập khác đang chạy.");
    }
    $locked = true;
    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    );
    $pdo->exec("USE `$name`");
    // Không xóa hoặc ghi đè bất kỳ dữ liệu có sẵn nào, kể cả dữ liệu từ lần nhập trước.
    $existing = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($existing, $tables)) {
        throw new RuntimeException("CSDL có bảng khác. Từ chối nhập.");
    }
    foreach ($existing as $table) {
        if (
            (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() >
            0
        ) {
            throw new RuntimeException(
                "CSDL đã có dữ liệu. Chọn tên CSDL demo mới; không tự xóa dữ liệu.",
            );
        }
    }
    $pdo->exec(file_get_contents(__DIR__ . "/schema.sql"));
    App\Support\VoucherSchema::migrate($pdo);
    $pdo->beginTransaction();
    $counts = [];
    foreach ($tables as $table) {
        $columns = $pdo
            ->query("SHOW COLUMNS FROM `$table`")
            ->fetchAll(PDO::FETCH_COLUMN);
        foreach ($data[$table] as $row) {
            if (
                !is_array($row) ||
                count($row) !== count($columns) ||
                array_diff($columns, array_keys($row)) ||
                array_diff(array_keys($row), $columns)
            ) {
                throw new RuntimeException(
                    "Các cột trong $table không khớp schema.sql.",
                );
            }
            foreach ($row as $v) {
                if ($v !== null && !is_scalar($v)) {
                    throw new RuntimeException(
                        "Giá trị phải là chuỗi, số hoặc null.",
                    );
                }
            }
            $sql =
                "INSERT INTO `$table` (`" .
                implode("`,`", $columns) .
                "`) VALUES(" .
                implode(",", array_fill(0, count($columns), "?")) .
                ")";
            $pdo->prepare($sql)->execute(
                array_map(fn($c) => $row[$c], $columns),
            );
        }
        $counts[$table] = count($data[$table]);
    }
    // Kiểm tra tổng đơn mẫu khớp giá chốt, số lượng và tiền giảm.
    $invalid = $pdo
        ->query(
            "SELECT d.id_don_hang FROM don_hang d LEFT JOIN chi_tiet_don_hang c USING(id_don_hang) GROUP BY d.id_don_hang HAVING COUNT(c.id_san_pham)=0 OR MAX(d.tong_tien)<>SUM(c.don_gia*c.so_luong)-MAX(d.tien_giam)",
        )
        ->fetchAll();
    if ($invalid) {
        throw new RuntimeException("Tổng đơn mẫu không khớp chi tiết.");
    }
    $invalid = $pdo
        ->query(
            "SELECT 1 FROM danh_gia g JOIN don_hang d USING(id_don_hang) WHERE d.trang_thai<>'hoan_tat' LIMIT 1",
        )
        ->fetchColumn();
    if ($invalid) {
        throw new RuntimeException("Đánh giá mẫu phải thuộc đơn hoàn tất.");
    }
    $pdo->commit();
    echo "Đã nhập $name: " .
        json_encode($counts, JSON_UNESCAPED_UNICODE) .
        "\nCấu hình DB đang chạy không thay đổi.\n";
} catch (Throwable $e) {
    if ($pdo?->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Không nhập: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if ($locked && $pdo) {
        $q = $pdo->prepare("SELECT RELEASE_LOCK(?)");
        $q->execute(["chillora_seed_" . $name]);
    }
}
