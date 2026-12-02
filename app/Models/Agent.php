<?php
namespace App\Models;
use App\Core\Database;
final class Agent {
    public function __construct(private Database $db) {}
    public function all(): array {
        return $this->db->all("SELECT c.id_compte,c.login,c.nom,c.prenom,c.email,c.actif,c.id_service,c.archive_le,s.nom AS service FROM comptes_internes c JOIN services s ON c.id_service=s.id_service WHERE c.role_compte='AGENT' AND c.archive_le IS NULL ORDER BY c.nom,c.prenom");
    }
    public function find(int $id): ?array {
        return $this->db->all("SELECT id_compte,login,nom,prenom,email,id_service,actif,archive_le FROM comptes_internes WHERE id_compte=? AND role_compte='AGENT' AND archive_le IS NULL",[$id])[0]??null;
    }
    public function services(): array {return $this->db->all('SELECT id_service,nom FROM services WHERE actif=1 ORDER BY nom');}
    public function duplicate(string $login,string $email,int $id): bool {
        return (bool)$this->db->all('SELECT id_compte FROM comptes_internes WHERE (LOWER(login)=? OR LOWER(email)=?) AND id_compte<>?',[$login,$email,$id]);
    }
    public function create(array $a): int {
        $this->db->execute("INSERT INTO comptes_internes(id_service,nom,prenom,email,login,mot_de_passe_hash,role_compte) VALUES (?,?,?,?,?,?,'AGENT')",[$a['service'],$a['nom'],$a['prenom'],$a['email'],$a['login'],password_hash($a['password'],PASSWORD_DEFAULT)]);
        return (int)$this->db->all('SELECT id_compte FROM comptes_internes WHERE login=?',[$a['login']])[0]['id_compte'];
    }
    public function update(int $id,array $a): void {
        $sql='UPDATE comptes_internes SET id_service=?,nom=?,prenom=?,email=?,login=?';
        $params=[$a['service'],$a['nom'],$a['prenom'],$a['email'],$a['login']];
        if($a['password']!=='') {$sql.=',mot_de_passe_hash=?';$params[]=password_hash($a['password'],PASSWORD_DEFAULT);}
        $params[]=$id;$this->db->execute($sql." WHERE id_compte=? AND role_compte='AGENT' AND archive_le IS NULL",$params);
    }
    public function setActive(int $id,bool $active):void {
        $this->db->execute("UPDATE comptes_internes SET actif=? WHERE id_compte=? AND role_compte='AGENT' AND archive_le IS NULL",[(int)$active,$id]);
    }
    public function archive(int $id):void {
        $this->db->execute("UPDATE comptes_internes SET actif=0,archive_le=CURRENT_TIMESTAMP WHERE id_compte=? AND role_compte='AGENT' AND archive_le IS NULL",[$id]);
    }
}
