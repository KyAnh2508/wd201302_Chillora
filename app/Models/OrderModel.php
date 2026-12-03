<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class OrderModel extends BaseModel
{
    public function list(?int $userId = null): array
    {
        $sql = "SELECT d.*,m.ma_code FROM don_hang d LEFT JOIN ma_giam_gia m USING(id_ma_giam_gia)";
        $params = [];
        if ($userId !== null) {
            $sql .= " WHERE d.id_nguoi_dung=?";
            $params[] = $userId;
        }
        return $this->rows($sql . " ORDER BY d.id_don_hang DESC", $params);
    }
}