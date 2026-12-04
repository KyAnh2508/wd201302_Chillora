<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\BaseModel;

final class UserModel extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        return $this->row("SELECT * FROM nguoi_dung WHERE email=?", [$email]);
    }

    public function findActiveById(int $id): ?array
    {
        return $this->row(
            "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=? AND trang_thai='hoat_dong'",
            [$id],
        );
    }
}
