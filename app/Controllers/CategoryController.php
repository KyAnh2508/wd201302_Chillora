<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\CategoryModel;

final class CategoryController
{
    public function __construct(private CategoryModel $categories)
    {
    }

    public function create(array $body): void
    {
        $this->categories->create(text($body, "name", 100));
    }

    public function update(array $body): void
    {
        $this->categories->rename(num($body, "id", 1), text($body, "name", 100));
    }

    public function delete(int $id): void
    {
        try {
            $deleted = $this->categories->delete($id);
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1451) {
                fail("Danh mục đang có sản phẩm.", 409);
            }
            throw $error;
        }
        if (!$deleted) {
            fail("Không tìm thấy danh mục.", 404);
        }
    }
}
