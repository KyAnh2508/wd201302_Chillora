<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class CouponModel extends BaseModel
{
    public function quote(string $code, int $subtotal): array
    {
        return \discount($this->db, $code, $subtotal);
    }
}