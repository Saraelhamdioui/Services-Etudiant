<?php
namespace App\Controllers;
use App\Core\Database;
final class WorkspaceController {
    public function __construct(private Database $db) {}
    public function show(array $user,string $section):void {
        $admin=$user['role_compte']==='ADMIN'; $scope=$admin?'': ' WHERE id_service=?'; $params=$admin?[]:[(int)$user['id_service']];
        $stats=$this->db->all('SELECT * FROM v_statistiques_services'.$scope,$params);
        $totals=['total'=>0,'en_attente'=>0,'acceptees'=>0,'refusees'=>0,'traitees'=>0];
        foreach($stats as $row) foreach($totals as $key=>$v) $totals[$key]+=(int)$row[$key];
        $chartStatus=$this->db->all('SELECT statut, COUNT(*) AS total FROM v_demandes'.$scope.' GROUP BY statut',$params);
        $chartTypes=$this->db->all('SELECT document AS type, COUNT(*) AS total FROM v_demandes'.$scope.' GROUP BY document ORDER BY total DESC, document',$params);
        $titles=['dashboard'=>'Tableau de bord','demandes'=>'Demandes','historique'=>'Historique','reclamations'=>'Réclamations','comptes'=>'Comptes agents','activites'=>'Activités'];
        $rows=[];
        if(in_array($section,['demandes','historique','reclamations'],true)) {
            $table=['demandes'=>'v_demandes','historique'=>'v_historique_demandes','reclamations'=>'v_reclamations'][$section];
            $filter=is_string($_GET['statut']??null)?$_GET['statut']:'all';
            $allowed=['EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE'];
            if($section==='demandes' && in_array($filter,$allowed,true)) {$scope.=($scope?' AND ':' WHERE ').'statut=?';$params[]=$filter;}
            $rows=$this->db->all('SELECT * FROM '.$table.$scope.' ORDER BY date_depot DESC LIMIT 100',$params);
        }
        
        if($admin && $section==='activites') $rows=$this->db->all('SELECT h.action_code,h.date_action,c.login FROM historique_actions h LEFT JOIN comptes_internes c ON c.id_compte=h.id_compte ORDER BY h.id_action DESC LIMIT 100');
        view('shared/workspace',['title'=>$titles[$section],'user'=>$user,'admin'=>$admin,'section'=>$section,'totals'=>$totals,'stats'=>$stats,'chartStatus'=>$chartStatus,'chartTypes'=>$chartTypes,'rows'=>$rows,'filter'=>$filter??'all']);
    }
}
