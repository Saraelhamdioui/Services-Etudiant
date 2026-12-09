<?php
namespace App\Core;
use PDO;
final class PdoDatabase implements Database {
    public function __construct(private PDO $pdo) {}
    public static function connect(array $config): self {
        $dsn=sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$config['host'],$config['port'],$config['database']);
        return new self(new PDO($dsn,$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]));
    }
    public function all(string $sql,array $params=[]):array { $stmt=$this->pdo->prepare($sql); $stmt->execute($params); return $stmt->fetchAll(); }
    public function execute(string $sql,array $params=[]):void { $stmt=$this->pdo->prepare($sql); $stmt->execute($params); }
    public function insert(string $sql,array $params=[]):int { $stmt=$this->pdo->prepare($sql); $stmt->execute($params); return (int)$this->pdo->lastInsertId(); }
    public function transaction(callable $work):mixed {
        $this->pdo->beginTransaction();
        try { $result=$work($this); $this->pdo->commit(); return $result; }
        catch(\Throwable $error) { if($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $error; }
    }
}
