<?php
namespace App\Controllers;
use App\Services\{IdentityService,DemandeService,NotificationService};
final class StudentRequestController {
    public function __construct(private IdentityService $identity,private DemandeService $demandes,private NotificationService $notifications) {}
    private function requireStudent():array {
        $student=$this->identity->currentStudent();
        if(!$student) redirect('verify');
        return $student;
    }
    public function form():void {
        $student=$this->requireStudent();
        $type=is_string($_GET['type']??null)?$_GET['type']:'';
        if(!ctype_digit($type)||strlen($type)>=10||!$this->demandes->findType((int)$type)) $type='';
        $this->render($student,['type'=>$type,'champs'=>[]],[],'');
    }
    /** POST unique : sans action = vérification puis récapitulatif ; « edit » = retour au formulaire ; « confirm » = enregistrement. */
    public function submit():void {
        $action=input('action');
        if($action==='confirm') { $this->confirm(); return; }
        if($action==='edit') { $this->edit(); return; }
        $this->review();
    }
    /** Étape 1 : valide la saisie et l'identité, mémorise la saisie côté serveur, affiche le récapitulatif. Rien n'est enregistré. */
    private function review():void {
        $student=$this->requireStudent();
        unset($_SESSION['depot_pending']);
        $old=['type'=>input('type'),'champs'=>[]];
        $type=ctype_digit($old['type'])&&strlen($old['type'])<10?$this->demandes->findType((int)$old['type']):null;
        $errors=[]; $values=[];
        if(!$type) $errors['type']='Veuillez choisir le document souhaité.';
        else {
            $posted=is_array($_POST['champ']??null)&&is_array($_POST['champ'][$type['id_type_document']]??null)?$_POST['champ'][$type['id_type_document']]:[];
            $currentYear=$this->demandes->anneeCourante();
            if($type['code']==='CONVENTION' && $currentYear) $posted['annee_universitaire']=$currentYear['libelle'];
            $options=['annee_universitaire'=>array_column($this->demandes->annees(),'libelle'),'encadrant_ensa'=>array_column($this->demandes->encadrants(),'nom'),'type_releve'=>['COMPLET','ANNEE','SEMESTRE','MODULE'],'semestre'=>['S1','S2'],'filiere'=>filiere_options()];
            if($type['code']==='NOTES' && ($posted['type_releve']??'')==='MODULE') {
                $options['nom_module']=[];
                foreach($this->demandes->modules((int)$student['id_etudiant']) as $module) {
                    if($module['annee']===($posted['annee_universitaire']??null) && $module['semestre']===($posted['semestre']??null)) $options['nom_module'][]=$module['module'];
                }
            }
            [$fieldErrors,$values,$old['champs']]=$this->demandes->validateFields($this->demandes->champs()[(int)$type['id_type_document']]??[],$posted,$options,$type['code']);
            foreach($fieldErrors as $code=>$message) $errors['champ_'.$code]=$message;
        }
        if($errors) { http_response_code(422); $this->render($student,$old,$errors,''); return; }
        // Envoi direct : la saisie vient d'être validée côté serveur, on enregistre sans étape intermédiaire.
        $this->store($student,$type,$values,$old);
    }
    private function store(array $student,array $type,array $values,array $old):void {
        try {
            $id=$this->demandes->create((int)$student['id_etudiant'],$type,$values);
        } catch (\DomainException $e) {
            unset($_SESSION['depot_pending']);
            http_response_code(422);
            $this->render($student,$old,[],$e->getMessage());
            return;
        }
        $reference='DEM-'.$id;
        $document=(string)$type['libelle'];
        // Une tentative d'envoi après l'enregistrement, jamais lors de l'affichage du reçu.
        try {
            $saved=$this->demandes->findForStudent((int)$id,(int)$student['id_etudiant']);
            if($saved) {
                $reference=demande_reference((int)$id,(string)$saved['date_depot']);
                $message="Bonjour ".$student['prenom'].",\n\nVotre demande « ".$saved['document']." » a été enregistrée.\nRéférence : ".$reference."\n\nPour suivre son traitement, identifiez-vous sur ENSA Services et saisissez cette référence dans Suivi d’une demande.\n\nService ".$saved['service'];
                $this->notifications->send($student['email'],'Confirmation de dépôt - '.$reference,$message,(int)$id,null,'DEMANDE_DEPOSEE');
            }
        } catch (\Throwable $e) { error_log('Notification dépôt demande '.$id.' : '.$e->getMessage()); }
        // La référence est affichée dans la réponse, pas stockée dans la session.
        StudentController::completed('demande',$reference,$document);
    }
    public function recap():void {
        [$student,$p]=$this->pending();
        if(!$p) redirect('student-depot');
        $type=$this->demandes->findType((int)$p['type']);
        if(!$type) { unset($_SESSION['depot_pending']); redirect('student-depot'); }
        $lines=[];
        foreach($this->demandes->champs()[(int)$type['id_type_document']]??[] as $c) {
            $v=(string)($p['old']['champs'][$c['code_champ']]??'');
            if($c['code_champ']==='type_releve') $v=['COMPLET'=>'Relevé de notes complet','ANNEE'=>"Relevé d’une année universitaire",'SEMESTRE'=>'Relevé de notes d’un semestre','MODULE'=>'Relevé de notes d’un module spécifique'][$v]??$v;
            $lines[]=['label'=>$c['libelle'],'value'=>$v===''?'':($c['type_valeur']==='DATE'?date_fr($v,false):$v)];
        }
        view('student/request-review',['title'=>'Vérifier ma demande','student'=>$student,'filiere'=>$student['filiere'],'type'=>$type,'lines'=>$lines,'old'=>$p['old']]);
    }
    /** Retour au formulaire avec toutes les valeurs saisies. */
    private function edit():void {
        [$student,$p]=$this->pending();
        unset($_SESSION['depot_pending']);
        if(!$p) redirect('student-depot');
        $this->render($student,$p['old'],[],'');
    }
    /** Étape 2 : enregistrement effectif, uniquement depuis le récapitulatif et une seule fois. */
    private function confirm():void {
        [$student,$p]=$this->pending();
        $type=$p?$this->demandes->findType((int)$p['type']):null;
        if(!$p||!$type) { unset($_SESSION['depot_pending']); redirect('student-depot'); }
        $this->store($student,$type,$p['values'],$p['old']);
    }
    /** Saisie en attente de confirmation, valable 15 min et uniquement pour l'étudiant dont la session est ouverte. */
    private function pending():array {
        $student=$this->requireStudent(); $p=$_SESSION['depot_pending']??null;
        if(!$student||!is_array($p)||($p['until']??0)<=time()||(int)$p['etudiant']!==(int)$student['id_etudiant']) return [$student,null];
        return [$student,$p];
    }
    public function confirmation():void {
        // Les reçus ne sont plus conservés en session.
        redirect('student');
    }
    private function render(array $student,array $old,array $errors,string $general):void {
        view('student/request',['title'=>'Déposer une demande','student'=>$student,'old'=>$old,'errors'=>$errors,'general'=>$general,'types'=>$this->demandes->types(),'champs'=>$this->demandes->champs(),'annees'=>$this->demandes->annees(),'anneeCourante'=>$this->demandes->anneeCourante(),'encadrants'=>$this->demandes->encadrants(),'modules'=>$this->demandes->modules((int)$student['id_etudiant'])]);
    }
}