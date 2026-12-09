<?php
namespace App\Core;
interface Database {
    public function all(string $sql, array $params=[]): array;
    public function execute(string $sql, array $params=[]): void;
    public function insert(string $sql, array $params=[]): int;
    public function transaction(callable $work): mixed;
}
