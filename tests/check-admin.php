<?php
declare(strict_types=1);

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit(1);
}

$base = rtrim($argv[1] ?? "http://localhost/Du-an-01", "/");
$checks = [
    ["/admin.php", 200, 'id="admin-shell-template"'],
    ["/api.php?path=%2Fapi%2Fadmin%2Fdata", 401, '"error"'],
    ["/api.php?path=%2Fapi%2Fadmin%2Forders%2F1", 401, '"error"'],
];

try {
    foreach ($checks as [$path, $expectedStatus, $marker]) {
        $context = stream_context_create([
            "http" => ["ignore_errors" => true, "timeout" => 5],
        ]);
        $content = @file_get_contents($base . $path, false, $context);
        preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? "", $status);
        if ($content === false || (int) ($status[1] ?? 0) !== $expectedStatus ||
            !str_contains($content, $marker)) {
            throw new RuntimeException("Kết quả không đúng cho $path, cần HTTP $expectedStatus.");
        }
    }
    echo "PASS: trang Admin và chặn truy cập dữ liệu Admin khi chưa đăng nhập.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "FAIL: " . $error->getMessage() . "\n");
    exit(1);
}
