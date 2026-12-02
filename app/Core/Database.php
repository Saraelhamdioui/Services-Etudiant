<?php
namespace App\Core;
interface Database {
    public function all(string $sql, array $params=[]): array;
    public function execute(string $sql, array $params=[]): void;
}
