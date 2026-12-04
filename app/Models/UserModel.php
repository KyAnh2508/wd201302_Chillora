<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class UserModel extends BaseModel
{
    public function findActiveById(int $id): ?array
    {
        return $this->row(
            "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=? AND trang_thai='hoat_dong'",
            [$id],
        );
    }

    public function findByEmail(string $email): ?array
    {
        return $this->row("SELECT * FROM nguoi_dung WHERE email=?", [$email]);
    }

    public function createCustomer(
        string $name,
        string $email,
        string $password,
    ): void {
        $this->run(
            "INSERT INTO nguoi_dung(ho_ten,email,mat_khau_hash) VALUES(?,?,?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)],
        );
    }

    public function customers(): array
    {
        return array_map(
            static fn(array $user): array => [
                "id" => (int) $user["id_nguoi_dung"],
                "name" => $user["ho_ten"],
                "email" => $user["email"],
                "active" => $user["trang_thai"] === "hoat_dong" ? 1 : 0,
            ],
            $this->rows(
                "SELECT id_nguoi_dung,ho_ten,email,trang_thai FROM nguoi_dung WHERE vai_tro='khach_hang' ORDER BY id_nguoi_dung DESC",
            ),
        );
    }

    public function setCustomerActive(int $id, bool $active): void
    {
        $this->run(
            "UPDATE nguoi_dung SET trang_thai=? WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
            [$active ? "hoat_dong" : "khoa", $id],
        );
    }
}
