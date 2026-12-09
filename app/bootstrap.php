<?php
// Chargement minimal du fichier .env local (sans dépendance Composer).
$envFile = dirname(__DIR__).'/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) { putenv($key.'='.$value); $_ENV[$key] = $value; }
    }
}
spl_autoload_register(function(string $class):void {
    if(str_starts_with($class,'App\\')) { $file=__DIR__.'/'.str_replace('\\','/',substr($class,4)).'.php'; if(is_file($file)) require $file; }
});
require __DIR__.'/Core/helpers.php';
