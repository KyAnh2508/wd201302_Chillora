<?php
// [GD1-USER] Phụ trách: Kỳ Anh | Meta/CSS/script dùng chung của layout User.
// [SHOP-9] Kỳ Anh: đổi URL theo nội dung asset để trình duyệt không ghép JS mới với CSS cũ.
$assetUrl = static function (string $file): string {
    $version = substr(hash_file("sha256", dirname(__DIR__, 4) . "/" . $file), 0, 12);
    return $file . "?v=" . $version;
};
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= self::escape(
    $title,
) ?></title><meta name="description" content="Cửa hàng board game dành cho những khoảnh khắc cùng nhau."><link rel="stylesheet" href="<?= $assetUrl("style.css") ?>"><script defer src="<?= $assetUrl("api-client.js") ?>"></script><script defer src="<?= $assetUrl("shop.js") ?>"></script></head>
