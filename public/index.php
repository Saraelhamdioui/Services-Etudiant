<?php
require dirname(__DIR__).'/app/bootstrap.php';
session_name('ensa_services');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
ini_set('session.gc_maxlifetime','3600');
session_start();
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer');
// Le tableau de bord admin utilise un style dynamique et des barres de progression.
// Le reste du site conserve exactement la politique CSP précédente.
$stylePolicy = "'self'";
$styleAttributePolicy = '';
if (($_GET['page'] ?? '') === 'admin') {
    $GLOBALS['cspNonce'] = base64_encode(random_bytes(16));
    $stylePolicy .= " 'nonce-" . $GLOBALS['cspNonce'] . "'";
    $styleAttributePolicy = "style-src-attr 'unsafe-inline'; ";
}
header("Content-Security-Policy: default-src 'self'; style-src $stylePolicy; {$styleAttributePolicy}script-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
try { $config=require dirname(__DIR__).'/config/database.php'; (new App\Core\Application(App\Core\PdoDatabase::connect($config)))->run(); }
catch(Throwable $error) { error_log($error->getMessage()); http_response_code(503); view('shared/error',['title'=>'Service indisponible','message'=>'Vérifiez la configuration MySQL et lancez database/install.php.']); }
