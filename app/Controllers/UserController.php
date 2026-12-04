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

    public function login(array $body): array
    {
        $email = strtolower(text($body, "email", 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail("Email không hợp lệ.");
        }
        $password = text($body, "password", 128);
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
        $model = new UserModel($this->db);
        if (!$model->findCustomer($id)) {
            fail("Không tìm thấy khách hàng.", 404);
        }
        $model->setCustomerActive($id, $active);
        return ["ok" => true];
    }
}
