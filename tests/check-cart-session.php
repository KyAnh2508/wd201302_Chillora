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
$db->exec(
    "CREATE TABLE san_pham (id_san_pham INTEGER PRIMARY KEY, trang_thai TEXT, gia_ban INTEGER, ten_san_pham TEXT)",
);
$db->exec(
    "INSERT INTO san_pham VALUES (1, 'hien', 120000, 'Board game'), (2, 'hien', 80000, 'Card game'), (3, 'an', 50000, 'Hidden game')",
);
$_SESSION = [];
$cart = new App\Models\CartModel();

$cart->replaceSessionItems(
    pricedItems($db, ["items" => [["id" => 1, "qty" => 2]]])["rows"],
);
check(
    $cart->sessionItems() === [["id" => 1, "qty" => 2]],
    "Initial cart quantity was not saved to the PHP session.",
);

$cart->replaceSessionItems(
    pricedItems($db, ["items" => [["id" => 1, "qty" => 3]]])["rows"],
);
check(
    $cart->sessionItems() === [["id" => 1, "qty" => 3]],
    "Increasing quantity did not update the PHP session.",
);

$cart->replaceSessionItems(
    pricedItems($db, ["items" => [["id" => 1, "qty" => 2]]])["rows"],
);
check(
    $cart->sessionItems() === [["id" => 1, "qty" => 2]],
    "Decreasing quantity did not update the PHP session.",
);

$cart->replaceSessionItems(
    pricedItems(
        $db,
        [
            "items" => [
                ["id" => 1, "qty" => 2],
                ["id" => 2, "qty" => 1],
            ],
        ],
    )["rows"],
);
$remaining = array_values(
    array_filter($cart->sessionItems(), static fn(array $item): bool => $item["id"] !== 1),
);
$cart->replaceSessionItems($remaining);
check(
    $cart->sessionItems() === [["id" => 2, "qty" => 1]],
    "Removing an item changed or removed other session cart items.",
);
$cart->clearSession();
check($cart->sessionItems() === [], "Clearing the session cart failed.");

foreach (
    [
        [["id" => 1, "qty" => 100]],
        [["id" => 1, "qty" => 1], ["id" => 1, "qty" => 2]],
        [["id" => 3, "qty" => 1]],
    ]
    as $invalidItems
) {
    try {
        pricedItems($db, ["items" => $invalidItems]);
        throw new RuntimeException("Invalid cart item was accepted.");
    } catch (ApiError) {
    }
}

echo "PASS: PHP session cart increase, decrease, removal, and item validation.\n";
