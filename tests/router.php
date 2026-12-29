<?php
// Run only with php -S 127.0.0.1:8019 -t public tests/router.php
if(PHP_SAPI!=='cli-server') exit;
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(in_array($path,['/assets/style.css','/assets/admin.css','/assets/staff-theme.css','/assets/agent.css','/assets/agent.js','/assets/student-space.css','/assets/student-space.js','/assets/app.js','/assets/ensa-logo.jpg','/assets/ensa-campus.jpg'],true)) return false;
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/SqliteTestDatabase.php';
session_name('ensa_test');ini_set('session.use_strict_mode','1');session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','path'=>'/']);session_start();
header('Cache-Control: no-store');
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
(new App\Core\Application(new SqliteTestDatabase()))->run();
