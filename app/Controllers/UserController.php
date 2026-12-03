<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;

final class UserController
{
    public function __construct(private UserModel $users)
    {
    }

    public function authenticate(array $body, bool $register): never
    {
        $email = strtolower(text($body, "email", 254));
        $pw = text($body, "password", 128);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail("Email không hợp lệ.");
        }
        if ($register) {
            if (strlen($pw) < 8) {
                fail("Mật khẩu cần ít nhất 8 ký tự.");
            }
            $this->users->create(
                text($body, "name", 100),
                $email,
                password_hash($pw, PASSWORD_DEFAULT),
            );
        }
        $a = $this->users->byEmail($email);
        if (!$a || !password_verify($pw, $a["mat_khau_hash"])) {
            fail("Email hoặc mật khẩu không đúng.", 401);
        }
        if ($a["trang_thai"] !== "hoat_dong") {
            fail("Tài khoản đã bị khóa.", 403);
        }
        if (!session_regenerate_id(true)) {
            fail("Không thể mở phiên đăng nhập mới.", 500);
        }
        $_SESSION["user_id"] = (int) $a["id_nguoi_dung"];
        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        respond(["user" => publicUser($a)]);
    }
}
