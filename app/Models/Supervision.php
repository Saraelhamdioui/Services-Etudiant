<?php
namespace App\Models;
use App\Core\Database;
/** Requêtes en lecture seule utilisées par l'espace SuperAdmin (supervision globale). */
final class Supervision {
    public const PER_PAGE=15;
    public const DEMANDE_STATUTS=['EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE'];
    public const RECLAMATION_STATUTS=['EN_ATTENTE','EN_COURS','TRAITEE'];
    public function __construct(private Database $db) {}

    /** Motif LIKE sûr : % _ et ! de la saisie sont échappés avec le caractère « ! ». */
    private static function like(string $text):string { return '%'.str_replace(['!','%','_'],['!!','!%','!_'],$text).'%'; }
    private function one(string $sql,array $params=[]):?array { return $this->db->all($sql,$params)[0]??null; }
    private function count(string $sql,array $params=[]):int { return (int)($this->one($sql,$params)['n']??0); }

    /** Exécute une requête paginée. LIMIT/OFFSET reçoivent des entiers contrôlés, jamais la saisie brute. */
    private function paged(string $select,string $from,array $where,array $params,string $order,int $page):array {
        $clause=$where?' WHERE '.implode(' AND ',$where):'';
        $total=$this->count('SELECT COUNT(*) AS n FROM '.$from.$clause,$params);
        $pages=max(1,(int)ceil($total/self::PER_PAGE)); $page=min(max($page,1),$pages);
        $rows=$this->db->all('SELECT '.$select.' FROM '.$from.$clause.' ORDER BY '.$order.' LIMIT '.self::PER_PAGE.' OFFSET '.(($page-1)*self::PER_PAGE),$params);
        return ['rows'=>$rows,'total'=>$total,'page'=>$page,'pages'=>$pages,'perPage'=>self::PER_PAGE];
    }
    private static function validDate(string $value):bool {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$value,$m)===1&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
    }

    // ---------- Données de référence ----------
    public function services():array { return $this->db->all('SELECT id_service,code,nom FROM services ORDER BY nom'); }
    public function comptes():array { return $this->db->all('SELECT id_compte,login FROM comptes_internes ORDER BY login'); }
    public function actionCodes():array { return array_column($this->db->all('SELECT DISTINCT action_code FROM historique_actions ORDER BY action_code'),'action_code'); }

    // ---------- Tableau de bord ----------
    public function statsServices():array { return $this->db->all('SELECT * FROM v_statistiques_services ORDER BY nom'); }
    public function reclamationsParStatut():array {
        $out=['EN_ATTENTE'=>0,'EN_COURS'=>0,'TRAITEE'=>0];
        foreach($this->db->all('SELECT statut,COUNT(*) AS n FROM reclamations GROUP BY statut') as $r)$out[$r['statut']]=(int)$r['n'];
        return $out;
    }
    public function reclamationsParService():array {
        return $this->db->all("SELECT s.id_service,COUNT(r.id_reclamation) AS total,
            SUM(CASE WHEN r.statut IN ('EN_ATTENTE','EN_COURS') THEN 1 ELSE 0 END) AS ouvertes
            FROM services s LEFT JOIN demandes d ON d.id_service=s.id_service LEFT JOIN reclamations r ON r.id_demande=d.id_demande
            GROUP BY s.id_service");
    }
    public function agentsParService():array {
        return $this->db->all("SELECT s.id_service,
            SUM(CASE WHEN c.actif=1 THEN 1 ELSE 0 END) AS actifs,
            SUM(CASE WHEN c.actif=0 THEN 1 ELSE 0 END) AS inactifs
            FROM services s LEFT JOIN comptes_internes c ON c.id_service=s.id_service AND c.role_compte='AGENT' AND c.archive_le IS NULL
            GROUP BY s.id_service");
    }
    public function notificationsParStatut():array {
        $out=['EN_ATTENTE'=>0,'ENVOYEE'=>0,'ECHEC'=>0];
        foreach($this->db->all('SELECT statut_envoi,COUNT(*) AS n FROM notifications GROUP BY statut_envoi') as $r)$out[$r['statut_envoi']]=(int)$r['n'];
        return $out;
    }

    public function dernieresNotifications(int $limit=8):array {
        return $this->db->all('SELECT id_notification,id_demande,id_reclamation,categorie,destinataire,statut_envoi,date_envoi FROM notifications ORDER BY id_notification DESC LIMIT '.max(1,$limit));
    }

    // ---------- Demandes ----------
    public function demandes(array $f,int $page):array {
        $where=[];$p=[];
        if(in_array($f['statut'],self::DEMANDE_STATUTS,true)){$where[]='statut=?';$p[]=$f['statut'];}
        if($f['service']>0){$where[]='id_service=?';$p[]=(string)$f['service'];}
        if($f['q']!==''){
            $sql="(document LIKE ? ESCAPE '!' OR numero_apogee LIKE ? ESCAPE '!' OR service LIKE ? ESCAPE '!'";
            array_push($p,self::like($f['q']),self::like($f['q']),self::like($f['q']));
            if(ctype_digit($f['q'])&&strlen($f['q'])<=9){$sql.=' OR id_demande=?';$p[]=$f['q'];}
            $where[]=$sql.')';
        }
        return $this->paged('id_demande,document,numero_apogee,service,statut,date_depot','v_demandes',$where,$p,'date_depot DESC, id_demande DESC',$page);
    }
    public function demande(int $id):?array {
        return $this->one('SELECT v.*,e.nom,e.prenom,e.filiere FROM v_demandes v JOIN etudiants e ON e.id_etudiant=v.id_etudiant WHERE v.id_demande=?',[(string)$id]);
    }
    public function champsDemande(int $id):array {
        return $this->db->all('SELECT c.libelle,v.valeur FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE v.id_demande=? ORDER BY c.id_champ',[(string)$id]);
    }
    public function decision(int $id):?array {
        return $this->one('SELECT x.decision,x.motif_refus,x.date_decision,a.prenom AS agent_prenom,a.nom AS agent_nom,a.login AS agent_login FROM decisions_demandes x JOIN comptes_internes a ON a.id_compte=x.id_agent WHERE x.id_demande=?',[(string)$id]);
    }
    public function documentGenere(int $id):?array {
        return $this->one('SELECT g.date_generation,g.empreinte,m.nom AS modele,m.version_modele,a.prenom AS agent_prenom,a.nom AS agent_nom FROM documents_generes g JOIN modeles_documents m ON m.id_modele=g.id_modele JOIN comptes_internes a ON a.id_compte=g.id_agent_generateur WHERE g.id_demande=?',[(string)$id]);
    }
    public function notificationsDemande(int $id):array {
        return $this->db->all('SELECT categorie,destinataire,statut_envoi,date_envoi FROM notifications WHERE id_demande=? ORDER BY id_notification',[(string)$id]);
    }
    public function reclamationsDemande(int $id):array {
        return $this->db->all('SELECT id_reclamation,objet,statut,date_depot FROM reclamations WHERE id_demande=? ORDER BY date_depot DESC, id_reclamation DESC',[(string)$id]);
    }

    // ---------- Historique des décisions ----------
    public function historique(array $f,int $page):array {
        $where=[];$p=[];
        if(in_array($f['decision'],['ACCEPTEE','REFUSEE'],true)){$where[]='x.decision=?';$p[]=$f['decision'];}
        if($f['service']>0){$where[]='d.id_service=?';$p[]=(string)$f['service'];}
        if($f['q']!==''){
            $sql="(d.document LIKE ? ESCAPE '!' OR d.numero_apogee LIKE ? ESCAPE '!' OR a.login LIKE ? ESCAPE '!'";
            array_push($p,self::like($f['q']),self::like($f['q']),self::like($f['q']));
            if(ctype_digit($f['q'])&&strlen($f['q'])<=9){$sql.=' OR x.id_demande=?';$p[]=$f['q'];}
            $where[]=$sql.')';
        }
        return $this->paged('x.id_demande,d.document,d.numero_apogee,d.service,d.statut,x.decision,x.motif_refus,x.date_decision,a.prenom AS agent_prenom,a.nom AS agent_nom',
            'decisions_demandes x JOIN v_demandes d ON d.id_demande=x.id_demande JOIN comptes_internes a ON a.id_compte=x.id_agent',$where,$p,'x.date_decision DESC, x.id_demande DESC',$page);
    }

    // ---------- Réclamations ----------
    public function reclamations(array $f,int $page):array {
        $where=[];$p=[];
        if(in_array($f['statut'],self::RECLAMATION_STATUTS,true)){$where[]='r.statut=?';$p[]=$f['statut'];}
        if($f['service']>0){$where[]='d.id_service=?';$p[]=(string)$f['service'];}
        if($f['q']!==''){
            $sql="(r.objet LIKE ? ESCAPE '!' OR d.numero_apogee LIKE ? ESCAPE '!' OR d.document LIKE ? ESCAPE '!'";
            array_push($p,self::like($f['q']),self::like($f['q']),self::like($f['q']));
            if(ctype_digit($f['q'])&&strlen($f['q'])<=9){$sql.=' OR r.id_reclamation=? OR r.id_demande=?';$p[]=$f['q'];$p[]=$f['q'];}
            $where[]=$sql.')';
        }
        return $this->paged('r.id_reclamation,r.id_demande,r.objet,r.statut,r.date_depot,d.document,d.service,d.numero_apogee',
            'reclamations r JOIN v_demandes d ON d.id_demande=r.id_demande',$where,$p,'r.date_depot DESC, r.id_reclamation DESC',$page);
    }
    public function reclamation(int $id):?array {
        return $this->one('SELECT r.id_reclamation,r.id_demande,r.id_agent_prise_en_charge,r.objet,r.motif,r.description,r.statut,r.date_depot,r.date_traitement,d.document,d.service,d.numero_apogee,d.statut AS statut_demande,e.nom,e.prenom,e.filiere FROM reclamations r JOIN v_demandes d ON d.id_demande=r.id_demande JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE r.id_reclamation=?',[(string)$id]);
    }
    public function agent(int $id):?array { return $this->one('SELECT prenom,nom,login FROM comptes_internes WHERE id_compte=?',[(string)$id]); }
    public function reponse(int $id):?array {
        return $this->one('SELECT x.texte_reponse,x.date_reponse,a.prenom AS agent_prenom,a.nom AS agent_nom FROM reponses_reclamations x JOIN comptes_internes a ON a.id_compte=x.id_agent WHERE x.id_reclamation=?',[(string)$id]);
    }
    public function notificationsReclamation(int $id):array {
        return $this->db->all('SELECT categorie,destinataire,statut_envoi,date_envoi FROM notifications WHERE id_reclamation=? ORDER BY id_notification',[(string)$id]);
    }

    // ---------- Historique des activités ----------
    public function activites(array $f,int $page):array {
        $where=[];$p=[];
        if($f['compte']>0){$where[]='h.id_compte=?';$p[]=(string)$f['compte'];}
        if($f['action']!==''){$where[]='h.action_code=?';$p[]=$f['action'];}
        if(self::validDate($f['du'])){$where[]='h.date_action>=?';$p[]=$f['du'].' 00:00:00';}
        if(self::validDate($f['au'])){$where[]='h.date_action<?';$p[]=date('Y-m-d',strtotime($f['au'].' +1 day')).' 00:00:00';}
        return $this->paged('h.id_action,h.action_code,h.objet_type,h.objet_id,h.date_action,c.login,c.prenom,c.nom',
            'historique_actions h LEFT JOIN comptes_internes c ON c.id_compte=h.id_compte',$where,$p,'h.id_action DESC',$page);
    }
}
