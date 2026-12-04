<?php
declare(strict_types=1);
// [VI-MA] Kỳ Anh | Nâng cấp cấu trúc DB cũ, kiểm tra không đổi tài khoản/đơn/mã lịch sử.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__ . '/../app/bootstrap.php';
$config=App\Core\Database::configuration();
$db=new PDO(preg_replace('/;dbname=[^;]+/','',$config['dsn']),$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$name='chillora_demo_migrate_'.bin2hex(random_bytes(8));$created=false;
function walletMigrationCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
try {
    $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");$created=true;$db->exec("USE `$name`");
    $db->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
    $db->exec('ALTER TABLE ma_giam_gia DROP COLUMN luot_ban_dau,DROP COLUMN nguong_nhan,DROP COLUMN luot_thuong');
    $db->exec("INSERT INTO nguoi_dung(id_nguoi_dung,ho_ten,email,mat_khau_hash) VALUES(7,'Giữ nguyên','migration@chillora.test','test-only')");
    $db->exec("INSERT INTO ma_giam_gia(id_ma_giam_gia,ma_code,loai_giam,gia_tri,don_toi_thieu,bat_dau,ket_thuc,gioi_han_luot) VALUES(8,'OLD100','phan_tram',10,0,'2020-01-01','2036-01-01',100)");
    $db->exec("INSERT INTO don_hang(id_nguoi_dung,id_ma_giam_gia,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tien_giam,tong_tien,trang_thai) VALUES(7,8,'OLD-ORDER','Giữ nguyên','migration@chillora.test','0900000000','Đơn lịch sử',100000,900000,'hoan_tat')");
    $before=[];foreach(['nguoi_dung','ma_giam_gia','don_hang'] as $table)$before[$table]=$db->query('SELECT * FROM '.$table)->fetchAll();
    App\Support\VoucherSchema::migrate($db);App\Support\VoucherSchema::migrate($db);
    foreach($before as $table=>$rows){$columns=implode(',',array_keys($rows[0]));walletMigrationCheck($db->query("SELECT $columns FROM $table")->fetchAll()===$rows,'Migration đổi dữ liệu cũ: '.$table);}
    walletMigrationCheck((int)$db->query('SELECT COUNT(*) FROM bien_dong_ma')->fetchColumn()===0,'Tự thưởng hồi tố đơn cũ.');
    $coupon=$db->query('SELECT * FROM ma_giam_gia WHERE id_ma_giam_gia=8')->fetch();
    walletMigrationCheck(App\Support\VoucherWallet::balance($db,7,$coupon)===1,'Số 100 cũ không được thành 100 mã trong ví.');
    $coupon['luot_ban_dau']=99;walletMigrationCheck(App\Support\VoucherWallet::balance($db,7,$coupon)===1,'Cấp lại lượt ban đầu.');
    echo "PASS: nâng cấp DB cũ/lặp an toàn; giữ đơn/tài khoản/mã; không thưởng hồi tố; ví khởi tạo 1 lần, không dùng trần 100 cũ.\n";
}finally{if($created)$db->exec("DROP DATABASE `$name`");}
