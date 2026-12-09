<?php
namespace App\Services;
use App\Models\CompteInterne;
final class AuthService {
    public function __construct(private CompteInterne $accounts) {}
    public static function enabled(?array $account):bool {
        return $account!==null && empty($account['archive_le']) && (int)$account['actif']===1 && ($account['role_compte']==='ADMIN' || ($account['role_compte']==='AGENT' && (int)$account['service_actif']===1));
    }
    public function authenticate(string $login,string $password):?array {
        if($login==='' || strlen($login)>80 || $password==='' || strlen($password)>72) return null;
        $account=$this->accounts->byLogin(strtolower($login));
        $valid=password_verify($password,$account['mot_de_passe_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        return $valid && self::enabled($account) ? $account : null;
    }
    public function current():?array {
        if(!isset($_SESSION['account_id'])) return null;
        $account=$this->accounts->byId((int)$_SESSION['account_id']);
        if(!self::enabled($account)){ unset($_SESSION['account_id']); return null; }
        unset($account['mot_de_passe_hash']); return $account;
    }
    public function login(array $account):void { session_regenerate_id(true); $_SESSION=['account_id'=>(int)$account['id_compte']]; }
    public function logout():void { $_SESSION=[]; session_regenerate_id(true); }
    public static function allowed(?array $account,string $role,?int $service=null):bool {
        return $account!==null && $account['role_compte']===$role && ($service===null || (int)$account['id_service']===$service);
    }
}
