<?php
declare(strict_types=1);
// [VI-MA] Kỳ Anh | Nâng cấp DB đang dùng trước khi chạy tính năng ví mã.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
try {
    App\Support\VoucherSchema::migrate(App\Core\Database::connection());
    echo "Đã bổ sung ví mã và cấu hình thưởng. Dữ liệu đơn/tài khoản giữ nguyên.\n";
} catch (Throwable $error) {fwrite(STDERR, $error->getMessage() . PHP_EOL);exit(1);}
