<?php
// [GD1-ADMIN] Phụ trách: Kỳ Anh | Layout Admin chung, script nạp sau các template PHP.
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= self::escape(
    $title,
) ?></title><link rel="stylesheet" href="style.css"><script defer src="api-client.js"></script><script defer src="admin.js"></script></head><body class="admin-body">
<?php require $pageFile; ?>
<?php require __DIR__ . "/../partials/dialogs.php"; ?>
</body></html>
