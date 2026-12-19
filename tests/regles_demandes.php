<?php
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\ReglesDemande;
use App\Models\Demande;
use App\Core\Database;

function check(bool $ok,string $label):void {
    if(!$ok) throw new RuntimeException('FAIL: '.$label);
    echo "PASS: $label\n";
}
function blocked(callable $fn,string $label,string $expected=''):void {
    try { $fn(); } catch(DomainException $e) {
        check($expected===''||str_contains($e->getMessage(),$expected),$label);
        return;
    }
    throw new RuntimeException('FAIL: '.$label);
}
$records=[
 ['libelle'=>'2025-2026','inscrit'=>1,'jury_valide'=>1,'s1_suivi'=>1,'s1_resultats'=>1,'s2_suivi'=>1,'s2_resultats'=>1],
 ['libelle'=>'2026-2027','inscrit'=>1,'jury_valide'=>0,'s1_suivi'=>1,'s1_resultats'=>1,'s2_suivi'=>0,'s2_resultats'=>0],
];
$r=$records; $r[1]['inscrit']=0;
ReglesDemande::validate('SCOLARITE',['annee_universitaire'=>'2026-2027'],$records); check(true,'Scolarité : inscrit');
blocked(fn()=>ReglesDemande::validate('SCOLARITE',['annee_universitaire'=>'2026-2027'],$r),'Scolarité : non inscrit');
blocked(fn()=>ReglesDemande::validate('SCOLARITE',['annee_universitaire'=>'2024-2025'],$records),'Scolarité : année inconnue');
ReglesDemande::validate('REUSSITE',['annee_universitaire'=>'2025-2026'],$records); check(true,'Réussite : jury validé');
blocked(fn()=>ReglesDemande::validate('REUSSITE',['annee_universitaire'=>'2026-2027'],$records),'Réussite : jury non validé');
ReglesDemande::validate('NOTES',['type_releve'=>'SEMESTRE','annee_universitaire'=>'2026-2027','semestre'=>'S1'],$records); check(true,'Notes : semestre suivi et publié');
blocked(fn()=>ReglesDemande::validate('NOTES',['type_releve'=>'SEMESTRE','annee_universitaire'=>'2026-2027','semestre'=>'S2'],$records),'Notes : semestre non suivi');
$r=$records; $r[1]['s1_resultats']=0;
blocked(fn()=>ReglesDemande::validate('NOTES',['type_releve'=>'SEMESTRE','annee_universitaire'=>'2026-2027','semestre'=>'S1'],$r),'Notes : résultats non publiés');
blocked(fn()=>ReglesDemande::validate('NOTES',['type_releve'=>'COMPLET'],$r),'Notes : complet avec résultats manquants');
ReglesDemande::validate('NOTES',['type_releve'=>'ANNEE','annee_universitaire'=>'2025-2026'],$records); check(true,'Notes : année complète');
blocked(fn()=>ReglesDemande::validate('NOTES',['type_releve'=>'ANNEE','annee_universitaire'=>'2026-2027'],$records),'Notes : année incomplète');
ReglesDemande::validate('NOTES',['type_releve'=>'COMPLET'],$records); check(true,'Notes : tous les semestres suivis publiés');
$stage=['encadrant_entreprise'=>'Amina Test','fonction_encadrant'=>'Ingénieure','telephone_encadrant'=>'0600000000','email_encadrant'=>'test@example.test','encadrant_ensa'=>'Encadrant Démo','annee_universitaire'=>'2026-2027','date_debut'=>'2027-06-01','date_fin'=>'2027-08-01','sujet_stage'=>'Application web','entreprise'=>'Entreprise Démo','adresse_entreprise'=>'Tétouan'];
ReglesDemande::validate('CONVENTION',$stage,[]); check(true,'Convention : complète et dates cohérentes');
blocked(fn()=>ReglesDemande::validate('CONVENTION',array_replace($stage,['date_fin'=>'2027-05-01']),[]),'Convention : dates incohérentes');
blocked(fn()=>ReglesDemande::validate('CONVENTION',array_replace($stage,['entreprise'=>'']),[]),'Convention : entreprise manquante');
check(ReglesDemande::signature('SCOLARITE',['annee_universitaire'=>'2026-2027'])===ReglesDemande::signature('SCOLARITE',[],'2026-12-16 12:00:00'),'Doublon scolarité : ancienne demande sans année');
check(ReglesDemande::signature('NOTES',['type_releve'=>'SEMESTRE','annee_universitaire'=>'2026-2027','semestre'=>'S1'])!==ReglesDemande::signature('NOTES',['type_releve'=>'SEMESTRE','annee_universitaire'=>'2026-2027','semestre'=>'S2']),'Semestres différents : demandes différentes');
check(ReglesDemande::signature('CONVENTION',$stage)===ReglesDemande::signature('CONVENTION',array_replace($stage,['sujet_stage'=>'  APPLICATION   WEB  '])),'Doublon : espaces et casse normalisés');

final class RuleTestDB implements Database {
    public array $pending=[];
    public int $inserts=0;
    public bool $locked=false;
    public bool $transaction=false;
    public function __construct(private array $records) {}
    public function all(string $sql,array $params=[]):array {
        if(str_contains($sql,'FROM champs_types_documents WHERE')) return [['id_champ'=>99,'id_type_document'=>1,'code_champ'=>'annee_universitaire','libelle'=>'Année universitaire','type_valeur'=>'SELECT','obligatoire'=>1]];
        if(str_contains($sql,'FROM dossiers_academiques')) return $this->records;
        if(str_contains($sql,'FROM demandes d LEFT JOIN')) {
            check($this->locked&&$this->transaction,'Recherche de doublon après verrouillage');
            check(str_contains($sql,"d.statut IN ('EN_ATTENTE','ACCEPTEE')"),'Seules les demandes en cours sont bloquées');
            return $this->pending;
        }
        throw new RuntimeException('Unexpected SQL: '.$sql);
    }
    public function execute(string $sql,array $params=[]):void {
        if(str_starts_with($sql,'UPDATE etudiants SET')) $this->locked=true;
    }
    public function insert(string $sql,array $params=[]):int { return ++$this->inserts; }
    public function transaction(callable $work):mixed {
        $this->transaction=true;
        $this->locked=false;
        try { return $work($this); } finally { $this->transaction=false; }
    }
}
$db=new RuleTestDB($records);
$model=new Demande($db);
$type=['id_type_document'=>1,'id_service'=>1,'code'=>'SCOLARITE'];
$db->pending=[['id_demande'=>10,'date_depot'=>'2026-12-16 00:00:00','code_champ'=>'annee_universitaire','valeur'=>'2026-2027']];
blocked(fn()=>$model->create(1,$type,[99=>'2026-2027']),'Demande identique en cours rejetée','DEM-2026-000010');
check($db->inserts===0,'Aucun enregistrement lors du refus');
$model->create(1,$type,[99=>'2025-2026']);
check($db->inserts===1,'Autre année acceptée');
$db->pending=[];
$model->create(1,$type,[99=>'2026-2027']);
check($db->inserts===2,'Nouvelle demande après traitement autorisée');
echo "Tous les contrôles métier sont passés.\n";
