<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class UserModel extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        return $this->row(
            "SELECT * FROM nguoi_dung WHERE email=?",
            [$email],
        );
    }

    public function create(string $name, string $email, string $password): array
    {
        $this->run(
            "INSERT INTO nguoi_dung(ho_ten,email,mat_khau_hash) VALUES(?,?,?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)],
        );
        $user = $this->row(
            "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=?",
            [(int) $this->db->lastInsertId()],
        );
        if (!$user) {
            throw new \RuntimeException("Không thể đọc tài khoản vừa tạo.");
        }
        return $user;
    }

    public function listCustomers(): array
    {
        return array_map(
            static fn(array $user): array => [
                "id" => (int) $user["id_nguoi_dung"],
                "name" => $user["ho_ten"],
                "email" => $user["email"],
                "active" => $user["trang_thai"] === "hoat_dong" ? 1 : 0,
            ],
            $this->rows(
                "SELECT * FROM nguoi_dung WHERE vai_tro='khach_hang' ORDER BY id_nguoi_dung DESC",
            ),
        );
    }

    public function setCustomerActive(int $id, bool $active): bool
    {
        $this->run(
            "UPDATE nguoi_dung SET trang_thai=? WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
            [$active ? "hoat_dong" : "khoa", $id],
        );
        return $this->row(
            "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
            [$id],
        ) !== null;
    }
}
