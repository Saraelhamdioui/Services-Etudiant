<?php
require dirname(__DIR__).'/app/bootstrap.php';
$_SESSION=[];
function staffCheck(bool $ok,string $name):void {
    if(!$ok) throw new RuntimeException('FAIL: '.$name);
    echo "PASS: $name\n";
}
function staffRender(string $template,string $page,array $data):string {
    $_GET=['page'=>$page];
    ob_start();
    try { view($template,$data); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
$login=staffRender('auth/login','login',['title'=>'Connexion interne','error'=>'Identifiants incorrects.']);
staffCheck(str_contains($login,'class="portal-login"')&&substr_count($login,'/assets/staff-theme.css')===1,'Connexion : thème isolé');
staffCheck(str_contains($login,'action="/?page=login"')&&str_contains($login,'name="login"')&&str_contains($login,'name="password"')&&str_contains($login,'data-password')&&str_contains($login,'Identifiants incorrects.'),'Connexion : formulaire, erreur et visibilité du mot de passe');
$admin=['role_compte'=>'ADMIN','login'=>'admin','id_compte'=>1,'prenom'=>'Admin','nom'=>'Demo','service'=>'Administration'];
$common=['user'=>$admin,'admin'=>true];
$html=staffRender('shared/workspace','admin',$common+[
    'title'=>'Tableau de bord','section'=>'dashboard','adminView'=>'dashboard',
    'totals'=>['total'=>11,'en_attente'=>9,'acceptees'=>1,'refusees'=>0,'traitees'=>1],
    'rec'=>['total'=>1,'EN_ATTENTE'=>1,'EN_COURS'=>0,'TRAITEE'=>0],
    'agents'=>['actifs'=>2,'inactifs'=>0],
    'notifs'=>['ECHEC'=>4,'ENVOYEE'=>0,'EN_ATTENTE'=>0],
    'services'=>[],'recent'=>[],'dernieresNotifs'=>[]
]);
staffCheck(str_contains($html,'class="portal-admin"')&&substr_count($html,'/assets/admin.css')===1&&substr_count($html,'/assets/staff-theme.css')===1,'Admin : styles chargés une seule fois');
staffCheck(substr_count($html,'class="stat stat-link"')===9&&str_contains($html,'admin-demandes&amp;statut=EN_ATTENTE')&&str_contains($html,'admin-welcome'),'Admin : indicateurs et liens');
staffCheck(str_contains($html,'admin-comptes')&&str_contains($html,'admin-activites')&&str_contains($html,'action="/?page=logout"'),'Admin : navigation et déconnexion');
$html=staffRender('shared/workspace','admin-comptes',$common+[
    'title'=>'Comptes agents','section'=>'comptes','rows'=>[],
    'services'=>[['id_service'=>1,'nom'=>'Scolarité']],'edit'=>[],'error'=>'','notice'=>''
]);
staffCheck(str_contains($html,'class="portal-admin"')&&str_contains($html,'/assets/staff-theme.css')&&str_contains($html,'name="service"')&&str_contains($html,'name="password"')&&str_contains($html,'value="create"'),'Comptes agents : style et création');
echo "Tests des vues administratives terminés.\n";
