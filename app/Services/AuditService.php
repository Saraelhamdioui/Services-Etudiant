<?php
namespace App\Services;
use App\Core\Database;
final class AuditService {
    public function __construct(private Database $db) {}
    public function record(int $id,string $action,?int $target=null,string $type='COMPTE'):void { $this->db->execute('INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id) VALUES (?,?,?,?)',[$id,$action,$type,$target??$id]); }
}
