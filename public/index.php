<?php

require dirname(__DIR__) . '/app/bootstrap.php';

session_name('ensa_services');

ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/'
]);

session_start();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
$cspNonce = base64_encode(random_bytes(16));
header("Content-Security-Policy: default-src 'self'; style-src 'self'; style-src-elem 'self' 'nonce-" . $cspNonce . "'; style-src-attr 'unsafe-inline'; script-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
$GLOBALS['cspNonce'] = $cspNonce;

try {
    $config = require dirname(__DIR__) . '/config/database.php';

    $database = App\Core\PdoDatabase::connect($config);

    $application = new App\Core\Application($database);

    $application->run();

} catch (Throwable $error) {

    http_response_code(503);

    echo '<pre>';
    echo htmlspecialchars(
        get_class($error) . ': ' . $error->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}
