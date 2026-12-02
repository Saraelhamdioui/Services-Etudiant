<?php
namespace App\Controllers;
use App\Services\{AuthService,AuditService};
use App\Core\Throttle;
final class AuthController {
    public function __construct(private AuthService $auth,private AuditService $audit) {}
    public function login(?array $user):void {
        if($user) redirect($user['role_compte']==='ADMIN'?'admin':'agent');
        $error='';
        if($_SERVER['REQUEST_METHOD']==='POST') {
            if(!Throttle::allow('login')) { http_response_code(429); $error='Trop de tentatives. Réessayez dans quelques minutes.'; }
            elseif($account=$this->auth->authenticate(input('login'),is_string($_POST['password']??null)?$_POST['password']:'')) {
                $this->audit->record((int)$account['id_compte'],'CONNEXION'); $this->auth->login($account); redirect($account['role_compte']==='ADMIN'?'admin':'agent');
            } else { http_response_code(401); $error='Identifiants incorrects ou compte indisponible.'; }
        }
        view('auth/login',['title'=>'Connexion interne','error'=>$error]);
    }
    public function logout(?array $user):void {
        if($user)$this->audit->record((int)$user['id_compte'],'DECONNEXION'); $this->auth->logout(); redirect('login');
    }
}
