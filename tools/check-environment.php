<?php
declare(strict_types=1);
// [GD3-45] Kỳ Anh | Kiểm tra môi trường/schema; không tạo bảng, ghi dữ liệu hay in mật khẩu.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
try {
    if (version_compare(PHP_VERSION, '8.2', '<')) throw new RuntimeException('Cần PHP từ 8.2.');
    foreach (['pdo_mysql', 'mbstring', 'json'] as $extension) {
        if (!extension_loaded($extension)) throw new RuntimeException('Thiếu extension: ' . $extension);
    }
    try {$db = App\Core\Database::connection();}
    catch (Throwable $e) {throw new RuntimeException('Chưa kết nối được MySQL. Kiểm tra dịch vụ và app/config.php.');}
    $expected = ['nguoi_dung','danh_muc','san_pham','gio_hang','ma_giam_gia','don_hang','chi_tiet_don_hang','danh_gia','bien_dong_ma'];
    $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if ($missing = array_diff($expected,$tables)) throw new RuntimeException('Thiếu bảng: '.implode(', ',$missing).'. Chạy database/setup.php cho CSDL dự án.');
    foreach (['assets/chillora-logo-original.png','assets/placeholder.svg','shop.js','admin.js','.htaccess'] as $file) {
        if (!is_file(__DIR__.'/../'.$file)) throw new RuntimeException('Thiếu file: '.$file);
    }
    echo "PASS: PHP/extensions, MySQL, 9 bảng gồm ví mã, logo/assets và file chạy XAMPP.\n";
} catch (Throwable $error) {fwrite(STDERR,'FAIL: '.$error->getMessage()."\n");exit(1);}
