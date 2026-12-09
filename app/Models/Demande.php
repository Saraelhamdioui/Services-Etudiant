<?php
namespace App\Models;
use App\Core\Database;
final class Demande {
    public function __construct(private Database $db) {}
    /** Types de documents proposés (table types_documents) avec le service qui les traite. */
    public function types():array {
        return $this->db->all('SELECT t.id_type_document,t.id_service,t.code,t.libelle,s.nom AS service FROM types_documents t JOIN services s ON s.id_service=t.id_service WHERE s.actif=1 ORDER BY t.id_type_document');
    }
    public function anneesUniversitaires():array { return $this->db->all('SELECT id_annee,libelle,est_courante FROM annees_universitaires WHERE actif=1 ORDER BY libelle DESC'); }
    public function anneeCourante():?array { return $this->db->all('SELECT id_annee,libelle FROM annees_universitaires WHERE actif=1 AND est_courante=1 ORDER BY id_annee DESC LIMIT 1')[0]??null; }
    public function encadrantsEnsa():array {
        return [
            ['nom' => 'Mohamed Yassin CHKOURI'],
            ['nom' => 'Yassin Alami'],
            ['nom' => 'Mohamad Amin'],
        ];
    }
    /** Champs complémentaires par type (table champs_types_documents), regroupés par id_type_document. */
    public function champsParType():array {
        $out=[];
        foreach($this->db->all("SELECT id_champ,id_type_document,code_champ,libelle,type_valeur,obligatoire FROM champs_types_documents WHERE SUBSTR(code_champ,1,7)<>'legacy_' ORDER BY id_champ") as $c) $out[(int)$c['id_type_document']][]=$c;
        return $out;
    }
    /** Enregistre la demande, ses valeurs et la trace d'audit en une seule transaction. Le service vient du type, jamais du navigateur. */
    public function create(int $idEtudiant,array $type,array $valeurs):int {
        return (int)$this->db->transaction(function(Database $db) use($idEtudiant,$type,$valeurs):int {
            $id=$db->insert('INSERT INTO demandes(id_etudiant,id_type_document,id_service) VALUES (?,?,?)',[$idEtudiant,(int)$type['id_type_document'],(int)$type['id_service']]);
            foreach($valeurs as $idChamp=>$valeur) $db->execute('INSERT INTO valeurs_champs_demandes(id_demande,id_champ,valeur) VALUES (?,?,?)',[$id,(int)$idChamp,$valeur]);
            $db->execute('INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id) VALUES (NULL,?,?,?)',['DEPOT_DEMANDE','DEMANDE',$id]);
            return $id;
        });
    }
    /** Une demande, uniquement si elle appartient à l'étudiant indiqué. */
    public function findForStudent(int $idDemande,int $idEtudiant):?array {
        return $this->db->all('SELECT id_demande,document,service,statut,date_depot FROM v_demandes WHERE id_demande=? AND id_etudiant=?',[$idDemande,$idEtudiant])[0]??null;
    }
}
