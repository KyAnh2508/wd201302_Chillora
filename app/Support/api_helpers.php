<?php
// [API-CHUNG] Phụ trách theo phân công: Võ Dũng | Hàm kiểm tra dữ liệu và nghiệp vụ đang dùng bởi ApiController.
class ApiError extends RuntimeException
{
    public function __construct(string $message, public int $status = 400)
    {
        parent::__construct($message);
    }
}
function fail(string $msg, int $status = 400): never
{
    throw new ApiError($msg, $status);
}
function respond(array $value, int $status = 200): never
{
    http_response_code($status);
    $value["csrf"] = $_SESSION["csrf"];
    echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}
function text(
    array $d,
    string $key,
    int $max = 255,
    bool $required = true,
): string {
    $v = $d[$key] ?? "";
    if (!is_string($v)) {
        fail("Thông tin không hợp lệ: " . $key);
    }
    $v = trim($v);
    if (($required && $v === "") || mb_strlen($v) > $max) {
        fail("Thông tin không hợp lệ: " . $key);
    }
    return $v;
}
function num(array $d, string $key, int $min = 0, int $max = 100000000): int
{
    $v = $d[$key] ?? null;
    if (
        is_bool($v) ||
        (!is_int($v) && !is_string($v)) ||
        !preg_match('/^\d+$/', (string) $v) ||
        (float) $v < $min ||
        (float) $v > $max
    ) {
        fail("Giá trị không hợp lệ: " . $key);
    }
    return (int) $v;
}
function query(PDO $db, string $sql, array $args = []): PDOStatement
{
    $q = $db->prepare($sql);
    $q->execute($args);
    return $q;
}
function all(PDO $db, string $sql, array $args = []): array
{
    return query($db, $sql, $args)->fetchAll();
}
function one(PDO $db, string $sql, array $args = []): ?array
{
    $r = query($db, $sql, $args)->fetch();
    return $r === false ? null : $r;
}
const STATUS = [
    "cho_xac_nhan" => "Chờ xác nhận",
    "da_xac_nhan" => "Đã xác nhận",
    "hoan_tat" => "Hoàn tất",
    "da_huy" => "Đã hủy",
];
// [T03,T18] Phụ trách theo phân công: Tuấn Kiệt | Chỉ trả thông tin công khai; không đưa hash mật khẩu ra view.
function publicUser(?array $u): ?array
{
    return $u
        ? [
            "id" => (int) $u["id_nguoi_dung"],
            "name" => $u["ho_ten"],
            "email" => $u["email"],
            "role" => $u["vai_tro"] === "quan_tri" ? "admin" : "customer",
        ]
        : null;
}
function authenticated(?array $u): array
{
    if (!$u) {
        fail("Vui lòng đăng nhập để tiếp tục.", 401);
    }
    return $u;
}
function administrator(?array $u): array
{
    $u = authenticated($u);
    if ($u["vai_tro"] !== "quan_tri") {
        fail("Tài khoản không có quyền quản trị.", 403);
    }
    return $u;
}
// [T02] Phụ trách theo phân công: Võ Dũng | API dùng CategoryModel để giữ một nguồn query danh mục.
function categories(PDO $db): array
{
    return (new App\Models\CategoryModel($db))->list();
}
// [T06,T07] Phụ trách theo phân công: Kỳ Anh | Dữ liệu sản phẩm đi qua ProductModel trước khi trả về giao diện.
function productRows(PDO $db, bool $admin = false): array
{
    return (new App\Models\ProductModel($db))->list([], $admin);
}
// [T05] Phụ trách theo phân công: Võ Dũng | Nối chi tiết đơn với ảnh và đánh giá để account/admin dùng chung.
function orderItems(PDO $db, int $id): array
{
    return array_map(
        fn($r) => [
            "order_id" => (int) $r["id_don_hang"],
            "product_id" => (int) $r["id_san_pham"],
            "name" => $r["ten_san_pham"],
            "price" => (int) $r["don_gia"],
            "qty" => (int) $r["so_luong"],
            "image" => $r["anh_dai_dien"],
            "review" =>
                $r["so_sao"] !== null
                    ? [
                        "score" => (int) $r["so_sao"],
                        "content" => $r["noi_dung"],
                    ]
                    : null,
        ],
        all(
            $db,
            "SELECT ct.*,p.anh_dai_dien,dg.so_sao,dg.noi_dung FROM chi_tiet_don_hang ct JOIN san_pham p USING(id_san_pham) LEFT JOIN danh_gia dg ON dg.id_don_hang=ct.id_don_hang AND dg.id_san_pham=ct.id_san_pham WHERE ct.id_don_hang=?",
            [$id],
        ),
    );
}
function orderRow(PDO $db, array $r, bool $items = false): array
{
    $o = [
        "id" => (int) $r["id_don_hang"],
        "code" => $r["ma_don_hang"],
        "user_id" => (int) $r["id_nguoi_dung"],
        "name" => $r["ten_lien_he"],
        "email" => $r["email_lien_he"],
        "phone" => $r["sdt_lien_he"],
        "note" => $r["ghi_chu"],
        "total" => (int) $r["tong_tien"],
        "discount" => (int) $r["tien_giam"],
        "coupon" => $r["ma_code"] ?? "",
        "status" => STATUS[$r["trang_thai"]],
        "created" => str_replace(" ", "T", $r["ngay_tao"]),
    ];
    if ($items) {
        $o["items"] = orderItems($db, (int) $r["id_don_hang"]);
    }
    return $o;
}
function listOrders(PDO $db, ?int $user = null, bool $items = false): array
{
    return array_map(
        fn($r) => orderRow($db, $r, $items),
        all(
            $db,
            "SELECT d.*,m.ma_code FROM don_hang d LEFT JOIN ma_giam_gia m USING(id_ma_giam_gia)" .
                ($user !== null ? " WHERE d.id_nguoi_dung=?" : "") .
                " ORDER BY d.id_don_hang DESC",
            $user !== null ? [$user] : [],
        ),
    );
}
// [T05] Phụ trách theo phân công: Võ Dũng | Lấy giá từ san_pham, không tin giá do trình duyệt gửi.
function pricedItems(PDO $db, array $body, bool $lock = false): array
{
    $items = $body["items"] ?? null;
    if (
        !is_array($items) ||
        !array_is_list($items) ||
        !$items ||
        count($items) > 100
    ) {
        fail("Giỏ hàng không hợp lệ.");
    }
    $seen = [];
    $rows = [];
    $total = 0;
    foreach ($items as $item) {
        if (!is_array($item)) {
            fail("Giỏ hàng không hợp lệ.");
        }
    }
    usort(
        $items,
        fn($a, $b) => (int) ($a["id"] ?? 0) <=> (int) ($b["id"] ?? 0),
    );
    foreach ($items as $i) {
        if (!is_array($i)) {
            fail("Giỏ hàng không hợp lệ.");
        }
        $id = num($i, "id", 1);
        $qty = num($i, "qty", 1, 99);
        if (isset($seen[$id])) {
            fail("Sản phẩm trong giỏ bị trùng.");
        }
        $seen[$id] = true;
        $p = one(
            $db,
            "SELECT * FROM san_pham WHERE id_san_pham=? AND trang_thai='hien'" .
                ($lock ? " FOR UPDATE" : ""),
            [$id],
        );
        if (!$p) {
            fail(
                "Một sản phẩm không còn được hiển thị. Hãy kiểm tra lại giỏ hàng.",
            );
        }
        $price = (int) $p["gia_ban"];
        $total += $price * $qty;
        if ($total > 9999999999) {
            fail("Giá trị đơn vượt giới hạn cho phép.");
        }
        $rows[] = [
            "id" => $id,
            "qty" => $qty,
            "price" => $price,
            "name" => $p["ten_san_pham"],
        ];
    }
    return ["rows" => $rows, "total" => $total];
}
// [MA-GIAM-GIA] Phụ trách phối hợp: Võ Dũng | Kiểm tra hạn, mức đơn và lượt sử dụng; khóa mã khi chốt đơn.
// [VOUCHER-TK] Kỳ Anh | Giới hạn theo tài khoản trong phiên/đơn; khách chỉ xem trước mức giảm.
function discount(PDO $db, string $code, int $total, bool $lock = false, ?int $userId = null): array
{
    if ($code === "") {
        return ["id" => null, "amount" => 0, "code" => ""];
    }
    $code = mb_strtoupper(trim($code));
    $c = one(
        $db,
        "SELECT * FROM ma_giam_gia WHERE ma_code=?" .
            ($lock ? " FOR UPDATE" : ""),
        [$code],
    );
    if (!$c) {
        fail("Mã giảm giá không tồn tại.");
    }
    if ($c["trang_thai"] !== "bat") {
        fail("Mã giảm giá đã tắt.");
    }
    $now = date("Y-m-d H:i:s");
    if ($now < $c["bat_dau"] || $now >= $c["ket_thuc"]) {
        fail("Mã chưa đến thời gian sử dụng hoặc đã hết hạn.");
    }
    if ($total < (int) $c["don_toi_thieu"]) {
        fail(
            "Đơn chưa đạt mức tối thiểu " .
                number_format((int) $c["don_toi_thieu"], 0, ",", ".") .
                "₫.",
        );
    }
    $userId ??= isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $used = $userId === null ? 0 : (int) query(
        $db,
        "SELECT COUNT(*) FROM don_hang WHERE id_ma_giam_gia=? AND id_nguoi_dung=? AND trang_thai<>'da_huy'",
        [$c["id_ma_giam_gia"], $userId],
    )->fetchColumn();
    if ($c["gioi_han_luot"] !== null && $used >= (int) $c["gioi_han_luot"]) {
        fail("Tài khoản của bạn đã dùng hết lượt của mã này.");
    }
    $amount =
        $c["loai_giam"] === "phan_tram"
            ? (int) round(
                ($total * (float) $c["gia_tri"]) / 100,
                0,
                PHP_ROUND_HALF_UP,
            )
            : (int) $c["gia_tri"];
    if ($c["loai_giam"] === "phan_tram" && $c["giam_toi_da"] !== null) {
        $amount = min($amount, (int) $c["giam_toi_da"]);
    }
    return [
        "id" => (int) $c["id_ma_giam_gia"],
        "amount" => min($amount, $total),
        "code" => $c["ma_code"],
    ];
}
function couponRows(PDO $db): array
{
    return array_map(
        fn($r) => [
            "id" => (int) $r["id_ma_giam_gia"],
            "code" => $r["ma_code"],
            "type" => $r["loai_giam"] === "phan_tram" ? "percent" : "fixed",
            "value" => (int) $r["gia_tri"],
            "min" => (int) $r["don_toi_thieu"],
            "max" => $r["giam_toi_da"] !== null ? (int) $r["giam_toi_da"] : 0,
            "limit" =>
                $r["gioi_han_luot"] !== null ? (int) $r["gioi_han_luot"] : 0,
            "start" => str_replace(" ", "T", substr($r["bat_dau"], 0, 16)),
            "end" => str_replace(" ", "T", substr($r["ket_thuc"], 0, 16)),
            "active" => $r["trang_thai"] === "bat" ? 1 : 0,
            "used" => (int) $r["used"],
            "ever_used" => (int) $r["ever_used"],
        ],
        all(
            $db,
            "SELECT m.*,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia AND d.trang_thai<>'da_huy') used,(SELECT COUNT(*) FROM don_hang d WHERE d.id_ma_giam_gia=m.id_ma_giam_gia) ever_used FROM ma_giam_gia m ORDER BY m.id_ma_giam_gia DESC",
        ),
    );
}
