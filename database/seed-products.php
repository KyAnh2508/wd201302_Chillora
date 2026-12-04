<?php
declare(strict_types=1);
// [DATA-50] Kỳ Anh | Chỉ thêm sản phẩm còn thiếu tới tổng 50, không reset dữ liệu web đang dùng.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
try {
    $result = App\Support\DemoCatalog::seed(App\Core\Database::connection());
    echo 'Catalog: ' . json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Không bổ sung được catalog: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
