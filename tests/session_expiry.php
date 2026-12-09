<?php
// Unit test: runs without database or HTTP server.
require __DIR__.'/../app/bootstrap.php';
use App\Services\StudentSession;
$student=['id_etudiant'=>1,'email'=>'etudiant0@etu.uae.ac.ma','numero_apogee'=>'26000000','cin'=>'DEMO000'];
$_SESSION=['student_greeting'=>['id_etudiant'=>1,'identity_stamp'=>StudentSession::stamp($student)],'student_greeting_until'=>time()-1,'depot_pending'=>['etudiant'=>1],'depot_confirmation'=>['etudiant'=>1],'user_id'=>99];
if(StudentSession::current()!==null || isset($_SESSION['depot_pending']) || isset($_SESSION['depot_confirmation']) || $_SESSION['user_id']!==99) throw new RuntimeException('Expired session was not cleared correctly');
echo "PASS expired session clears student identity and pending data only\n";
$_SESSION=['student_greeting'=>['id_etudiant'=>1],'student_greeting_until'=>time()+900,'depot_pending'=>['etudiant'=>1]];
if(StudentSession::current()!==null || isset($_SESSION['depot_pending'])) throw new RuntimeException('Legacy session was not invalidated');
echo "PASS old-format session requires fresh identification\n";
