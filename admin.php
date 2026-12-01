<?php
// [GD1-ADMIN] Phụ trách: Kỳ Anh | Entry Admin -> AdminController -> layout/template Admin.
require __DIR__ . "/app/bootstrap.php";
(new App\Controllers\AdminController())->index();
