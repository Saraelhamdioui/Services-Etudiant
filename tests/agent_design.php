<?php
require dirname(__DIR__).'/app/bootstrap.php';
$_SESSION=[];
function checkDesign(bool $ok,string $label):void {
    if(!$ok) throw new RuntimeException('FAIL: '.$label);
    echo "PASS: $label\n";
}
function renderDesign(string $template,string $route,array $data):string {
    $_GET=['page'=>$route];
    ob_start();
    try { view($template,$data); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
$user=['role_compte'=>'AGENT','id_compte'=>2,'nom'=>'Demo','prenom'=>'Scolarité','login'=>'agent','service'=>'Scolarité','id_service'=>1];
$labels=['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée'];
$common=['user'=>$user,'statusLabels'=>$labels];
$html=renderDesign('agent/dashboard','agent',$common+[
    'title'=>'Tableau de bord','section'=>'dashboard',
    'totals'=>['total'=>8,'en_attente'=>7,'acceptees'=>0,'refusees'=>0,'traitees'=>1],
    'byType'=>[['id_type_document'=>1,'libelle'=>'Attestation de scolarité','total'=>3,'en_attente'=>2,'acceptees'=>0,'refusees'=>0,'traitees'=>1]]
]);
checkDesign(str_contains($html,'class="portal-agent"') && substr_count($html,'/assets/agent.css')===1,'Thème agent chargé une seule fois');
checkDesign(substr_count($html,'stat stat-link')===5 && str_contains($html,'agent-demandes&amp;statut=EN_ATTENTE'),'Indicateurs cliquables');
checkDesign(str_contains($html,'38 %') && str_contains($html,'<progress'),'Répartition calculée');
checkDesign(str_contains($html,'aria-current="page"') && str_contains($html,'agent-reclamations') && str_contains($html,'agent-historique'),'Navigation commune');
$row=['id_demande'=>10,'date_depot'=>'2026-12-19 20:26:00','nom'=>'El Khatib','prenom'=>'Mourad','numero_apogee'=>'26000000','document'=>'Relevé de notes','statut'=>'EN_ATTENTE'];
$listData=$common+[
    'title'=>'Demandes','section'=>'demandes','route'=>'agent-demandes','rows'=>[$row],
    'filters'=>['q'=>'','statut'=>'','type'=>0,'du'=>'','au'=>''],'types'=>[['id_type_document'=>3,'libelle'=>'Relevé de notes']],
    'statutOptions'=>array_keys($labels),'errors'=>[],'params'=>[],'from'=>'demandes','pageNum'=>1,'pages'=>1,'total'=>1
];
$html=renderDesign('agent/demandes','agent-demandes',$listData);
checkDesign(str_contains($html,'name="q"')&&str_contains($html,'name="statut"')&&str_contains($html,'DEM-2026-000010')&&str_contains($html,'agent-demande'),'Recherche, filtres et lien détail préservés');
$detail=$row+['email'=>'etudiant0@etu.uae.ac.ma','cin'=>'DEMO000','service'=>'Scolarité','decision'=>null];
$html=renderDesign('agent/demande','agent-demande',$common+['title'=>'Détail de la demande','section'=>'demandes','d'=>$detail,'fields'=>[],'from'=>'demandes','nav'=>[],'flash'=>null,'motif'=>'','error'=>'']);
checkDesign(substr_count($html,'action="/?page=agent-decision"')===2&&str_contains($html,'id="agent-modal"')&&str_contains($html,'name="motif"'),'Décisions, motif et confirmation préservés');
$rows=[
    ['id_reclamation'=>1,'id_demande'=>10,'objet'=>'Retard de traitement','prenom'=>'Mourad','nom'=>'El Khatib','numero_apogee'=>'26000000','service'=>'Scolarité','motif'=>'RETARD','statut'=>'EN_ATTENTE','description'=>'Demande en cours.','date_depot'=>'2026-12-19 20:26:00','texte_reponse'=>null],
    ['id_reclamation'=>2,'id_demande'=>10,'objet'=>'Autre problème','prenom'=>'Mourad','nom'=>'El Khatib','numero_apogee'=>'26000000','service'=>'Scolarité','motif'=>'AUTRE','statut'=>'TRAITEE','description'=>'Demande traitée.','date_depot'=>'2026-12-19 20:26:00','texte_reponse'=>'Votre demande a été traitée.']
];
$notifications=[['categorie'=>'DEPOT_RECLAMATION','destinataire'=>'etudiant0@etu.uae.ac.ma','statut_envoi'=>'ECHEC','date_envoi'=>null]];
$html=renderDesign('staff/reclamations','agent-reclamations',['title'=>'Traitement des réclamations','user'=>$user,'admin'=>false,'rows'=>$rows,'notifications'=>$notifications]);
checkDesign(str_contains($html,'agent-sidebar')&&substr_count($html,'agent-complaint-card')===2,'Réclamations dans le même espace agent');
checkDesign(str_contains($html,'action="/?page=agent-reclamation-repondre"')&&str_contains($html,'Votre demande a été traitée.')&&str_contains($html,'mail-echec'),'Réponse et historique notifications préservés');
$html=renderDesign('staff/reclamations','admin-reclamations',['title'=>'Traitement des réclamations','user'=>['role_compte'=>'ADMIN'],'admin'=>true,'rows'=>[],'notifications'=>[]]);
checkDesign(!str_contains($html,'portal-agent')&&!str_contains($html,'/assets/agent.css'),'Administration non modifiée');
echo "Tests des vues agent terminés.\n";
