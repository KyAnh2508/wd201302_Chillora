<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\UserModel;

final class UserController
{
    public function __construct(private ?\PDO $db = null) {}

    public function current(?array $user): array
    {
        return ["user" => publicUser($user)];
    }

    public function register(array $body): array
    {
        $email = $this->email($body);
        $password = text($body, "password", 128);
        if (strlen($password) < 8) {
            fail("Mật khẩu cần ít nhất 8 ký tự.");
        }

        (new UserModel($this->db))->createCustomer(
            text($body, "name", 100),
            $email,
            $password,
        );

        return $this->signIn($email, $password);
    }

    public function login(array $body): array
    {
        return $this->signIn(
            $this->email($body),
            text($body, "password", 128),
        );
    }

    public function logout(): array
    {
        unset($_SESSION["user_id"]);
        session_regenerate_id(true);
        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        return ["ok" => true];
    }

    public function customers(): array
    {
        return (new UserModel($this->db))->customers();
    }

    public function setCustomerActive(int $id, array $body): array
    {
        $active = num($body, "active", 0, 1) === 1;
        (new UserModel($this->db))->setCustomerActive($id, $active);
        return ["ok" => true];
    }

    private function email(array $body): string
    {
        $email = strtolower(text($body, "email", 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail("Email không hợp lệ.");
        }
        return $email;
    }

    private function signIn(string $email, string $password): array
    {
        $user = (new UserModel($this->db))->findByEmail($email);
        if (!$user || !password_verify($password, $user["mat_khau_hash"])) {
            fail("Email hoặc mật khẩu không đúng.", 401);
        }
        if ($user["trang_thai"] !== "hoat_dong") {
            fail("Tài khoản đã bị khóa.", 403);
        }

        session_regenerate_id(true);
        $_SESSION["user_id"] = (int) $user["id_nguoi_dung"];
        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        return ["user" => publicUser($user)];
    }
}
