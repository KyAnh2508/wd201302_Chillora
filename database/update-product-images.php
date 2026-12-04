<?php
declare(strict_types=1);
// [ANH-HD] Kỳ Anh | Đổi ảnh catalog cũ sang link HTTPS, không reset CSDL.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
try {
    $result = App\Support\ProductImages::update(App\Core\Database::connection());
    echo 'Ảnh sản phẩm: ' . json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Không cập nhật được ảnh: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
