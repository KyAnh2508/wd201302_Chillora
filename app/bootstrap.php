<?php
declare(strict_types=1);
// [GD1-LAYOUT] Phụ trách: Kỳ Anh | Khởi động MVC; Core, Models, Controllers dùng chung autoloader này.
spl_autoload_register(static function (string $class): void {
    $prefix = "App\\";
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    if (!preg_match('/^[A-Za-z0-9_\\\\]+$/', $relative)) {
        return;
    }
    $file = __DIR__ . "/" . str_replace("\\", "/", $relative) . ".php";
    if (is_file($file)) {
        require_once $file;
    }
});
date_default_timezone_set("Asia/Ho_Chi_Minh");
