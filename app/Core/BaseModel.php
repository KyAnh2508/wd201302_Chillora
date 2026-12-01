<?php
declare(strict_types=1);
namespace App\Core;
// [T01,T02,T05] Phụ trách theo phân công: Võ Dũng | Chạy query có tham số; các Model kế thừa thay vì mở PDO riêng.
abstract class BaseModel
{
    protected \PDO $db;
    public function __construct(?\PDO $connection = null)
    {
        $this->db = $connection ?? Database::connection();
    }
    protected function run(string $sql, array $params = []): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s;
    }
    protected function rows(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }
    protected function row(string $sql, array $params = []): ?array
    {
        $r = $this->run($sql, $params)->fetch();
        return $r === false ? null : $r;
    }
}
