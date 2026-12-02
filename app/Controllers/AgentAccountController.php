<?php
namespace App\Controllers;
use App\Models\Agent;
use App\Services\AuditService;
final class AgentAccountController {
    public function __construct(private Agent $agents,private AuditService $audit) {}
    public function handle(array $user):void {
        $error='';$edit=null;$services=$this->agents->services();
        $id=filter_var($_POST['id']??$_GET['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
        if($_SERVER['REQUEST_METHOD']==='POST') {
            $action=input('action');$target=$id?$this->agents->find($id):null;
            if(in_array($action,['edit','disable','enable','archive'],true) && !$target){http_response_code(404);$error='Compte agent introuvable.';}
            elseif(in_array($action,['create','edit'],true)) {
                $edit=['id_compte'=>$id,'nom'=>input('nom'),'prenom'=>input('prenom'),'email'=>strtolower(input('email')),'login'=>strtolower(input('login')),'id_service'=>(int)input('service')];
                $a=$edit+['service'=>$edit['id_service'],'password'=>is_string($_POST['password']??null)?$_POST['password']:''];
                $serviceIds=array_map(fn($s)=>(int)$s['id_service'],$services);
                if($a['nom']===''||$a['prenom']===''||strlen($a['nom'])>80||strlen($a['prenom'])>80||strlen($a['email'])>190||!filter_var($a['email'],FILTER_VALIDATE_EMAIL)||!preg_match('/^[a-z0-9._-]{3,80}$/D',$a['login'])||!in_array($a['service'],$serviceIds,true)) $error='Vérifiez les informations du compte.';
                elseif(($action==='create'||$a['password']!=='')&&(strlen($a['password'])<8||strlen($a['password'])>72)) $error='Le mot de passe doit contenir entre 8 et 72 octets.';
                elseif($this->agents->duplicate($a['login'],$a['email'],$action==='edit'?$id:0)) $error='Cet identifiant ou cet e-mail est déjà utilisé.';
                else {
                    if($action==='create')$id=$this->agents->create($a);else $this->agents->update($id,$a);
                    $this->audit->record((int)$user['id_compte'],$action==='create'?'CREATION_AGENT':'MODIFICATION_AGENT',$id);
                    $_SESSION['agent_notice']=$action==='create'?'Compte agent créé.':'Compte agent modifié.';redirect('admin-comptes');
                }
                http_response_code(422);
            } elseif(in_array($action,['disable','enable','archive'],true)) {
                if($action==='archive') $this->agents->archive($id);else $this->agents->setActive($id,$action==='enable');
                $this->audit->record((int)$user['id_compte'],['disable'=>'DESACTIVATION_AGENT','enable'=>'ACTIVATION_AGENT','archive'=>'SUPPRESSION_AGENT'][$action],$id);
                $_SESSION['agent_notice']=['disable'=>'Compte désactivé.','enable'=>'Compte réactivé.','archive'=>'Compte supprimé. Historique conservé.'][$action];redirect('admin-comptes');
            } else {http_response_code(400);$error='Action inconnue.';}
        } elseif($id) {$edit=$this->agents->find($id);if(!$edit){http_response_code(404);$error='Compte agent introuvable.';}}
        $notice=$_SESSION['agent_notice']??'';unset($_SESSION['agent_notice']);
        view('shared/workspace',['title'=>'Comptes agents','user'=>$user,'admin'=>true,'section'=>'comptes','rows'=>$this->agents->all(),'services'=>$services,'edit'=>$edit,'error'=>$error,'notice'=>$notice]);
    }
}
