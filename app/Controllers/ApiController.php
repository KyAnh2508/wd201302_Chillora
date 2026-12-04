<?php
declare(strict_types=1);
namespace App\Controllers;
use DateTimeImmutable;
// [API-TICH-HOP] Phụ trách phối hợp: Kỳ Anh | Giữ các nghiệp vụ đang chạy; public Product đã tách Model/Controller.
// Các nghiệp vụ khác vẫn dùng helper PDO trong Support/api_helpers.php; không coi là đã tách Model toàn bộ.
final class ApiController
{
    public function dispatch(
        \PDO $db,
        ?array $u,
        string $path,
        string $method,
        array $body,
        array $filters = [],
    ): never {
        if ($path === "/api/catalog" && $method === "GET") {
            respond((new ProductController($db))->catalog());
        }
        if ($path === "/api/products" && $method === "GET") {
            respond((new ProductController($db))->index($filters));
        }
        if (
            preg_match('#^/api/products/(\d+)$#', $path, $m) &&
            $method === "GET"
        ) {
            respond((new ProductController($db))->show((int) $m[1]));
        }
        if ($path === "/api/me" && $method === "GET") {
            respond(["user" => publicUser($u)]);
        }

        // [T13,T18] Phụ trách theo phân công: Tuấn Kiệt | Đăng ký/đăng nhập; liên kết nguoi_dung và phiên PHP.
        if (
            in_array($path, ["/api/register", "/api/login"], true) &&
            $method === "POST"
        ) {
            $email = strtolower(text($body, "email", 254));
            $pw = text($body, "password", 128);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                fail("Email không hợp lệ.");
            }
            if ($path === "/api/register") {
                if (strlen($pw) < 8) {
                    fail("Mật khẩu cần ít nhất 8 ký tự.");
                }
                query(
                    $db,
                    "INSERT INTO nguoi_dung(ho_ten,email,mat_khau_hash) VALUES(?,?,?)",
                    [
                        text($body, "name", 100),
                        $email,
                        password_hash($pw, PASSWORD_DEFAULT),
                    ],
                );
            }
            $a = one($db, "SELECT * FROM nguoi_dung WHERE email=?", [$email]);
            if (!$a || !password_verify($pw, $a["mat_khau_hash"])) {
                fail("Email hoặc mật khẩu không đúng.", 401);
            }
            if ($a["trang_thai"] !== "hoat_dong") {
                fail("Tài khoản đã bị khóa.", 403);
            }
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int) $a["id_nguoi_dung"];
            unset($_SESSION["cart"]);
            $_SESSION["csrf"] = bin2hex(random_bytes(24));
            respond(["user" => publicUser($a)]);
        }

        // [T19] Phụ trách theo phân công: Tuấn Kiệt | Xóa phiên đăng nhập; shop.js và admin.js gọi route này.
        if ($path === "/api/logout" && $method === "POST") {
            unset($_SESSION["user_id"]);
            (new \App\Models\CartModel())->clearSession();
            session_regenerate_id(true);
            $_SESSION["csrf"] = bin2hex(random_bytes(24));
            respond(["ok" => true]);
        }

        // [T04] Phụ trách theo phân công: Tuấn Kiệt | Giỏ khách lưu session, giỏ tài khoản lưu MySQL.
        if ($path === "/api/cart") {
            $cart = new \App\Models\CartModel();
            if (!$u) {
                if ($method === "GET") {
                    respond(["items" => $cart->sessionItems()]);
                }
                if ($method === "PUT") {
                    $items = $body["items"] ?? null;
                    if (
                        !is_array($items) ||
                        !array_is_list($items) ||
                        count($items) > 100
                    ) {
                        fail("Giỏ hàng không hợp lệ.");
                    }
                    $rows = $items ? pricedItems($db, $body)["rows"] : [];
                    $cart->replaceSessionItems($rows);
                    respond(["ok" => true]);
                }
                fail("Phương thức giỏ hàng không được hỗ trợ.", 405);
            }
            $a = authenticated($u);
            $uid = (int) $a["id_nguoi_dung"];
            if ($method === "GET") {
                respond([
                    "items" => array_map(
                        fn($r) => [
                            "id" => (int) $r["id_san_pham"],
                            "qty" => (int) $r["so_luong"],
                        ],
                        all(
                            $db,
                            "SELECT g.* FROM gio_hang g JOIN san_pham p USING(id_san_pham) WHERE g.id_nguoi_dung=? AND p.trang_thai='hien'",
                            [$uid],
                        ),
                    ),
                ]);
            }
            if ($method === "PUT") {
                $items = $body["items"] ?? null;
                if (
                    !is_array($items) ||
                    !array_is_list($items) ||
                    count($items) > 100
                ) {
                    fail("Giỏ hàng không hợp lệ.");
                }
                $db->beginTransaction();
                query(
                    $db,
                    "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=? FOR UPDATE",
                    [$uid],
                );
                $rows = $items ? pricedItems($db, $body)["rows"] : [];
                query($db, "DELETE FROM gio_hang WHERE id_nguoi_dung=?", [
                    $uid,
                ]);
                foreach ($rows as $r) {
                    query($db, "INSERT INTO gio_hang VALUES(?,?,?)", [
                        $uid,
                        $r["id"],
                        $r["qty"],
                    ]);
                }
                $db->commit();
                respond(["ok" => true]);
            }
        }
        if ($path === "/api/coupons/check" && $method === "POST") {
            $priced = pricedItems($db, $body);
            $off = discount($db, text($body, "code", 50), $priced["total"]);
            respond([
                "code" => $off["code"],
                "discount" => $off["amount"],
                "subtotal" => $priced["total"],
                "total" => $priced["total"] - $off["amount"],
            ]);
        }

        // [T05] Phụ trách theo phân công: Võ Dũng | Chốt đơn và chi tiết trong một transaction.
        if ($path === "/api/orders" && $method === "POST") {
            $a = authenticated($u);
            $name = text($body, "name", 100);
            $email = text($body, "email", 254);
            $phone = text($body, "phone", 20);
            $note = text($body, "note", 3000, false);
            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !preg_match('/^[+0-9][0-9 ().-]{6,19}$/', $phone)
            ) {
                fail("Email hoặc số điện thoại không hợp lệ.");
            }
            $db->beginTransaction();
            query(
                $db,
                "SELECT id_nguoi_dung FROM nguoi_dung WHERE id_nguoi_dung=? FOR UPDATE",
                [$a["id_nguoi_dung"]],
            );
            $priced = pricedItems($db, $body, true);
            $off = discount(
                $db,
                text($body, "coupon", 50, false),
                $priced["total"],
                true,
            );
            $total = $priced["total"] - $off["amount"];
            if (
                isset($body["expected_total"]) &&
                num($body, "expected_total", 0, 9999999999) !== $total
            ) {
                fail(
                    "Giá hoặc mã giảm giá đã thay đổi. Kiểm tra lại tổng tiền trước khi đặt.",
                    409,
                );
            }
            $code = "CH-" . strtoupper(bin2hex(random_bytes(5)));
            query(
                $db,
                "INSERT INTO don_hang(id_nguoi_dung,id_ma_giam_gia,ma_don_hang,ten_lien_he,email_lien_he,sdt_lien_he,ghi_chu,tien_giam,tong_tien) VALUES(?,?,?,?,?,?,?,?,?)",
                [
                    $a["id_nguoi_dung"],
                    $off["id"],
                    $code,
                    $name,
                    $email,
                    $phone,
                    $note,
                    $off["amount"],
                    $total,
                ],
            );
            $oid = (int) $db->lastInsertId();
            foreach ($priced["rows"] as $r) {
                query($db, "INSERT INTO chi_tiet_don_hang VALUES(?,?,?,?,?)", [
                    $oid,
                    $r["id"],
                    $r["name"],
                    $r["price"],
                    $r["qty"],
                ]);
            }
            query($db, "DELETE FROM gio_hang WHERE id_nguoi_dung=?", [
                $a["id_nguoi_dung"],
            ]);
            $db->commit();
            respond([
                "code" => $code,
                "id" => $oid,
                "total" => $total,
                "discount" => $off["amount"],
            ]);
        }
        if ($path === "/api/my-orders" && $method === "GET") {
            $a = authenticated($u);
            respond([
                "orders" => listOrders($db, (int) $a["id_nguoi_dung"], true),
            ]);
        }
        if ($path === "/api/track" && $method === "POST") {
            $a = authenticated($u);
            $r = one(
                $db,
                "SELECT d.*,m.ma_code FROM don_hang d LEFT JOIN ma_giam_gia m USING(id_ma_giam_gia) WHERE d.ma_don_hang=? AND d.id_nguoi_dung=?",
                [mb_strtoupper(text($body, "code", 30)), $a["id_nguoi_dung"]],
            );
            if (!$r) {
                fail("Không tìm thấy đơn hàng của bạn.", 404);
            }
            respond([
                "order" => orderRow($db, $r),
                "items" => orderItems($db, (int) $r["id_don_hang"]),
            ]);
        }
        if (
            preg_match('#^/api/reviews/(\d+)$#', $path, $m) &&
            $method === "GET"
        ) {
            $list = all(
                $db,
                "SELECT dg.so_sao score,dg.noi_dung content,dg.ngay_danh_gia created,u.ho_ten name FROM danh_gia dg JOIN don_hang d USING(id_don_hang) JOIN nguoi_dung u USING(id_nguoi_dung) WHERE dg.id_san_pham=? AND d.trang_thai='hoan_tat' ORDER BY dg.ngay_danh_gia DESC",
                [(int) $m[1]],
            );
            foreach ($list as &$r) {
                $r["score"] = (int) $r["score"];
            }
            unset($r);
            respond([
                "reviews" => $list,
                "average" => $list
                    ? round(
                        array_sum(array_column($list, "score")) / count($list),
                        1,
                    )
                    : null,
            ]);
        }

        // [BO-SUNG] Phụ trách theo phân công: Kỳ Anh | Đánh giá theo đúng chủ đơn và sản phẩm đã hoàn tất.
        if (
            $path === "/api/reviews" &&
            in_array($method, ["POST", "PUT"], true)
        ) {
            $a = authenticated($u);
            $oid = num($body, "order_id", 1);
            $pid = num($body, "product_id", 1);
            $score = num($body, "score", 1, 5);
            $content = text($body, "content", 3000, false);
            $db->beginTransaction();
            $o = one(
                $db,
                "SELECT * FROM don_hang WHERE id_don_hang=? FOR UPDATE",
                [$oid],
            );
            if (
                !$o ||
                (int) $o["id_nguoi_dung"] !== (int) $a["id_nguoi_dung"] ||
                $o["trang_thai"] !== "hoan_tat"
            ) {
                fail("Chỉ chủ đơn đã hoàn tất được đánh giá sản phẩm.", 403);
            }
            if (
                !one(
                    $db,
                    "SELECT 1 FROM chi_tiet_don_hang WHERE id_don_hang=? AND id_san_pham=?",
                    [$oid, $pid],
                )
            ) {
                fail("Sản phẩm không nằm trong đơn đã mua.", 403);
            }
            $exists = one(
                $db,
                "SELECT 1 FROM danh_gia WHERE id_don_hang=? AND id_san_pham=?",
                [$oid, $pid],
            );
            if ($method === "POST" && $exists) {
                fail("Bạn đã đánh giá món này. Hãy chọn sửa đánh giá.", 409);
            }
            if ($method === "PUT" && !$exists) {
                fail("Chưa có đánh giá để sửa.", 404);
            }
            if ($exists) {
                query(
                    $db,
                    "UPDATE danh_gia SET so_sao=?,noi_dung=? WHERE id_don_hang=? AND id_san_pham=?",
                    [$score, $content, $oid, $pid],
                );
            } else {
                query(
                    $db,
                    "INSERT INTO danh_gia(id_don_hang,id_san_pham,so_sao,noi_dung) VALUES(?,?,?,?)",
                    [$oid, $pid, $score, $content],
                );
            }
            $db->commit();
            respond(["ok" => true]);
        }
        if (str_starts_with($path, "/api/admin/")) {
            $a = administrator($u);
            if ($path === "/api/admin/data" && $method === "GET") {
                respond([
                    "products" => productRows($db, true),
                    "categories" => categories($db),
                    "orders" => listOrders($db),
                    "customers" => array_map(
                        fn($r) => [
                            "id" => (int) $r["id_nguoi_dung"],
                            "name" => $r["ho_ten"],
                            "email" => $r["email"],
                            "active" =>
                                $r["trang_thai"] === "hoat_dong" ? 1 : 0,
                        ],
                        all(
                            $db,
                            "SELECT * FROM nguoi_dung WHERE vai_tro='khach_hang' ORDER BY id_nguoi_dung DESC",
                        ),
                    ),
                    "coupons" => couponRows($db),
                ]);
            }

            // [T12,T16] Phụ trách theo phân công: Võ Dũng | Thêm/sửa dữ liệu sản phẩm; hiện nhận đường dẫn ảnh, chưa nhận file upload.
            if (
                $path === "/api/admin/products" &&
                in_array($method, ["POST", "PUT"], true)
            ) {
                $min = num($body, "min_players", 1, 100);
                $max = num($body, "max_players", 1, 100);
                if ($min > $max) {
                    fail("Số người tối thiểu lớn hơn tối đa.");
                }
                $image =
                    text($body, "image", 255, false) ?:
                    "assets/placeholder.svg";
                $image = preg_replace("#^/assets/#", "assets/", $image);
                if (
                    !preg_match('#^assets/[a-zA-Z0-9_./-]+$#', $image) &&
                    !preg_match('#^https://[^\s]+$#', $image)
                ) {
                    fail("Ảnh phải thuộc assets/ hoặc dùng HTTPS.");
                }
                if (str_contains($image, "..")) {
                    fail("Đường dẫn ảnh không hợp lệ.");
                }
                $v = [
                    text($body, "name", 150),
                    num($body, "category", 1),
                    num($body, "price", 0, 9999999999),
                    $min,
                    $max,
                    num($body, "minutes", 1, 10000),
                    num($body, "age", 0, 99),
                    text($body, "description", 3000),
                    $image,
                    num($body, "active", 0, 1) ? "hien" : "an",
                ];
                if ($method === "POST") {
                    query(
                        $db,
                        "INSERT INTO san_pham(ten_san_pham,id_danh_muc,gia_ban,so_nguoi_min,so_nguoi_max,thoi_gian_phut,do_tuoi_min,mo_ta,anh_dai_dien,trang_thai) VALUES(?,?,?,?,?,?,?,?,?,?)",
                        $v,
                    );
                } else {
                    $id = num($body, "id", 1);
                    if (
                        !one(
                            $db,
                            "SELECT 1 FROM san_pham WHERE id_san_pham=?",
                            [$id],
                        )
                    ) {
                        fail("Không tìm thấy sản phẩm.", 404);
                    }
                    query(
                        $db,
                        "UPDATE san_pham SET ten_san_pham=?,id_danh_muc=?,gia_ban=?,so_nguoi_min=?,so_nguoi_max=?,thoi_gian_phut=?,do_tuoi_min=?,mo_ta=?,anh_dai_dien=?,trang_thai=? WHERE id_san_pham=?",
                        [...$v, $id],
                    );
                }
                respond(["ok" => true]);
            }

            // [T14] Phụ trách theo phân công: Võ Dũng | Ẩn sản phẩm để giữ lịch sử đơn; chưa có vòng đời file ảnh upload.
            if (
                preg_match('#^/api/admin/products/(\d+)$#', $path, $m) &&
                $method === "DELETE"
            ) {
                query(
                    $db,
                    "UPDATE san_pham SET trang_thai='an' WHERE id_san_pham=?",
                    [(int) $m[1]],
                );
                respond(["ok" => true]);
            }

            // [T02,T17] Phụ trách theo phân công: Tuấn Kiệt | Tạo/sửa danh mục; POST nền tảng Võ Dũng, PUT theo phân công Tuấn Kiệt.
            if (
                $path === "/api/admin/categories" &&
                in_array($method, ["POST", "PUT"], true)
            ) {
                $name = text($body, "name", 100);
                if ($method === "POST") {
                    query($db, "INSERT INTO danh_muc(ten_danh_muc) VALUES(?)", [
                        $name,
                    ]);
                } else {
                    query(
                        $db,
                        "UPDATE danh_muc SET ten_danh_muc=? WHERE id_danh_muc=?",
                        [$name, num($body, "id", 1)],
                    );
                }
                respond(["ok" => true]);
            }

            // [T15] Phụ trách theo phân công: Tuấn Kiệt | Xóa danh mục trống; FK chặn khi còn sản phẩm.
            if (
                preg_match('#^/api/admin/categories/(\d+)$#', $path, $m) &&
                $method === "DELETE"
            ) {
                query($db, "DELETE FROM danh_muc WHERE id_danh_muc=?", [
                    (int) $m[1],
                ]);
                respond(["ok" => true]);
            }
            if (
                preg_match('#^/api/admin/customers/(\d+)$#', $path, $m) &&
                $method === "PUT"
            ) {
                query(
                    $db,
                    "UPDATE nguoi_dung SET trang_thai=? WHERE id_nguoi_dung=? AND vai_tro='khach_hang'",
                    [
                        num($body, "active", 0, 1) ? "hoat_dong" : "khoa",
                        (int) $m[1],
                    ],
                );
                respond(["ok" => true]);
            }
            if (preg_match('#^/api/admin/orders/(\d+)$#', $path, $m)) {
                $id = (int) $m[1];
                if ($method === "PUT") {
                    $db->beginTransaction();
                }
                $o = one(
                    $db,
                    "SELECT d.*,m.ma_code FROM don_hang d LEFT JOIN ma_giam_gia m USING(id_ma_giam_gia) WHERE d.id_don_hang=?" .
                        ($method === "PUT" ? " FOR UPDATE" : ""),
                    [$id],
                );
                if (!$o) {
                    fail("Không tìm thấy đơn.", 404);
                }
                if ($method === "GET") {
                    respond([
                        "order" => orderRow($db, $o),
                        "items" => orderItems($db, $id),
                    ]);
                }
                if ($method === "PUT") {
                    $new = array_search(
                        text($body, "status", 40),
                        STATUS,
                        true,
                    );
                    $allowed = [
                        "cho_xac_nhan" => ["da_xac_nhan", "da_huy"],
                        "da_xac_nhan" => ["hoan_tat", "da_huy"],
                        "hoan_tat" => [],
                        "da_huy" => [],
                    ];
                    if (
                        $new === false ||
                        ($new !== $o["trang_thai"] &&
                            !in_array($new, $allowed[$o["trang_thai"]], true))
                    ) {
                        fail("Không thể chuyển sang trạng thái này.");
                    }
                    if ($o["id_ma_giam_gia"]) {
                        query(
                            $db,
                            "SELECT id_ma_giam_gia FROM ma_giam_gia WHERE id_ma_giam_gia=? FOR UPDATE",
                            [$o["id_ma_giam_gia"]],
                        );
                    }
                    query(
                        $db,
                        "UPDATE don_hang SET trang_thai=? WHERE id_don_hang=?",
                        [$new, $id],
                    );
                    $db->commit();
                    respond(["ok" => true]);
                }
            }
            if (
                $path === "/api/admin/coupons" &&
                in_array($method, ["POST", "PUT"], true)
            ) {
                $id = $method === "PUT" ? num($body, "id", 1) : null;
                $code = mb_strtoupper(text($body, "code", 50));
                if (!preg_match('/^[A-Z0-9_-]+$/', $code)) {
                    fail("Mã chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.");
                }
                $type = text($body, "type", 20);
                if (!in_array($type, ["percent", "fixed"], true)) {
                    fail("Loại mã không hợp lệ.");
                }
                $value = num($body, "value", 1, 9999999999);
                if ($type === "percent" && $value > 100) {
                    fail("Phần trăm không vượt quá 100.");
                }
                $min = num($body, "min", 0, 9999999999);
                $max = num($body, "max", 0, 9999999999);
                $limit = num($body, "limit", 0, 100000000);
                $active = num($body, "active", 0, 1);
                $start = str_replace("T", " ", text($body, "start", 19));
                $end = str_replace("T", " ", text($body, "end", 19));
                if (strlen($start) === 16) {
                    $start .= ":00";
                }
                if (strlen($end) === 16) {
                    $end .= ":00";
                }
                foreach ([$start, $end] as $date) {
                    $dt = DateTimeImmutable::createFromFormat(
                        "!Y-m-d H:i:s",
                        $date,
                    );
                    if (!$dt || $dt->format("Y-m-d H:i:s") !== $date) {
                        fail("Ngày giờ của mã không hợp lệ.");
                    }
                }
                if ($start >= $end) {
                    fail("Thời điểm kết thúc phải sau bắt đầu.");
                }
                $db->beginTransaction();
                if ($id) {
                    $old = one(
                        $db,
                        "SELECT * FROM ma_giam_gia WHERE id_ma_giam_gia=? FOR UPDATE",
                        [$id],
                    );
                    if (!$old) {
                        fail("Không tìm thấy mã.", 404);
                    }
                    $ever = (int) query(
                        $db,
                        "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=?",
                        [$id],
                    )->fetchColumn();
                    if ($ever && $old["ma_code"] !== $code) {
                        fail("Mã đã dùng không được đổi tên.");
                    }
                    $used = (int) query(
                        $db,
                        "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=? AND trang_thai<>'da_huy'",
                        [$id],
                    )->fetchColumn();
                    if ($limit && $limit < $used) {
                        fail("Giới hạn lượt nhỏ hơn số lượt đã dùng.");
                    }
                }
                $v = [
                    $code,
                    $type === "percent" ? "phan_tram" : "so_tien",
                    $value,
                    $min,
                    $type === "percent" && $max ? $max : null,
                    $start,
                    $end,
                    $limit ?: null,
                    $active ? "bat" : "tat",
                ];
                if ($id) {
                    query(
                        $db,
                        "UPDATE ma_giam_gia SET ma_code=?,loai_giam=?,gia_tri=?,don_toi_thieu=?,giam_toi_da=?,bat_dau=?,ket_thuc=?,gioi_han_luot=?,trang_thai=? WHERE id_ma_giam_gia=?",
                        [...$v, $id],
                    );
                } else {
                    query(
                        $db,
                        "INSERT INTO ma_giam_gia(ma_code,loai_giam,gia_tri,don_toi_thieu,giam_toi_da,bat_dau,ket_thuc,gioi_han_luot,trang_thai) VALUES(?,?,?,?,?,?,?,?,?)",
                        $v,
                    );
                }
                $db->commit();
                respond(["ok" => true]);
            }
            if (
                preg_match('#^/api/admin/coupons/(\d+)$#', $path, $m) &&
                $method === "DELETE"
            ) {
                query($db, "DELETE FROM ma_giam_gia WHERE id_ma_giam_gia=?", [
                    (int) $m[1],
                ]);
                respond(["ok" => true]);
            }
        }
        fail("Không tìm thấy chức năng.", 404);
    }
}
