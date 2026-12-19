<?php
namespace App\Core;
use App\Controllers\{AuthController,StudentController,StudentRequestController,WorkspaceController,AgentAccountController,AdminController};
use App\Models\{CompteInterne,Etudiant,Agent,Demande};
use App\Services\{AuthService,IdentityService,AuditService,DemandeService,StudentTrust,NotificationService};
final class Application {
    public function __construct(private Database $db) {}
    public function run():void {
        $auth=new AuthService(new CompteInterne($this->db)); $user=$auth->current();
        $page=is_string($_GET['page']??null)?$_GET['page']:'home'; $method=$_SERVER['REQUEST_METHOD'];
        if(!in_array($method,['GET','POST'],true) || ($method==='POST' && !in_array($page,['login','logout','student-logout','verify','admin-comptes','student-demandes','student-reclamation','student-suivi','student-depot','student-document','agent-decision','agent-reclamation-repondre'],true)) || (in_array($page,['logout','student-logout'],true) && $method!=='POST')) { http_response_code(405); view('shared/error',['title'=>'Méthode non autorisée']); return; }
        if($method==='POST' && (!is_string($_POST['csrf']??null)||!hash_equals(csrf(),$_POST['csrf']))) { http_response_code(403); view('shared/error',['title'=>'Session de formulaire expirée']); return; }
        (new StudentTrust($this->db))->forget();
        $authController=new AuthController($auth,new AuditService($this->db)); $student=new StudentController(new IdentityService(new Etudiant($this->db)),$this->db);
        if($page==='home'){$student->index();return;}
        if($page==='student-logout'){$student->logout();return;}
        $complement=new \App\Controllers\ComplementController($this->db,new IdentityService(new Etudiant($this->db)));
        if(in_array($page,['student-demandes','student-reclamation','student-suivi','student-document','agent-reclamations','agent-reclamation-repondre'],true)){$complement->handle($user,$page);return;}
        if($page==='student'){$student->index();return;}
        if($page==='student-access'){$student->access();return;}
        if($page==='verify'){$student->verify();return;}
        if(in_array($page,['student-depot','student-depot-recap','student-depot-confirmation'],true)){
            $request=new StudentRequestController(new IdentityService(new Etudiant($this->db)),new DemandeService(new Demande($this->db)),new NotificationService($this->db));
            if($page==='student-depot-confirmation'){$request->confirmation();return;}
            if($page==='student-depot-recap'){$request->recap();return;}
            if($method==='POST')$request->submit(); else $request->form(); return;
        }
        if(in_array($page,['student-demandes','student-reclamation','student-suivi'],true)){$student->verify($page);return;}
        if($page==='login'){$authController->login($user);return;}
        if($page==='logout'){$authController->logout($user);return;}
        if(in_array($page,['agent','agent-demandes','agent-historique','agent-demande','agent-decision'],true)){ if(!$user)redirect('login'); if(!AuthService::allowed($user,'AGENT')){http_response_code(403);view('shared/error',['title'=>'Accès non autorisé','user'=>$user]);return;} (new \App\Controllers\AgentController($this->db))->handle($user,$page);return; } // Espace Agent (module Meryem)
        $routes=['agent'=>'dashboard','agent-demandes'=>'demandes','agent-historique'=>'historique','agent-reclamations'=>'reclamations','admin'=>'dashboard','admin-demandes'=>'demandes','admin-historique'=>'historique','admin-reclamations'=>'reclamations','admin-comptes'=>'comptes','admin-activites'=>'activites','admin-demande'=>'demande','admin-reclamation'=>'reclamation'];
        if(isset($routes[$page])) {
            if(!$user)redirect('login'); $role=str_starts_with($page,'admin')?'ADMIN':'AGENT';
            if(!AuthService::allowed($user,$role)){http_response_code(403);view('shared/error',['title'=>'Accès non autorisé','user'=>$user]);return;}
            if($page==='admin-comptes'){(new AgentAccountController(new Agent($this->db),new AuditService($this->db)))->handle($user);return;}
            if($role==='ADMIN'){(new AdminController($this->db))->show($user,$routes[$page]);return;}
            (new WorkspaceController($this->db))->show($user,$routes[$page]);return;
        }
        http_response_code(404);view('shared/error',['title'=>'Page introuvable','user'=>$user]);
    }
}
