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
        $id = num($body, "id", 1);
        if (!$this->categories->rename($id, text($body, "name", 100))) {
            fail("Không tìm thấy danh mục.", 404);
        }
    }

    public function delete(int $id): void
    {
        $this->categories->delete($id);
    }
}
