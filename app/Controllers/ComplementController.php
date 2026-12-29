<?php
namespace App\Controllers;
use App\Core\Database;
use App\Services\{IdentityService,ComplaintService,NotificationService,PdfService};
final class ComplementController {
 private ComplaintService $complaints;
 public function __construct(private Database $db,private IdentityService $identity){$this->complaints=new ComplaintService($db,new NotificationService($db));}
 public function handle(?array $user,string $page):void {
  if($page==='agent-reclamation-repondre' && $_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);view('shared/error',['title'=>'Méthode non autorisée','user'=>$user]);return;}
  if($page==='student-document' && $_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);view('shared/error',['title'=>'Méthode non autorisée']);return;}
  if(str_starts_with($page,'student-')){$student=$this->identity->currentStudent();if(!$student)redirect('verify');if($page==='student-demandes'){$this->studentRequests($student);return;}if($page==='student-reclamation'){$this->studentForm($student);return;}if($page==='student-suivi'){$this->studentList($student);return;}if($page==='student-document'){$this->download($student);return;}}
  if(!$user)redirect('login');$admin=($user['role_compte']??'')==='ADMIN';if(!$admin&&($user['role_compte']??'')!=='AGENT'){http_response_code(403);return;}
  if($page==='agent-reclamations'||$page==='admin-reclamations'){$this->staffList($user,$admin);return;}
  if($page==='agent-reclamation-repondre'&& !$admin){$this->reply($user);return;}
  http_response_code(404);view('shared/error',['title'=>'Page introuvable','user'=>$user]);
 }
 private function selectedType():int { return (int)(filter_var($_GET['type']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0); }
 private function studentForm(array $s):void {
  $type=$this->selectedType();
  $params=[(int)$s['id_etudiant']];
  if($type)$params[]=$type;
  $error='';
  $requests=$this->db->all("SELECT id_demande,document,date_depot,statut FROM v_demandes WHERE id_etudiant=? AND statut IN ('EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE') ".($type?' AND id_type_document=?':'')." ORDER BY date_depot DESC",$params);
  $old=['id_demande'=>'','objet'=>'','motif'=>'','description'=>''];
  if($_SERVER['REQUEST_METHOD']==='POST'){
   foreach($old as $key=>$value) $old[$key]=input($key);
   try {
    $requestId=(int)$old['id_demande'];
    if(!in_array($requestId,array_map('intval',array_column($requests,'id_demande')),true))
     throw new \InvalidArgumentException('Choisissez une demande vous appartenant.');
    $id=$this->complaints->create((int)$s['id_etudiant'],$requestId,$old['objet'],$old['motif'],$old['description']);
   } catch(\Throwable $e){
    http_response_code(422);
    $error=$e instanceof \InvalidArgumentException||$e instanceof \RuntimeException?$e->getMessage():'Impossible d’enregistrer la réclamation.';
   }
   if($error===''){
    StudentController::completed('reclamation','REC-'.$id);
    return;
   }
  }
  view('student/reclamation-form',['title'=>'Déposer une réclamation','student'=>$s,'requests'=>$requests,'error'=>$error,'selectedType'=>$type,'old'=>$old]);
 }
private function studentList(array $s):void {
    $raw = $_GET['reference'] ?? '';
    $reference = is_string($raw) ? strtoupper(trim($raw)) : '';

    $row = null;
    $error = '';

    if ($reference !== '' || !is_string($raw)) {

        // Vérification du format REC-1, REC-2, etc.
        if (
            !preg_match('/^REC-(\d{1,10})$/D', $reference, $parts)
            || (float)$parts[1] > 2147483647
            || (int)$parts[1] < 1
        ) {
            $error = 'Saisissez une référence valide (ex. REC-1).';

        } else {

            // Rechercher uniquement la réclamation de l'étudiant connecté.
            $candidate = $this->db->all(
                'SELECT
                    r.*,
                    d.id_demande,
                    t.libelle AS document,
                    rr.texte_reponse,
                    rr.date_reponse
                 FROM reclamations r
                 JOIN demandes d
                    ON d.id_demande = r.id_demande
                 JOIN types_documents t
                    ON t.id_type_document = d.id_type_document
                 LEFT JOIN reponses_reclamations rr
                    ON rr.id_reclamation = r.id_reclamation
                 WHERE r.id_reclamation = ?
                   AND d.id_etudiant = ?',
                [
                    (int)$parts[1],
                    (int)$s['id_etudiant']
                ]
            )[0] ?? null;

            if ($candidate) {
                $row = $candidate;
            } else {
                $error = 'Aucune réclamation ne correspond à cette référence. Vérifiez le code reçu par e-mail.';
            }
        }
    }

    view('student/reclamations', [
        'title' => 'Suivre une réclamation',
        'student' => $s,
        'reference' => $reference,
        'row' => $row,
        'error' => $error
    ]);
}

 private function studentRequests(array $s):void {
  $raw=$_GET['reference']??'';
  $reference=is_string($raw)?strtoupper(trim($raw)):'';
  $row=null;
  $error='';
  if ($reference!=='' || !is_string($raw)) {
   // Format complet du reçu, ou ancienne référence courte utilisée dans les emails.
   if (!preg_match('/^DEM-(?:(\d{4})-)?(\d{1,10})$/D',$reference,$parts)
       || ($parts[1]!=='' && strlen($parts[2])<6)
       || (float)$parts[2]>2147483647 || (int)$parts[2]<1) {
    $error='Saisissez une référence valide (ex. DEM-2026-000010).';
   } else {
    $candidate=$this->db->all(
     'SELECT d.id_demande,d.document,d.service,d.statut,d.date_depot,x.motif_refus FROM v_demandes d LEFT JOIN decisions_demandes x ON x.id_demande=d.id_demande WHERE d.id_demande=? AND d.id_etudiant=?',
     [(int)$parts[2],(int)$s['id_etudiant']]
    )[0]??null;
    if ($candidate && ($parts[1]==='' || hash_equals(demande_reference((int)$candidate['id_demande'],(string)$candidate['date_depot']),$reference))) {
     $row=$candidate;
    } else {
     $error='Aucune demande ne correspond à cette référence. Vérifiez le code reçu.';
    }
   }
  }
  view('student/demandes',['title'=>'Suivre une demande','student'=>$s,'reference'=>$reference,'row'=>$row,'error'=>$error]);
 }
 private function download(array $s):void {
  $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id){http_response_code(400);return;}
  $own=$this->db->all('SELECT id_demande FROM demandes WHERE id_demande=? AND id_etudiant=?',[$id,$s['id_etudiant']]);if(!$own){http_response_code(404);return;}
  try{[$relative]=$this->pdf()->generate((int)$id);$path=dirname(__DIR__,2).'/'.$relative;if(!is_file($path))throw new \RuntimeException();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.basename($path).'"');header('Content-Length: '.filesize($path));readfile($path);exit;}catch(\Throwable $e){http_response_code(422);view('shared/error',['title'=>'Document indisponible','message'=>$e->getMessage()]);}
 }
 private function staffList(array $user,bool $admin):void {
  $params=[];$where='';if(!$admin){$where='WHERE d.id_service=?';$params[]=(int)$user['id_service'];}
  $rows=$this->db->all('SELECT r.*,d.id_demande,e.numero_apogee,e.prenom,e.nom,s.nom AS service,rr.texte_reponse FROM reclamations r JOIN demandes d ON d.id_demande=r.id_demande JOIN etudiants e ON e.id_etudiant=d.id_etudiant JOIN services s ON s.id_service=d.id_service LEFT JOIN reponses_reclamations rr ON rr.id_reclamation=r.id_reclamation '.$where.' ORDER BY r.date_depot DESC LIMIT 200',$params);
  $noticeSql='SELECT n.*,COALESCE(e.nom,er.nom) AS nom,COALESCE(e.prenom,er.prenom) AS prenom FROM notifications n LEFT JOIN demandes d ON d.id_demande=n.id_demande LEFT JOIN etudiants e ON e.id_etudiant=d.id_etudiant LEFT JOIN reclamations r ON r.id_reclamation=n.id_reclamation LEFT JOIN demandes dr ON dr.id_demande=r.id_demande LEFT JOIN etudiants er ON er.id_etudiant=dr.id_etudiant';
  if($admin) $notices=$this->db->all($noticeSql.' ORDER BY n.id_notification DESC LIMIT 100');
  else $notices=$this->db->all($noticeSql.' WHERE d.id_service=? OR dr.id_service=? ORDER BY n.id_notification DESC LIMIT 100',[(int)$user['id_service'],(int)$user['id_service']]);
  foreach($notices as &$notice){if(empty($notice['nom'])){$notice['nom']=$notice['nom']??'';$notice['prenom']=$notice['prenom']??'';}} unset($notice);
  view('staff/reclamations',['title'=>'Traitement des réclamations','user'=>$user,'admin'=>$admin,'rows'=>$rows,'notifications'=>$notices]);
 }
 private function reply(array $user):void {
  $id=(int)($_POST['id_reclamation']??0);try{$this->complaints->reply($id,(int)$user['id_service'],(int)$user['id_compte'],input('reponse'));$_SESSION['complaint_flash']='Réponse enregistrée et notification créée.';}catch(\Throwable $e){$_SESSION['complaint_flash']=$e->getMessage();}header('Location: '.url('agent-reclamations'),true,303);exit;
 }
 private function pdf():PdfService{return new PdfService($this->db);}
}
