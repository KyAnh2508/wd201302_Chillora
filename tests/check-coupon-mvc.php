<?php
declare(strict_types=1);
// [COUPON-MVC] Tuấn Kiệt: kiểm thử CRUD gốc; Kỳ Anh: cập nhật hợp đồng ví trên MySQL, DB tên riêng.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/Support/api_helpers.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$config=App\Core\Database::configuration();
$db=new PDO(preg_replace('/;dbname=[^;]+/','',$config['dsn']),$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$name='chillora_demo_couponmvc_'.bin2hex(random_bytes(8));$created=false;
function couponMvcCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function couponMvcError(callable $action,int $status):void{try{$action();}catch(ApiError $error){couponMvcCheck($error->status===$status,'Sai trạng thái lỗi.');return;}throw new RuntimeException('Thiếu lỗi mong đợi.');}
try {
    $db->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");$created=true;$db->exec("USE `$name`");
    $db->exec(file_get_contents(__DIR__.'/../database/schema.sql'));App\Support\VoucherSchema::migrate($db);
    $db->exec("INSERT INTO nguoi_dung(id_nguoi_dung,ho_ten,email,mat_khau_hash) VALUES(1,'QA','couponmvc@chillora.test','test-only')");
    $controller=new App\Controllers\CouponController($db);$model=new App\Models\CouponModel($db);
    $rule=['code'=>'MVC','type'=>'percent','value'=>10,'min'=>300000,'max'=>100000,'initial'=>2,'earn_min'=>500000,'earn_qty'=>1,'active'=>1,'start'=>'2020-01-01T00:00','end'=>'2036-01-01T00:00'];
    $controller->save($rule,false);$saved=$model->list()[0];$id=$saved['id'];
    couponMvcCheck($saved['initial']===2&&$saved['earn_min']===500000&&$saved['earn_qty']===1,'Không lưu đủ cấu hình ví.');
    couponMvcCheck($controller->discount(' mvc ',2000000)['amount']===100000,'Sai phần trăm/giảm tối đa.');
    $row=$model->findById($id);couponMvcCheck(App\Support\VoucherWallet::balance($db,1,$row)===2,'Sai lượt cấp ban đầu.');
    couponMvcError(fn()=>$controller->save([...$rule,'id'=>$id,'code'=>'RENAMED'],true),400);
    couponMvcError(fn()=>$controller->delete($id),409);
    couponMvcCheck(!$db->inTransaction(),'Lỗi save/delete không rollback.');
    $controller->save([...$rule,'id'=>$id,'initial'=>9,'earn_min'=>600000,'earn_qty'=>2],true);
    couponMvcCheck(App\Support\VoucherWallet::balance($db,1,$model->findById($id))===2,'Sửa chính sách tự cấp lại ví.');
    $updated=$model->list()[0];couponMvcCheck($updated['earn_min']===600000&&$updated['earn_qty']===2,'Không cập nhật được điều kiện nhận thêm.');
    foreach([['initial'=>-1],['earn_qty'=>0],['value'=>101],['start'=>'2036-01-01T00:00','end'=>'2020-01-01T00:00']] as $bad)couponMvcError(fn()=>$controller->save([...$rule,...$bad],false),400);
    try{$controller->save($rule,false);throw new RuntimeException('Không chặn mã trùng.');}catch(PDOException $expected){}
    couponMvcCheck(!$db->inTransaction()&&count($model->list())===1,'Mã trùng không rollback.');
    $controller->save([...$rule,'code'=>'UNCLAIMED','initial'=>0],false);$unused=$model->findByCode('UNCLAIMED');$controller->delete((int)$unused['id_ma_giam_gia']);
    couponMvcError(fn()=>$controller->delete((int)$unused['id_ma_giam_gia']),404);
    echo "PASS: Coupon MVC lưu/sửa điều kiện ví, kiểm tra đầu vào/giảm tối đa, bảo vệ mã đã phát, không cấp lại lượt và rollback CRUD.\n";
}finally{if($created)$db->exec("DROP DATABASE `$name`");}
