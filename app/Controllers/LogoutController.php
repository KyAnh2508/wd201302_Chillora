<?php
declare(strict_types=1);
namespace App\Controllers;

final class LogoutController
{
    public function __invoke(): never
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            session_destroy();
            fail("Không thể khởi tạo phiên mới.", 500);
        }

        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        respond(["ok" => true]);
    }
}
