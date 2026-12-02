<?php
namespace App\Models;
use App\Core\Database;
final class CompteInterne {
    public function __construct(private Database $db) {}
    public function byLogin(string $login):?array { return $this->find('c.login = ?',[$login]); }
    public function byId(int $id):?array { return $this->find('c.id_compte = ?',[$id]); }
    private function find(string $condition,array $params):?array {
        return $this->db->all('SELECT c.*, s.nom AS service, s.actif AS service_actif FROM comptes_internes c LEFT JOIN services s ON s.id_service=c.id_service WHERE '.$condition,$params)[0]??null;
    }
}
