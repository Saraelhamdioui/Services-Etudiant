<?php
// Vérification du reset après envoi, sans base de données ni envoi d'e-mail.
namespace App\Controllers {
    function view(string $template,array $data=[]):void {
        $GLOBALS['test_view'] = [$template,$data];
    }
}
namespace {
    require dirname(__DIR__).'/app/bootstrap.php';
    use App\Controllers\StudentController;
    use App\Services\StudentSession;

    $checks=[];
    $check=function(bool $ok,string $label)use(&$checks):void {
        if(!$ok) throw new \RuntimeException('FAIL: '.$label);
        $checks[]='PASS: '.$label;
    };
    $directory=sys_get_temp_dir().DIRECTORY_SEPARATOR.'ensa_reset_'.bin2hex(random_bytes(6));
    mkdir($directory,0700);
    session_save_path($directory);
    session_name('ensa_reset_test');
    session_start();
    try {
        $student=['id_etudiant'=>1,'prenom'=>'Étudiant','nom'=>'Test','email'=>'test@example.test','numero_apogee'=>'26000000','cin'=>'DEMO000'];
        foreach([['demande','DEM-2026-000010','Relevé de notes'],['reclamation','REC-10','']] as [$kind,$reference,$document]){
            StudentSession::remember($student);
            $before=session_id();
            $oldCsrf=csrf();
            $_SESSION['depot_confirmation']=['id'=>10];
            $_SESSION['depot_pending']=['type'=>1];
            StudentController::completed($kind,$reference,$document);
            [$template,$data]=$GLOBALS['test_view'];
            $check(StudentSession::current()===null,$kind.' : identité effacée');
            $check(!isset($_SESSION['student_greeting_until']) && !isset($_SESSION['depot_confirmation']) && !isset($_SESSION['depot_pending']),$kind.' : état de démarche supprimé');
            $check(session_id()!==$before && csrf()!==$oldCsrf,$kind.' : session et jeton renouvelés');
            $check($template==='student/index' && $data['student']===null,$kind.' : retour formulaire vide');
            $check($data['receipt']['reference']===$reference && $data['receipt']['kind']===$kind,$kind.' : référence disponible dans le reçu');
            $check(!isset($_SESSION['receipt']),$kind.' : reçu non conservé côté session');
        }
    } finally {
        session_destroy();
        foreach(glob($directory.DIRECTORY_SEPARATOR.'*')?:[] as $file) unlink($file);
        rmdir($directory);
    }
    echo implode(PHP_EOL,$checks).PHP_EOL;
}
