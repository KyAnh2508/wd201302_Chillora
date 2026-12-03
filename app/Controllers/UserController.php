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
            $passwordBytes = strlen($pw);
            if ($passwordBytes < 8 || $passwordBytes > 72 || str_contains($pw, "\0")) {
                fail("Mật khẩu phải dài từ 8 đến 72 byte và không chứa ký tự null.");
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
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int) $a["id_nguoi_dung"];
        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        respond(["user" => publicUser($a)]);
    }
}
