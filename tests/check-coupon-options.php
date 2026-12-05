<?php
declare(strict_types=1);
// [CHON-MA] Kỳ Anh | DB test riêng: điều kiện danh sách phải khớp áp mã thật, không ghi DB ứng dụng.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/Support/api_helpers.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$config = App\Core\Database::configuration();
$db = new PDO(preg_replace('/;dbname=[^;]+/', '', $config['dsn']), $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'chillora_demo_coupons_' . bin2hex(random_bytes(8));
$created = false;
function checkOptions(bool $ok, string $message): void {if (!$ok) throw new RuntimeException($message);}
try {
    $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    $db->exec("USE `$name`");
    $db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    App\Support\VoucherSchema::migrate($db);
    $db->exec("INSERT INTO nguoi_dung(id_nguoi_dung,ho_ten,email,mat_khau_hash) VALUES(1,'QA','coupon@chillora.test','test-only'),(2,'QA2','coupon2@chillora.test','test-only')");
    $insert = $db->prepare('INSERT INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,trang_thai) VALUES(?,?,?,?,?,?,?,?,?)');
    $now = new DateTimeImmutable();
    $past = $now->modify('-1 day')->format('Y-m-d H:i:s');
    $future = $now->modify('+1 day')->format('Y-m-d H:i:s');
    $later = $now->modify('+2 days')->format('Y-m-d H:i:s');
    foreach ([
        ['PERCENT','phan_tram',10,300000,100000,$past,$future,10,'bat'],
        ['FIXED','so_tien',50000,500000,null,$past,$future,null,'bat'],
        ['UPCOMING','so_tien',10000,0,null,$future,$later,null,'bat'],
        ['EXPIRED','so_tien',10000,0,null,'2000-01-01 00:00:00',$past,null,'bat'],
        ['DISABLED','so_tien',10000,0,null,$past,$future,null,'tat'],
        ['USED','so_tien',10000,0,null,$past,$future,1,'bat'],
        ['CANCELLED','so_tien',10000,0,null,$past,$future,1,'bat'],
    ] as $row) $insert->execute($row);
    $db->exec("INSERT INTO don_hang(id_nguoi_dung,id_ma_giam_gia,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tien_giam,tong_tien,trang_thai) VALUES(1,6,'QA-USED','QA','coupon@chillora.test','0900000000','',0,10000,'cho_xac_nhan'),(1,7,'QA-CANCELLED','QA','coupon@chillora.test','0900000000','',0,10000,'da_huy')");
    $usedCoupon = $db->query('SELECT * FROM ma_giam_gia WHERE id_ma_giam_gia=6')->fetch(PDO::FETCH_ASSOC);
    $db->beginTransaction();App\Support\VoucherWallet::balance($db, 1, $usedCoupon);App\Support\VoucherWallet::spend($db, 1, 6, 1);$db->commit();
    $controller = new App\Controllers\CouponController($db);
    $low = array_column(App\Support\AvailableCoupons::forCart($db, 100000, 1)['coupons'], null, 'code');
    checkOptions(count($low) === 5 && !isset($low['EXPIRED']) && !isset($low['DISABLED']), 'Lộ mã đã tắt/hết hạn.');
    checkOptions(!$low['PERCENT']['eligible'] && $low['PERCENT']['reason'] !== '', 'Đơn thấp vẫn chọn được mã.');
    checkOptions(!$low['UPCOMING']['eligible'] && !$low['USED']['eligible'] && $low['USED']['remaining'] === 0, 'Sai thời gian/lượt sử dụng.');
    checkOptions($low['USED']['remaining'] === 0, 'Sai số dư ví.');
    checkOptions($low['CANCELLED']['eligible'] && $low['CANCELLED']['remaining'] === 1, 'Đơn hủy vẫn chiếm lượt.');
    checkOptions($low['FIXED']['remaining'] === 1, 'Giới hạn toàn mã cũ không được thay số dư ví.');
    $high = array_column(App\Support\AvailableCoupons::forCart($db, 2000000, 1)['coupons'], null, 'code');
    checkOptions($high['PERCENT']['discount'] === 100000 && $high['FIXED']['discount'] === 50000, 'Sai mức giảm/tối đa.');
    foreach ($high as $coupon) {
        if ($coupon['eligible']) checkOptions($controller->discount($coupon['code'], 2000000, false, 1)['amount'] === $coupon['discount'], 'Danh sách khác bước áp mã.');
    }
    try {$controller->discount('PERCENT', 100000, false, 1);throw new RuntimeException('API cho áp mã thiếu điều kiện.');} catch (ApiError $expected) {}
    $other = array_column(App\Support\AvailableCoupons::forCart($db, 2000000, 2)['coupons'], null, 'code');
    checkOptions($other['USED']['eligible'] && $other['USED']['remaining'] === 1, 'Tài khoản khác bị trừ lượt chung.');
    checkOptions($controller->discount('USED', 2000000, false, 2)['amount'] === 10000, 'Tài khoản thứ hai không áp được mã riêng.');
    try {$controller->discount('USED', 2000000, false, 1);throw new RuntimeException('Vượt giới hạn tài khoản.');} catch (ApiError $expected) {}
    $order = $db->query("SELECT * FROM don_hang WHERE ma_don_hang='QA-USED'")->fetch(PDO::FETCH_ASSOC);
    $db->beginTransaction();App\Support\VoucherWallet::onStatus($db, $order, 'da_huy');
    $db->exec("UPDATE don_hang SET trang_thai='da_huy' WHERE ma_don_hang='QA-USED'");$db->commit();
    checkOptions($controller->discount('USED', 2000000, false, 1)['amount'] === 10000, 'Hủy đơn không trả lượt về tài khoản.');
    echo "PASS: điều kiện đơn/thời gian/lượt, ẩn mã tắt/hết hạn, bỏ lượt đơn hủy, giới hạn giảm và áp mã thật khớp danh sách.\n";
} finally {
    if ($created) $db->exec("DROP DATABASE `$name`");
}
