<?php
namespace App\Models;
use App\Core\Database;
use App\Services\ReglesDemande;
final class Demande {
    public function __construct(private Database $db) {}
    /** Types de documents proposés (table types_documents) avec le service qui les traite. */
    public function types():array {
        return $this->db->all('SELECT t.id_type_document,t.id_service,t.code,t.libelle,s.nom AS service FROM types_documents t JOIN services s ON s.id_service=t.id_service WHERE s.actif=1 ORDER BY t.id_type_document');
    }
    public function anneesUniversitaires():array { return $this->db->all('SELECT id_annee,libelle,est_courante FROM annees_universitaires WHERE actif=1 ORDER BY libelle DESC'); }
    public function anneeCourante():?array { return $this->db->all('SELECT id_annee,libelle FROM annees_universitaires WHERE actif=1 AND est_courante=1 ORDER BY id_annee DESC LIMIT 1')[0]??null; }
    public function modulesDisponibles(int $idEtudiant):array {
        return $this->db->all("SELECT a.libelle AS annee,s.semestre,m.programme,m.semestre_cycle,m.libelle AS module FROM modules_suivis s JOIN modules_catalogue m ON m.code_module=s.code_module JOIN annees_universitaires a ON a.id_annee=s.id_annee JOIN dossiers_academiques d ON d.id_etudiant=s.id_etudiant AND d.id_annee=s.id_annee WHERE s.id_etudiant=? AND a.actif=1 AND ((s.semestre='S1' AND d.s1_suivi=1 AND d.s1_resultats=1) OR (s.semestre='S2' AND d.s2_suivi=1 AND d.s2_resultats=1)) ORDER BY a.libelle DESC,s.semestre,m.code_module",[$idEtudiant]);
    }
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
            $db->execute('UPDATE etudiants SET id_etudiant=id_etudiant WHERE id_etudiant=?',[$idEtudiant]);
            $fields=[];
            foreach($this->champsParType()[(int)$type['id_type_document']]??[] as $field) {
                $key=(int)$field['id_champ'];
                if(isset($valeurs[$key])) $fields[$field['code_champ']]=$valeurs[$key];
            }
            $records=$type['code']==='CONVENTION'?[]:$db->all('SELECT a.libelle,d.inscrit,d.jury_valide,d.s1_suivi,d.s1_resultats,d.s2_suivi,d.s2_resultats FROM dossiers_academiques d JOIN annees_universitaires a ON a.id_annee=d.id_annee WHERE d.id_etudiant=?',[$idEtudiant]);
            ReglesDemande::validate($type['code'],$fields,$records);
            if($type['code']==='NOTES' && ($fields['type_releve']??'')==='MODULE') {
                $allowed=false;
                foreach($this->modulesDisponibles($idEtudiant) as $module) {
                    if($module['annee']===($fields['annee_universitaire']??'') && $module['semestre']===($fields['semestre']??'') && $module['module']===($fields['nom_module']??'')) { $allowed=true; break; }
                }
                if(!$allowed) throw new \DomainException('Ce module ne figure pas parmi vos modules suivis dont les résultats sont publiés.');
            }
            $signature=ReglesDemande::signature($type['code'],$fields);
            $pending=$db->all("SELECT d.id_demande,d.date_depot,c.code_champ,v.valeur FROM demandes d LEFT JOIN valeurs_champs_demandes v ON v.id_demande=d.id_demande LEFT JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE d.id_etudiant=? AND d.id_type_document=? AND d.statut IN ('EN_ATTENTE','ACCEPTEE')",[$idEtudiant,(int)$type['id_type_document']]);
            $existing=[];
            foreach($pending as $row) {
                $key=(int)$row['id_demande'];
                $existing[$key]['date']=$row['date_depot'];
                $existing[$key]['fields']??=[];
                if($row['code_champ']!==null) $existing[$key]['fields'][$row['code_champ']]=$row['valeur'];
            }
            foreach($existing as $idPending=>$previous) {
                if(ReglesDemande::signature($type['code'],$previous['fields'],$previous['date'])===$signature)
                    throw new \DomainException('Une demande identique est déjà en cours de traitement. Référence : '.\demande_reference($idPending,$previous['date']).'. Vous pouvez consulter son avancement dans Suivi.');
            }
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
