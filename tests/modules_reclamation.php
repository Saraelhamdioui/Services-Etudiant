<?php
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\{ComplaintService,DemandeService};
use App\Models\Demande;
use App\Core\Database;
function check(bool $ok,string $label):void {
    if(!$ok) throw new RuntimeException('FAIL: '.$label);
    echo "PASS: $label\n";
}
function blocked(callable $fn,string $label):void {
    try {$fn();} catch(InvalidArgumentException|DomainException $e){check(true,$label);return;}
    throw new RuntimeException('FAIL: '.$label);
}
check(ComplaintService::resolveSubject('RETARD','')==='Retard de traitement','Objet automatique');
check(ComplaintService::resolveSubject('ERREUR','Objet falsifié')==='Erreur dans le dossier','Objet manuel ignoré sauf Autre');
check(ComplaintService::resolveSubject('AUTRE','  Problème de dossier  ')==='Problème de dossier','Autre personnalisé');
blocked(fn()=>ComplaintService::resolveSubject('AUTRE',''),'Autre exige un objet');
blocked(fn()=>ComplaintService::resolveSubject('INCONNU','Test'),'Motif inconnu refusé');

final class ModuleTestDB implements Database {
    public int $inserts=0;
    public function all(string $sql,array $params=[]):array {
        if(str_contains($sql,'FROM champs_types_documents')) return [
            ['id_champ'=>1,'id_type_document'=>3,'code_champ'=>'type_releve','libelle'=>'Type','type_valeur'=>'SELECT','obligatoire'=>1],
            ['id_champ'=>2,'id_type_document'=>3,'code_champ'=>'annee_universitaire','libelle'=>'Année','type_valeur'=>'SELECT','obligatoire'=>0],
            ['id_champ'=>3,'id_type_document'=>3,'code_champ'=>'semestre','libelle'=>'Semestre','type_valeur'=>'SELECT','obligatoire'=>0],
            ['id_champ'=>4,'id_type_document'=>3,'code_champ'=>'nom_module','libelle'=>'Module','type_valeur'=>'SELECT','obligatoire'=>0],
        ];
        if(str_contains($sql,'FROM modules_suivis')) {
            check($params===[1],'Recherche limitée à l’étudiant');
            return [['annee'=>'2026-2027','semestre'=>'S1','programme'=>'GI','semestre_cycle'=>1,'module'=>'Réseaux informatiques']];
        }
        if(str_contains($sql,'FROM dossiers_academiques')) return [['libelle'=>'2026-2027','inscrit'=>1,'jury_valide'=>0,'s1_suivi'=>1,'s1_resultats'=>1,'s2_suivi'=>1,'s2_resultats'=>1]];
        if(str_contains($sql,'FROM demandes d LEFT JOIN')) return [];
        throw new RuntimeException('Unexpected query '.$sql);
    }
    public function execute(string $sql,array $params=[]):void {}
    public function insert(string $sql,array $params=[]):int {return ++$this->inserts;}
    public function transaction(callable $work):mixed {return $work($this);}
}
$db=new ModuleTestDB();
$model=new Demande($db); $service=new DemandeService($model);
$fields=$service->champs()[3];
$posted=['type_releve'=>'MODULE','annee_universitaire'=>'2026-2027','semestre'=>'S1','nom_module'=>'Réseaux informatiques'];
$options=['type_releve'=>['MODULE'],'annee_universitaire'=>['2026-2027'],'semestre'=>['S1','S2'],'nom_module'=>['Réseaux informatiques']];
$type=['id_type_document'=>3,'id_service'=>1,'code'=>'NOTES'];
[$errors,$values]=$service->validateFields($fields,$posted,$options,'NOTES');
check(!$errors,'Module de la sélection accepté');
[$errors]=$service->validateFields($fields,array_replace($posted,['nom_module'=>'Béton armé']),$options,'NOTES');
check(isset($errors['nom_module']),'Module hors catalogue refusé avant insertion');
blocked(fn()=>$model->create(1,$type,array_replace($values,[4=>'Béton armé'])),'Module falsifié rejeté à insertion');
blocked(fn()=>$model->create(1,$type,array_replace($values,[3=>'S2'])),'Module déplacé vers un autre semestre rejeté');
check($db->inserts===0,'Demandes non autorisées non enregistrées');
$model->create(1,$type,$values);
check($db->inserts===1,'Module autorisé enregistré');
