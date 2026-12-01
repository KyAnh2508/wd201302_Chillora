<?php
// [GD1-USER] Phụ trách: Kỳ Anh | Ghép các partial và pageFile được BaseController chọn.
?>
<?php require __DIR__ . "/../partials/head.php"; ?>
<body>
<?php require __DIR__ . "/../partials/header.php"; ?>
<?php require $pageFile; ?>
<?php require __DIR__ . "/../partials/footer.php"; ?>
<?php require __DIR__ . "/../partials/dialogs.php"; ?>
</body></html>
