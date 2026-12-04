<?php
declare(strict_types=1);
// [DATA-50] Kỳ Anh | Test CSDL tên riêng, kiểm tra seed không nhân bản hoặc ghi đè dữ liệu sẵn có.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
$config = App\Core\Database::configuration();
$pdo = new PDO(preg_replace('/;dbname=[^;]+/', '', $config['dsn']), $config['user'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$name = 'chillora_demo_catalog_' . bin2hex(random_bytes(8));
$created = false;
function ensureCatalog(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
try {
    $exists = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME=?');
    $exists->execute([$name]);
    ensureCatalog($exists->fetchColumn() === false, 'Tên DB test đã tồn tại.');
    $pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $pdo->exec("USE `$name`");
    $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    $pdo->exec("INSERT INTO danh_muc(id_danh_muc,ten_danh_muc) VALUES(70,'Chiến thuật')");
    $pdo->exec("INSERT INTO san_pham(id_san_pham,id_danh_muc,ten_san_pham,mo_ta,gia_ban,anh_dai_dien,so_nguoi_min,so_nguoi_max,do_tuoi_min,thoi_gian_phut) VALUES(200,70,'CATAN','Giữ mô tả tùy chỉnh',123456,'assets/catan.webp',3,4,10,60)");
    $pdo->exec("INSERT INTO nguoi_dung(id_nguoi_dung,ho_ten,email,mat_khau_hash) VALUES(1,'Test riêng','catalog@chillora.test','test-only')");
    $pdo->exec("INSERT INTO don_hang(id_don_hang,id_nguoi_dung,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tien_giam,tong_tien) VALUES(1,1,'QA-CATALOG','Test riêng','catalog@chillora.test','0900000000','Giữ đơn đã có',0,123456)");
    $pdo->exec("INSERT INTO chi_tiet_don_hang VALUES(1,200,'CATAN',123456,1)");
    $beforeProduct = $pdo->query('SELECT * FROM san_pham WHERE id_san_pham=200')->fetch();
    $beforeOrder = $pdo->query('SELECT * FROM don_hang WHERE id_don_hang=1')->fetch();
    $first = App\Support\DemoCatalog::seed($pdo);
    ensureCatalog($first === ['before'=>1,'added'=>49,'total'=>50], 'Seed chưa bổ sung đúng tới 50.');
    ensureCatalog($pdo->query('SELECT * FROM san_pham WHERE id_san_pham=200')->fetch() === $beforeProduct, 'Seed ghi đè sản phẩm đã có.');
    ensureCatalog($pdo->query('SELECT * FROM don_hang WHERE id_don_hang=1')->fetch() === $beforeOrder, 'Seed làm đổi đơn đã có.');
    ensureCatalog((int) $pdo->query("SELECT id_danh_muc FROM san_pham WHERE ten_san_pham='Carcassonne'")->fetchColumn() === 70, 'Seed phụ thuộc ID danh mục cố định.');
    ensureCatalog((int) $pdo->query("SELECT COUNT(*) FROM san_pham s JOIN danh_muc d USING(id_danh_muc) WHERE d.ten_danh_muc='Bản mở rộng'")->fetchColumn() === 9, 'Thiếu 9 bản mở rộng.');
    $snapshot = $pdo->query('SELECT * FROM san_pham ORDER BY id_san_pham')->fetchAll();
    $again = App\Support\DemoCatalog::seed($pdo);
    ensureCatalog($again['added'] === 0 && $again['total'] === 50, 'Chạy lại seed sinh trùng.');
    ensureCatalog($pdo->query('SELECT * FROM san_pham ORDER BY id_san_pham')->fetchAll() === $snapshot, 'Chạy lại làm đổi sản phẩm.');
    $images = json_decode(file_get_contents(__DIR__ . '/../database/product-images.json'), true, 64, JSON_THROW_ON_ERROR)['products'];
    $restoreImage = $pdo->prepare('UPDATE san_pham SET anh_dai_dien=? WHERE ten_san_pham=?');
    foreach ($images as $image) $restoreImage->execute([$image['previous_image'], $image['ten_san_pham']]);
    $pdo->exec("UPDATE san_pham SET anh_dai_dien='assets/uploads/custom-uno.webp' WHERE ten_san_pham='UNO'");
    $beforeImages = $pdo->query('SELECT * FROM san_pham ORDER BY id_san_pham')->fetchAll();
    ensureCatalog(App\Support\ProductImages::update($pdo)['updated'] === 49, 'Chưa đổi đủ ảnh mẫu hoặc ghi đè ảnh riêng.');
    $afterImages = $pdo->query('SELECT * FROM san_pham ORDER BY id_san_pham')->fetchAll();
    foreach ($afterImages as $index => $product) {
        $beforeImage = $beforeImages[$index];
        unset($beforeImage['anh_dai_dien'], $product['anh_dai_dien']);
        ensureCatalog($product === $beforeImage, 'Đổi ảnh làm thay đổi dữ liệu khác.');
    }
    ensureCatalog($pdo->query("SELECT anh_dai_dien FROM san_pham WHERE ten_san_pham='UNO'")->fetchColumn() === 'assets/uploads/custom-uno.webp', 'Ghi đè ảnh do Admin tự sửa.');
    ensureCatalog($pdo->query('SELECT anh_dai_dien FROM san_pham WHERE id_san_pham=200')->fetchColumn() === $images[0]['url'], 'Đổi ảnh phụ thuộc ID cố định.');
    ensureCatalog(App\Support\ProductImages::update($pdo)['updated'] === 0, 'Chạy lại đổi ảnh không ổn định.');
    ensureCatalog($pdo->query('SELECT * FROM don_hang WHERE id_don_hang=1')->fetch() === $beforeOrder, 'Đổi ảnh làm thay đổi đơn hàng.');
    echo "PASS: 50 sản phẩm, 9 mở rộng; seed/đổi ảnh lặp an toàn; giữ giá/mô tả/ID/đơn cũ/ảnh Admin tự sửa; ánh xạ theo tên.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . PHP_EOL);
    $failed = true;
} finally {
    if ($created) $pdo->exec("DROP DATABASE `$name`");
}
if (!empty($failed)) exit(1);
