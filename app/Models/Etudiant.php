<?php
namespace App\Models;
use App\Core\Database;
final class Etudiant {
    public function __construct(private Database $db) {}
    public function identify(string $email,string $apogee,string $cin):?array {
        return $this->db->all('SELECT id_etudiant,nom,prenom,filiere,email,numero_apogee,cin FROM etudiants WHERE email=? AND numero_apogee=? AND cin=?', [strtolower($email),$apogee,strtoupper($cin)])[0]??null;
    }
    public function find(int $id):?array {
        return $this->db->all('SELECT id_etudiant,nom,prenom,filiere,email,numero_apogee,cin FROM etudiants WHERE id_etudiant=?',[$id])[0]??null;
    }
}
