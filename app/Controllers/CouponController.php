<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CouponModel;

final class CouponController
{
    public function __construct(private \PDO $db)
    {
    }

    public function quote(array $body): array
    {
        $code = text($body, "code", 50);
        if (!preg_match('/^[A-Z0-9_-]+$/iD', $code)) {
            fail("Mã chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.");
        }
        $priced = pricedItems($this->db, $body);
        $off = (new CouponModel($this->db))->quote($code, $priced["total"]);
        return [
            "code" => $off["code"],
            "discount" => $off["amount"],
            "subtotal" => $priced["total"],
            "total" => $priced["total"] - $off["amount"],
        ];
    }
}