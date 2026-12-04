<?php
declare(strict_types=1);
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}

require dirname(__DIR__) . "/app/bootstrap.php";
require dirname(__DIR__) . "/app/Support/api_helpers.php";

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$db = new PDO("sqlite::memory:");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE nguoi_dung (id_nguoi_dung INTEGER PRIMARY KEY)");
$db->exec(
    "CREATE TABLE san_pham (id_san_pham INTEGER PRIMARY KEY, trang_thai TEXT NOT NULL)",
);
$db->exec(
    "CREATE TABLE gio_hang (id_nguoi_dung INTEGER, id_san_pham INTEGER, so_luong INTEGER, PRIMARY KEY(id_nguoi_dung, id_san_pham))",
);
$db->exec("INSERT INTO nguoi_dung VALUES (1), (2)");
$db->exec(
    "INSERT INTO san_pham VALUES (1, 'hien'), (2, 'hien'), (3, 'hien'), (4, 'an')",
);
$db->exec("INSERT INTO gio_hang VALUES (1, 1, 3), (1, 3, 98)");
$_SESSION = [];
$cart = new App\Models\CartModel($db);
$cart->replaceSessionItems([
    ["id" => 1, "qty" => 2],
    ["id" => 2, "qty" => 4],
    ["id" => 3, "qty" => 5],
    ["id" => 4, "qty" => 1],
]);

$cart->mergeSessionIntoUser(1);
check(
    $cart->itemsForUser(1) === [
        ["id" => 1, "qty" => 5],
        ["id" => 2, "qty" => 4],
        ["id" => 3, "qty" => 99],
    ],
    "Guest cart was not merged with the account cart correctly.",
);
check($cart->sessionItems() === [], "Guest session cart was not cleared after merge.");
$cart->mergeSessionIntoUser(1);
check(
    $cart->itemsForUser(1) === [
        ["id" => 1, "qty" => 5],
        ["id" => 2, "qty" => 4],
        ["id" => 3, "qty" => 99],
    ],
    "A repeated login duplicated the merged cart.",
);

$products = $db->prepare("INSERT INTO san_pham VALUES (?, 'hien')");
for ($id = 10; $id <= 110; $id++) {
    $products->execute([$id]);
}
$accountItems = $db->prepare("INSERT INTO gio_hang VALUES (2, ?, 1)");
for ($id = 10; $id < 110; $id++) {
    $accountItems->execute([$id]);
}
$cart->replaceSessionItems([["id" => 110, "qty" => 1]]);
try {
    $cart->mergeSessionIntoUser(2);
    throw new RuntimeException("A merge exceeding 100 products was accepted.");
} catch (ApiError) {
}
check(
    count($cart->itemsForUser(2)) === 100,
    "The account cart changed after a rejected merge.",
);
check(
    $cart->sessionItems() === [["id" => 110, "qty" => 1]],
    "The guest cart was lost after a rejected merge.",
);

echo "PASS: Account-cart merge, quantity caps, hidden items, and overflow handling.\n";
