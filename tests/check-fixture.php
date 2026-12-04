<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
// [GD1-KIEM-TRA] Phụ trách: Kỳ Anh | Chỉ tạo/dọn CSDL tên riêng của lần test, không dùng DB ứng dụng để ghi thử.
require __DIR__ . "/../app/bootstrap.php";
$config = App\Core\Database::configuration();
$pdo = new PDO(
    preg_replace("/;dbname=[^;]+/", "", $config["dsn"]),
    $config["user"],
    $config["password"],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$suffix = date("YmdHis") . "_" . bin2hex(random_bytes(4));
$names = ["chillora_demo_qa_" . $suffix, "chillora_demo_bad_" . $suffix];
$created = [];
$temp = tempnam(sys_get_temp_dir(), "chillora_fixture_");
function verify(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function importFixture(string $db, ?string $file = null): array
{
    $args = [
        PHP_BINARY,
        __DIR__ . "/../database/import-json.php",
        "--database=" . $db,
    ];
    if ($file) {
        $args[] = "--file=" . $file;
    }
    $p = proc_open(
        $args,
        [0 => ["pipe", "r"], 1 => ["pipe", "w"], 2 => ["pipe", "w"]],
        $pipes,
    );
    if (!is_resource($p)) {
        throw new RuntimeException("Không chạy được importer");
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($p), $out];
}
function counts(PDO $p): array
{
    $out = [];
    foreach ($p->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $out[$t] = (int) $p->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    }
    ksort($out);
    return $out;
}
try {
    foreach ($names as $name) {
        $q = $pdo->prepare(
            "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?",
        );
        $q->execute([$name]);
        verify(!$q->fetchColumn(), "Tên test đã tồn tại; từ chối sử dụng");
        $pdo->exec(
            "CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
        );
        $created[] = $name;
    }
    [$code, $out] = importFixture($names[0]);
    verify($code === 0, $out);
    $pdo->exec("USE `{$names[0]}`");
    $before = counts($pdo);
    verify(
        count($before) === 9 && array_sum($before) === 67 && ($before["san_pham"] ?? 0) === 50,
        "Số bảng/dòng fixture sai",
    );
    $fields = 0;
    foreach (array_keys($before) as $t) {
        $fields += $pdo->query("SHOW COLUMNS FROM `$t`")->rowCount();
    }
    verify($fields === 68, "Schema thiếu cấu hình ví mã hoặc bảng biến động");
    $hash = $pdo
        ->query(
            "SELECT mat_khau_hash FROM nguoi_dung WHERE email='khach@chillora.local'",
        )
        ->fetchColumn();
    verify(password_verify("Chillora@2026", $hash), "Mật khẩu mẫu không khớp");
    // Thử nhập lại sau khi có dữ liệu: phải bị từ chối và dữ liệu nguyên vẹn.
    [$code, $out] = importFixture($names[0]);
    verify(
        $code !== 0 && str_contains($out, "đã có dữ liệu"),
        "Importer cho phép ghi đè",
    );
    verify(counts($pdo) === $before, "Importer làm đổi dữ liệu có sẵn");
    $fixture = json_decode(
        file_get_contents(__DIR__ . "/../database/db.json"),
        true,
        64,
        JSON_THROW_ON_ERROR,
    );
    $bad = $fixture;
    $bad["danh_gia"][0]["id_san_pham"] = 2;
    file_put_contents($temp, json_encode($bad));
    [$code, $out] = importFixture($names[1], $temp);
    verify($code !== 0, "FK ghép không bắt đánh giá sai món");
    $pdo->exec("USE `{$names[1]}`");
    verify(array_sum(counts($pdo)) === 0, "Lỗi FK để lại dữ liệu nhập dở");
    $bad = $fixture;
    $bad["don_hang"][0]["tong_tien"] = 1;
    file_put_contents($temp, json_encode($bad));
    [$code, $out] = importFixture($names[1], $temp);
    verify(
        $code !== 0 && str_contains($out, "Tổng đơn"),
        "Không kiểm tra tổng tiền",
    );
    verify(
        array_sum(counts($pdo)) === 0,
        "Lỗi tổng tiền để lại dữ liệu nhập dở",
    );
    [$code, $out] = importFixture("chillora_du_an_01");
    verify($code !== 0, "Tên DB thật không bị chặn");
    echo "PASS: fixture 9 bảng/68 cột, hash mật khẩu, từ chối ghi đè, FK ghép, tổng tiền và rollback; giữ DB ứng dụng.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    $failed = true;
} finally {
    foreach ($created as $name) {
        $pdo->exec("DROP DATABASE `$name`");
    }
    if (is_file($temp)) {
        unlink($temp);
    }
}
if (!empty($failed)) {
    exit(1);
}
