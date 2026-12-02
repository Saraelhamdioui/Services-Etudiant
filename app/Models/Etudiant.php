<?php
namespace App\Models;
use App\Core\Database;
final class Etudiant {
    public function __construct(private Database $db) {}
    public function identify(string $email,string $apogee,string $cin):?array {
        return $this->db->all('SELECT id_etudiant,nom,prenom,filiere FROM etudiants WHERE email=? AND numero_apogee=? AND cin=?', [strtolower($email),$apogee,strtoupper($cin)])[0]??null;
    }
}
