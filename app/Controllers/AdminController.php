<?php
namespace App\Controllers;
use App\Core\Database;
use App\Models\Supervision;
/**
 * Espace SuperAdmin : supervision globale en lecture seule
 * (tableau de bord, demandes, historique des décisions, réclamations, activités).
 * La gestion des comptes agents reste dans AgentAccountController.
 */
final class AdminController {
    private Supervision $sv;
    public function __construct(Database $db) { $this->sv=new Supervision($db); }

    private function get(string $key):string {
        $value=is_string($_GET[$key]??null)?trim($_GET[$key]):'';
        return preg_match('/^.{0,60}/su',$value,$m)===1?$m[0]:'';   // longueur bornée, UTF-8 sûr
    }
    private function id(string $key):int { $v=$this->get($key); return ctype_digit($v)&&strlen($v)<=9?(int)$v:0; }
    private function page():int { return max(1,$this->id('p')); }

    public function show(array $user,string $section):void {
        $titles=['dashboard'=>'Tableau de bord','demandes'=>'Supervision des demandes','demande'=>'Détail de la demande','historique'=>'Historique des décisions','reclamations'=>'Supervision des réclamations','reclamation'=>'Détail de la réclamation','activites'=>'Historique des activités'];
        $menu=['demande'=>'demandes','reclamation'=>'reclamations'][$section]??$section;   // entrée active du menu latéral
        $data=match($section){
            'dashboard'=>$this->dashboard(),
            'demandes'=>$this->demandes(),
            'demande'=>$this->demande(),
            'historique'=>$this->historique(),
            'reclamations'=>$this->reclamations(),
            'reclamation'=>$this->reclamation(),
            'activites'=>$this->activites(),
            default=>null,
        };
        if($data===null){ http_response_code(404); view('shared/error',['title'=>'Élément introuvable','user'=>$user]); return; }
        view('shared/workspace',['title'=>$titles[$section],'user'=>$user,'admin'=>true,'section'=>$menu,'adminView'=>$section]+$data);
    }

    private function dashboard():array {
        $stats=$this->sv->statsServices();
        $totals=['total'=>0,'en_attente'=>0,'acceptees'=>0,'refusees'=>0,'traitees'=>0];
        foreach($stats as $row) foreach($totals as $key=>$_) $totals[$key]+=(int)$row[$key];
        $rec=$this->sv->reclamationsParStatut(); $rec['total']=array_sum($rec);
        $recBy=[];foreach($this->sv->reclamationsParService() as $r)$recBy[(int)$r['id_service']]=$r;
        $agBy=[];foreach($this->sv->agentsParService() as $r)$agBy[(int)$r['id_service']]=$r;
        $agents=['actifs'=>0,'inactifs'=>0]; $services=[];
        foreach($stats as $row){
            $id=(int)$row['id_service'];
            $row['reclamations']=(int)($recBy[$id]['total']??0); $row['ouvertes']=(int)($recBy[$id]['ouvertes']??0);
            $row['actifs']=(int)($agBy[$id]['actifs']??0); $row['inactifs']=(int)($agBy[$id]['inactifs']??0);
            $agents['actifs']+=$row['actifs']; $agents['inactifs']+=$row['inactifs']; $services[]=$row;
        }
        $recent=array_slice($this->sv->activites(['compte'=>0,'action'=>'','du'=>'','au'=>''],1)['rows'],0,8);
        return ['totals'=>$totals,'rec'=>$rec,'agents'=>$agents,'services'=>$services,'notifs'=>$this->sv->notificationsParStatut(),'recent'=>$recent,'dernieresNotifs'=>$this->sv->dernieresNotifications()];
    }

    private function demandes():array {
        $filters=['statut'=>$this->get('statut'),'service'=>$this->id('service'),'q'=>$this->get('q')];
        return ['filters'=>$filters,'services'=>$this->sv->services(),'result'=>$this->sv->demandes($filters,$this->page())];
    }
    private function demande():?array {
        $id=$this->id('id'); $demande=$id?$this->sv->demande($id):null;
        if(!$demande)return null;
        return ['demande'=>$demande,'champs'=>$this->sv->champsDemande($id),'decision'=>$this->sv->decision($id),'document'=>$this->sv->documentGenere($id),
                'notifications'=>$this->sv->notificationsDemande($id),'reclamations'=>$this->sv->reclamationsDemande($id)];
    }
    private function historique():array {
        $filters=['decision'=>$this->get('decision'),'service'=>$this->id('service'),'q'=>$this->get('q')];
        return ['filters'=>$filters,'services'=>$this->sv->services(),'result'=>$this->sv->historique($filters,$this->page())];
    }
    private function reclamations():array {
        $filters=['statut'=>$this->get('statut'),'service'=>$this->id('service'),'q'=>$this->get('q')];
        return ['filters'=>$filters,'services'=>$this->sv->services(),'result'=>$this->sv->reclamations($filters,$this->page())];
    }
    private function reclamation():?array {
        $id=$this->id('id'); $rec=$id?$this->sv->reclamation($id):null;
        if(!$rec)return null;
        $agentId=(int)($rec['id_agent_prise_en_charge']??0);
        return ['rec'=>$rec,'agent'=>$agentId?$this->sv->agent($agentId):null,'reponse'=>$this->sv->reponse($id),'notifications'=>$this->sv->notificationsReclamation($id)];
    }
    private function activites():array {
        $filters=['compte'=>$this->id('compte'),'action'=>$this->get('action'),'du'=>$this->get('du'),'au'=>$this->get('au')];
        return ['filters'=>$filters,'comptes'=>$this->sv->comptes(),'actions'=>$this->sv->actionCodes(),'result'=>$this->sv->activites($filters,$this->page())];
    }
}
