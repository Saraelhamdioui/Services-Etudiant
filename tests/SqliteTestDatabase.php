<?php
// Test adapter only: actual production connection is PDO MySQL.
use App\Core\Database;
final class SqliteTestDatabase implements Database {
    private function query(string $mode,string $sql,array $params):array {
        $p=proc_open(['python3',__DIR__.'/sqlite_bridge.py',$mode],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
        fwrite($pipes[0],json_encode(['sql'=>$sql,'params'=>$params]));fclose($pipes[0]);
        $out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);
        if(proc_close($p)!==0) throw new RuntimeException($err);
        return json_decode($out,true,512,JSON_THROW_ON_ERROR);
    }
    public function all(string $sql,array $params=[]):array{return $this->query('all',$sql,$params);}
    public function execute(string $sql,array $params=[]):void{$this->query('execute',$sql,$params);}
    public function insert(string $sql,array $params=[]):int{return (int)$this->query('insert',$sql,$params)[0];}
    // Adaptateur de test : chaque requête ouvre sa propre connexion, la transaction n'est donc pas atomique ici (elle l'est avec PdoDatabase/MySQL).
    public function transaction(callable $work):mixed{return $work($this);}
}
