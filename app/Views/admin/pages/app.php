<?php
// [GD1-ADMIN,T10] Phụ trách: Kỳ Anh | Template PHP để admin.js dùng lại khi dựng shell sau đăng nhập.
?>
<div id="root"><div class="admin-login view-state" role="status">Đang tải trang quản trị…</div></div>
<noscript><p class="container page">Vui lòng bật JavaScript để sử dụng trang quản trị.</p></noscript>
<template id="admin-shell-template" data-tabs="<?= self::escape(
    json_encode($tabs, JSON_UNESCAPED_UNICODE),
) ?>">
<div class="admin-shell">
<?php require __DIR__ . "/../partials/sidebar.php"; ?>
<main class="admin-main">
<?php require __DIR__ . "/../partials/topbar.php"; ?>
<div class="admin-content" id="content"></div>
</main></div>
</template>
