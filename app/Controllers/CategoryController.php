<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Models\CategoryModel;

final class CategoryController
{
    public function __construct(private CategoryModel $categories)
    {
    }

    public function create(array $body): int
    {
        return $this->categories->create(text($body, "name", 100));
    }

    public function update(array $body): void
    {
        $this->categories->rename(num($body, "id", 1), text($body, "name", 100));
    }

    public function delete(int $id): void
    {
        $this->categories->delete($id);
    }
}
