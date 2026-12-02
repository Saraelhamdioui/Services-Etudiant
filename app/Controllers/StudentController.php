<?php
namespace App\Controllers;
use App\Services\IdentityService;
use App\Core\{Throttle,Database};
final class StudentController {
    public function __construct(private IdentityService $identity,private Database $db) {}
    public function index():void {
        $student=null;
        if(($_SESSION['student_greeting_until']??0)>time()) $student=$_SESSION['student_greeting']??null;
        view('student/index',['title'=>'Espace étudiant','student'=>$student]);
    }
    public function verify(string $page='verify'):void {
        $error=''; $student=null;$rows=[];
        if($_SERVER['REQUEST_METHOD']==='POST') {
            unset($_SESSION['student_greeting'],$_SESSION['student_greeting_until']);
            if(!Throttle::allow('identity')) { http_response_code(429); $error='Trop de tentatives. Réessayez dans quelques minutes.'; }
            else {
                $student=$this->identity->verify(input('email'),input('apogee'),input('cin'));
                if(!$student){ http_response_code(422); $error='Les trois informations ne correspondent pas à un étudiant.'; }
                else {
                    session_regenerate_id(true);
                    $_SESSION['student_greeting']=['prenom'=>$student['prenom'],'nom'=>$student['nom']];
                    $_SESSION['student_greeting_until']=time()+900;
                    if($page==='student-demandes'||$page==='student-reclamation')$rows=$this->db->all('SELECT id_demande,document,statut,date_depot FROM v_demandes WHERE id_etudiant=? ORDER BY date_depot DESC',[$student['id_etudiant']]);
                    if($page==='student-suivi')$rows=$this->db->all('SELECT id_reclamation,objet,statut,date_depot FROM v_reclamations WHERE id_etudiant=? ORDER BY date_depot DESC',[$student['id_etudiant']]);
                }
            }
        }
        $titles=['verify'=>'Vérifier votre identité','student-demandes'=>'Mes demandes','student-reclamation'=>'Réclamations','student-suivi'=>'Suivi des réclamations'];
        view('student/verify',['title'=>$titles[$page],'error'=>$error,'student'=>$student,'page'=>$page,'rows'=>$rows]);
    }
}
