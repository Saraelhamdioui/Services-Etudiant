<?php
namespace App\Controllers;
use App\Services\{IdentityService,StudentSession};
use App\Core\{Throttle,Database};
use App\Models\Demande;
final class StudentController {
    public function __construct(private IdentityService $identity,private Database $db) {}
    public function index():void {
        $student=$this->identity->currentStudent();
         $this->renderSpace($student);
    }
    /** Une session active suffit ; sinon une nouvelle vérification est obligatoire. */
    public function access():void {
        redirect('student');
    }
    public function logout():void {
        StudentSession::logout();
        redirect('student');
    }
    public function verify(string $page='verify'):void {
        $error=''; $student=null; $rows=[];
        if($page!=='verify') {
            $student=$this->identity->currentStudent();
            if(!$student) redirect('verify');
            $rows=$this->rowsFor($page,(int)$student['id_etudiant']);
        } elseif($_SERVER['REQUEST_METHOD']==='POST') {
            StudentSession::clear();
            if(!Throttle::allow('identity')) { http_response_code(429); $error='Trop de tentatives. Réessayez dans quelques minutes.'; }
            else {
                $student=$this->identity->verify(input('email'),input('apogee'),input('cin'));
                if(!$student) { http_response_code(422); $error='Les trois informations ne correspondent pas à un étudiant.'; }
                else { StudentSession::remember($student); redirect('student'); }
            }
        } elseif($this->identity->currentStudent()) redirect('student');
        if($page==='verify') { $this->renderSpace(null,$error); return; }
        $titles=['verify'=>'Vérifier votre identité','student-demandes'=>'Mes demandes','student-reclamation'=>'Réclamations','student-suivi'=>'Suivi des réclamations'];
        view('student/verify',['title'=>$titles[$page],'error'=>$error,'student'=>$student,'page'=>$page,'rows'=>$rows]);
    }
    public static function completed(string $kind,string $reference,string $document=''):void {
        StudentSession::logout();
        view('student/index',[
            'title'=>'Démarches universitaires','student'=>null,'error'=>'',
            'receipt'=>['kind'=>$kind,'reference'=>$reference,'document'=>$document]
        ]);
    }
    private function renderSpace(?array $student,string $error=''):void {
        view('student/index',['title'=>'Démarches universitaires','student'=>$student,'error'=>$error]);
    }
    private function rowsFor(string $page,int $id):array {
        if($page==='student-demandes'||$page==='student-reclamation') {
            $type=filter_var($_GET['type']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $sql='SELECT id_demande,document,statut,date_depot FROM v_demandes WHERE id_etudiant=?';
            return $this->db->all($sql.($type?' AND id_type_document=?':'').' ORDER BY date_depot DESC',$type?[$id,$type]:[$id]);
        }
        if($page==='student-suivi') return $this->db->all('SELECT id_reclamation,objet,statut,date_depot FROM v_reclamations WHERE id_etudiant=? ORDER BY date_depot DESC',[$id]);
        return [];
    }
}
