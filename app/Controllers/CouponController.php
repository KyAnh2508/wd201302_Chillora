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
        $priced = pricedItems($this->db, $body);
        $off = (new CouponModel($this->db))->quote(text($body, "code", 50), $priced["total"]);
        return [
            "code" => $off["code"],
            "discount" => $off["amount"],
            "subtotal" => $priced["total"],
            "total" => $priced["total"] - $off["amount"],
        ];
    }
}