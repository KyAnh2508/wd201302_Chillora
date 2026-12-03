<?php
declare(strict_types=1);
// [GD1-DB,API] Phụ trách: Kỳ Anh | Entry API -> Database -> ApiController; JSON contract với api-client.js giữ nguyên.
require __DIR__ . "/app/bootstrap.php";
ini_set("display_errors", "0");
ini_set("session.use_strict_mode", "1");
date_default_timezone_set("Asia/Ho_Chi_Minh");
$base =
    rtrim(
        str_replace(
            "\\",
            "/",
            dirname($_SERVER["SCRIPT_NAME"] ?? "/Du-an-01/api.php"),
        ),
        "/",
    ) . "/";
session_name("chillora_session");
session_set_cookie_params([
    "lifetime" => 604800,
    "path" => $base,
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
]);
session_start();
$_SESSION["csrf"] ??= bin2hex(random_bytes(24));
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");
require __DIR__ . "/app/Support/api_helpers.php";
$db = null;
try {
    $db = App\Core\Database::connection();
    $path = $_GET["path"] ?? "";
    if (!is_string($path)) {
        fail("Đường dẫn không hợp lệ.", 404);
    }
    $filters = [];
    parse_str(parse_url($path, PHP_URL_QUERY) ?? "", $filters);
    $path = parse_url($path, PHP_URL_PATH) ?? "";
    $method = $_SERVER["REQUEST_METHOD"];
    $body = [];
    if ($method !== "GET") {
        $origin = $_SERVER["HTTP_ORIGIN"] ?? "";
        if (
            $origin !== "" &&
            parse_url($origin, PHP_URL_HOST) !==
                parse_url(
                    "http://" . ($_SERVER["HTTP_HOST"] ?? ""),
                    PHP_URL_HOST,
                )
        ) {
            fail("Yêu cầu không hợp lệ.", 403);
        }
        if (
            !hash_equals($_SESSION["csrf"], $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "")
        ) {
            fail("Phiên yêu cầu đã thay đổi. Hãy tải lại trang.", 403);
        }
        $limit = $path === "/api/admin/products" && in_array($method, ["POST", "PUT"], true) ? 2900000 : 200000;
        if ((int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > $limit) {
            fail("Dữ liệu gửi lên quá lớn.", 413);
        }
        $raw = file_get_contents("php://input");
        $body = json_decode($raw ?: "{}", true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($body)) {
            fail("Dữ liệu không hợp lệ.");
        }
    }
    $u = isset($_SESSION["user_id"])
        ? one(
            $db,
            "SELECT * FROM nguoi_dung WHERE id_nguoi_dung=? AND trang_thai='hoat_dong'",
            [(int) $_SESSION["user_id"]],
        )
        : null;
    if (!$u) {
        unset($_SESSION["user_id"]);
    }
    (new App\Controllers\ApiController())->dispatch(
        $db,
        $u,
        $path,
        $method,
        $body,
        $filters,
    );
} catch (ApiError $e) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    respond(["error" => $e->getMessage()], $e->status);
} catch (JsonException $e) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    respond(["error" => "Dữ liệu JSON không hợp lệ."], 400);
} catch (PDOException $e) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    error_log("Chillora database: " . $e->getMessage());
    $code = (int) ($e->errorInfo[1] ?? 0);
    if (in_array($code, [1062, 1451, 1452], true)) {
        respond(
            [
                "error" =>
                    "Dữ liệu bị trùng hoặc đang được liên kết. Không thể xóa/đổi thông tin này.",
            ],
            409,
        );
    }
    respond(
        [
            "error" =>
                "Chưa kết nối được dữ liệu. Kiểm tra MySQL và app/config.php.",
        ],
        500,
    );
} catch (Throwable $e) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    error_log("Chillora: " . $e->getMessage());
    respond(["error" => "Có lỗi xử lý. Vui lòng thử lại."], 500);
}
