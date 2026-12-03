<?php
declare(strict_types=1);

namespace App\Support;

final class ProductImage
{
    private const PREFIX = "assets/uploads/";
    private const DIRECTORY = __DIR__ . "/../../assets/uploads/";

    public static function write(mixed $encoded): ?string
    {
        if ($encoded === null || $encoded === "") {
            return null;
        }
        if (!is_string($encoded) || strlen($encoded) > 2796204) {
            \fail("Ảnh tối đa 2 MB.", 413);
        }
        $bytes = base64_decode($encoded, true);
        if ($bytes === false || strlen($bytes) > 2097152) {
            \fail("Dữ liệu ảnh không hợp lệ.");
        }
        $info = @getimagesizefromstring($bytes);
        $suffix = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => ".jpg",
            IMAGETYPE_PNG => ".png",
            IMAGETYPE_WEBP => ".webp",
            default => null,
        };
        if ($suffix === null || $info[0] > 6000 || $info[1] > 6000) {
            \fail("Chỉ nhận JPEG, PNG hoặc WebP tối đa 6000 × 6000 pixel.");
        }
        if (!is_dir(self::DIRECTORY) && !@mkdir(self::DIRECTORY, 0755, true) && !is_dir(self::DIRECTORY)) {
            \fail("Không tạo được thư mục ảnh.", 500);
        }

        $name = bin2hex(random_bytes(16)) . $suffix;
        if (@file_put_contents(self::DIRECTORY . $name, $bytes) !== strlen($bytes)) {
            self::remove(self::PREFIX . $name);
            \fail("Không lưu được file ảnh.", 500);
        }
        return self::PREFIX . $name;
    }

    public static function remove(?string $path): void
    {
        if ($path !== null && preg_match('#^assets/uploads/([a-f0-9]{32}\.(?:jpg|png|webp))$#D', $path, $matches)) {
            $file = self::DIRECTORY . $matches[1];
            if (is_file($file) && !@unlink($file)) {
                error_log("Chillora: could not remove product image " . $matches[1]);
            }
        }
    }
}