<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ReviewModel extends BaseModel
{
    public function forProduct(int $productId): array
    {
        $list = $this->rows(
            "SELECT dg.so_sao score,dg.noi_dung content,dg.ngay_danh_gia created,u.ho_ten name FROM danh_gia dg JOIN don_hang d USING(id_don_hang) JOIN nguoi_dung u USING(id_nguoi_dung) WHERE dg.id_san_pham=? AND d.trang_thai='hoan_tat' ORDER BY dg.ngay_danh_gia DESC",
            [$productId],
        );
        foreach ($list as &$r) {
            $r["score"] = (int) $r["score"];
        }
        unset($r);
        return $list;
    }
}
