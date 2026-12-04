<?php
// [GD1-ADMIN,T10] Phụ trách: Kỳ Anh | Sidebar dùng chung; admin.js cập nhật mục đang chọn theo data-key.
?>
<aside class="sidebar"><a class="brand" href="admin.php"><img class="brand-image" src="assets/chillora-logo-original.png" alt="Chillora" width="204" height="52"></a><div class="eyebrow">Management studio</div><nav aria-label="Điều hướng quản trị">
<?php foreach ($tabs as [$key, $symbol, $label]): ?>
<button data-act="tab" data-key="<?= self::escape($key) ?>"><?= self::escape(
    $symbol,
) ?> &nbsp; <?= self::escape($label) ?></button>
<?php endforeach; ?>
</nav><div class="sidebar-bottom"><a href="index.php" target="_blank" rel="noopener">↗ Xem cửa hàng</a><button data-act="logout">↪ Đăng xuất</button></div></aside>
