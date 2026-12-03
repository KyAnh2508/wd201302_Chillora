<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\OrderModel;

final class OrderController
{
    public function __construct(private \PDO $db)
    {
    }

    public function index(?int $userId = null, bool $includeItems = false): array
    {
        $orders = (new OrderModel($this->db))->list($userId);
        return array_map(
            fn(array $order): array => orderRow($this->db, $order, $includeItems),
            $orders,
        );
    }
}