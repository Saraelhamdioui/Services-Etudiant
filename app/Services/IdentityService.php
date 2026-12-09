<?php
namespace App\Services;
use App\Models\Etudiant;
final class IdentityService {
    public function __construct(private Etudiant $students) {}
    public function verify(string $email,string $apogee,string $cin):?array {
        if(strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{1,20}$/D',$apogee) || !preg_match('/^[a-zA-Z0-9]{2,20}$/D',$cin)) return null;
        return $this->students->identify($email,$apogee,$cin);
    }
    public function currentStudent():?array {
        $session=StudentSession::current();
        if(!$session) return null;
        $student=$this->students->find((int)$session['id_etudiant']);
        if(!$student || !hash_equals($session['identity_stamp'],StudentSession::stamp($student))) {
            StudentSession::clear();
            return null;
        }
        return $student;
    }
}
