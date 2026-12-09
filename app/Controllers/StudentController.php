<?php
namespace App\Controllers;
use App\Services\{IdentityService,StudentSession};
use App\Core\{Throttle,Database};
use App\Models\Demande;
final class StudentController {
    public function __construct(private IdentityService $identity,private Database $db) {}
    public function index():void {
        $student=$this->identity->currentStudent();
        if(!$student) redirect('verify');
        view('student/index',['title'=>'Espace étudiant','student'=>$student,'types'=>(new Demande($this->db))->types()]);
    }
    /** Une session active suffit ; sinon une nouvelle vérification est obligatoire. */
    public function access():void {
        if($this->identity->currentStudent()) redirect('student');
        redirect('verify');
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
        $titles=['verify'=>'Vérifier votre identité','student-demandes'=>'Mes demandes','student-reclamation'=>'Réclamations','student-suivi'=>'Suivi des réclamations'];
        view('student/verify',['title'=>$titles[$page],'error'=>$error,'student'=>$student,'page'=>$page,'rows'=>$rows]);
    }
    private function rowsFor(string $page,int $id):array {
        if($page==='student-demandes'||$page==='student-reclamation') return $this->db->all('SELECT id_demande,document,statut,date_depot FROM v_demandes WHERE id_etudiant=? ORDER BY date_depot DESC',[$id]);
        if($page==='student-suivi') return $this->db->all('SELECT id_reclamation,objet,statut,date_depot FROM v_reclamations WHERE id_etudiant=? ORDER BY date_depot DESC',[$id]);
        return [];
    }
}
