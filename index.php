<?php
// [GD1-USER] Phụ trách: Kỳ Anh | Entry User -> bootstrap -> ShopController -> layout User.
require __DIR__ . "/app/bootstrap.php";
(new App\Controllers\ShopController())->index();
