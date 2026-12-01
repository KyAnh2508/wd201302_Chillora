<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
// [GD1-KIEM-TRA] Phụ trách: Kỳ Anh | Kiểm tra hợp đồng layout/API đang chạy, không sửa dữ liệu MySQL.
$base = rtrim($argv[1] ?? "http://localhost/Du-an-01", "/");
function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}
function get(string $url): array
{
    $context = stream_context_create([
        "http" => ["ignore_errors" => true, "timeout" => 10],
    ]);
    $body = file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException("Không mở được " . $url);
    }
    preg_match("/\s(\d{3})\s/", $http_response_header[0], $m);
    return [(int) ($m[1] ?? 0), $body];
}
function api(string $path, int $expected = 200): array
{
    global $base;
    [$code, $body] = get(
        $base . "/api.php?" . http_build_query(["path" => "/api" . $path]),
    );
    check($code === $expected, "$path: mong $expected, nhận $code");
    return json_decode($body, true, 64, JSON_THROW_ON_ERROR);
}
try {
    foreach (["/", "/index.html", "/index.php"] as $url) {
        [$code, $html] = get($base . $url);
        check($code === 200, "User $url không mở được");
        foreach (
            [
                'id="app"',
                'id="cartBtn"',
                "shop.js",
                "chillora-logo-original.png",
                "<footer",
            ]
            as $token
        ) {
            check(str_contains($html, $token), "Thiếu User layout: $token");
        }
        check(!str_contains($html, "<?php"), "PHP chưa được Apache xử lý");
    }
    foreach (["/admin.php", "/admin.html", "/admin"] as $url) {
        [$code, $html] = get($base . $url);
        check($code === 200, "Admin $url không mở được");
        foreach (
            [
                'id="admin-shell-template"',
                'id="admin-current-section"',
                'id="content"',
                'class="sidebar"',
                "admin.js",
            ]
            as $token
        ) {
            check(str_contains($html, $token), "Thiếu Admin layout: $token");
        }
    }
    $catalog = api("/catalog");
    $all = api("/products")["products"];
    check(count($all) > 0, "Cần có dữ liệu seed sản phẩm để kiểm tra");
    check($all === $catalog["products"], "Contract catalog/products khác nhau");
    $p = $all[0];
    check(
        api("/products/" . $p["id"])["product"] === $p,
        "Chi tiết không khớp danh sách",
    );
    $q = api("/products?" . http_build_query(["q" => $p["name"]]))["products"];
    check(
        in_array($p["id"], array_column($q, "id"), true),
        "Tìm kiếm không trả đúng sản phẩm",
    );
    foreach (api("/products?category=" . $p["category"])["products"] as $r) {
        check($r["category"] === $p["category"], "Sai danh mục");
    }
    foreach (api("/products?players=" . $p["min_players"])["products"] as $r) {
        check(
            $r["min_players"] <= $p["min_players"] &&
                $r["max_players"] >= $p["min_players"],
            "Sai bộ lọc số người",
        );
    }
    foreach (api("/products?duration=" . $p["minutes"])["products"] as $r) {
        check($r["minutes"] <= $p["minutes"], "Sai bộ lọc thời gian");
    }
    $low = array_column(api("/products?sort=low")["products"], "price");
    $sorted = $low;
    sort($sorted);
    check($low === $sorted, "Sắp xếp giá sai");
    check(
        api("/products?" . http_build_query(["q" => "' OR 1=1 --"]))[
            "products"
        ] === [],
        "Từ khóa bị diễn giải thành SQL",
    );
    foreach (
        [
            "players=0",
            "duration=-1",
            "category=abc",
            "q[]=a",
            "sort[]=low",
            "players[]=2",
        ]
        as $bad
    ) {
        api("/products?" . $bad, 400);
    }
    api("/products/0", 404);
    api("/products/99999999", 404);
    api("/admin/data", 401);
    foreach (["/app/config.php", "/database/db.json", "/backups/"] as $url) {
        check(
            get($base . $url)[0] === 403,
            "Thư mục riêng chưa được chặn: " . $url,
        );
    }
    echo "PASS: User/Admin layout, URL cũ, Product MVC, tìm kiếm/lọc/sắp xếp, đầu vào lỗi, quyền API và chặn thư mục riêng.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
    exit(1);
}
