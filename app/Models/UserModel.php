<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class UserModel extends BaseModel
{
    public function activeById(int $id): ?array
    {
        return $this->row(
            "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=? AND trang_thai='hoat_dong'",
            [$id],
        );
    }

    public function byEmail(string $email): ?array
    {
        return $this->row("SELECT * FROM nguoi_dung WHERE email=?", [$email]);
    }

    public function create(string $name, string $email, string $passwordHash): void
    {
        $this->run(
            "INSERT INTO nguoi_dung(ho_ten,email,mat_khau_hash) VALUES(?,?,?)",
            [$name, $email, $passwordHash],
        );
    }

    public function setCustomerActive(int $id, bool $active): bool
    {
        $status = $active ? "hoat_dong" : "khoa";
        $updated = $this->run(
            "UPDATE nguoi_dung SET trang_thai=? WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
            [$status, $id],
        );
        return $updated->rowCount() > 0 || $this->row(
            "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
            [$id],
        ) !== null;
    }
}
