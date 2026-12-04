<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Models\UserModel;

final class UserController
{
    public function __construct(private ?\PDO $db = null) {}

    public function register(array $body): array
    {
        $name = \text($body, "name", 100);
        $email = strtolower(\text($body, "email", 254));
        $password = \text($body, "password", 128);
        $this->validateEmail($email);
        if (strlen($password) < 8) {
            \fail("Mật khẩu cần ít nhất 8 ký tự.");
        }
        return $this->startSession(
            (new UserModel($this->db))->create($name, $email, $password),
        );
    }

    public function login(array $body): array
    {
        $email = strtolower(\text($body, "email", 254));
        $password = \text($body, "password", 128);
        $this->validateEmail($email);
        $user = (new UserModel($this->db))->findByEmail($email);
        if (!$user || !password_verify($password, $user["mat_khau_hash"])) {
            \fail("Email hoặc mật khẩu không đúng.", 401);
        }
        if ($user["trang_thai"] !== "hoat_dong") {
            \fail("Tài khoản đã bị khóa.", 403);
        }
        return $this->startSession($user);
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
        return (new UserModel($this->db))->listCustomers();
    }

    public function setCustomerActive(int $id, array $body): array
    {
        $active = \num($body, "active", 0, 1) === 1;
        if (!(new UserModel($this->db))->setCustomerActive($id, $active)) {
            \fail("Không tìm thấy khách hàng.", 404);
        }
        return ["ok" => true];
    }

    private function validateEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            \fail("Email không hợp lệ.");
        }
    }

    private function startSession(array $user): array
    {
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int) $user["id_nguoi_dung"];
        $_SESSION["csrf"] = bin2hex(random_bytes(24));
        return ["user" => \publicUser($user)];
    }
}
