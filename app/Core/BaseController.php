<?php
declare(strict_types=1);
namespace App\Core;
// [GD1-LAYOUT] Phụ trách: Kỳ Anh | Ghép page vào layout chung; ShopController/AdminController không lặp header/footer.
abstract class BaseController
{
    protected function view(
        string $page,
        array $data = [],
        string $layout = "shop",
    ): void {
        $root = realpath(__DIR__ . "/../Views");
        $file = realpath($root . "/" . $page . ".php");
        if (!$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException("Không tìm thấy view.");
        }
        if (!in_array($layout, ["shop", "admin"], true)) {
            throw new \RuntimeException("Layout không hợp lệ.");
        }
        extract($data, EXTR_SKIP);
        $pageFile = $file;
        require $root . "/" . $layout . "/layouts/main.php";
    }
    protected static function escape(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            "UTF-8",
        );
    }
}
