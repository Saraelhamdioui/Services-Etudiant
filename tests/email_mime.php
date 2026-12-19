<?php
// Test du format MIME sans connexion SMTP, sans base de données et sans envoi réel.
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\NotificationService;

function check_mail(bool $condition,string $name):void {
    if (!$condition) throw new RuntimeException('FAIL: '.$name);
    echo "PASS: ".$name.PHP_EOL;
}
$reflection=new ReflectionClass(NotificationService::class);
$service=$reflection->newInstanceWithoutConstructor();
$mime=$reflection->getMethod('mime');
$mime->setAccessible(true);
$body="Votre demande a été enregistrée.\nRéférence : DEM-2026-000010";
[$headers,$content]=$mime->invoke($service,$body);
check_mail(str_contains($headers,'text/plain') && base64_decode($content)===$body,'mail de dépôt sans pièce jointe');

$directory=dirname(__DIR__).'/storage/documents';
if (!is_dir($directory)) mkdir($directory,0775,true);
$fixture=tempnam($directory,'mime_test_');
if ($fixture===false) throw new RuntimeException('Impossible de créer le fichier de test.');
$pdf="%PDF-1.4\n%%EOF\n";
try {
    file_put_contents($fixture,$pdf);
    [$headers,$content]=$mime->invoke($service,$body,$fixture,'DEM-2026-000010.pdf');
    check_mail(str_contains($headers,'multipart/mixed'),'mail multipart');
    check_mail(str_contains($content,'Content-Type: application/pdf'),'type PDF');
    check_mail(str_contains($content,'filename="DEM-2026-000010.pdf"'),'nom de la pièce jointe');
    check_mail(str_contains($content,chunk_split(base64_encode($pdf),76,"\r\n")),'octets du PDF conservés');
    check_mail(str_contains($content,chunk_split(base64_encode($body),76,"\r\n")),'corps du mail conservé');
    check_mail(!str_contains($content,$fixture),'pas de chemin local dans le mail');
    $rejected=false;
    try { $mime->invoke($service,$body,__FILE__,'test.pdf'); }
    catch (Throwable $error) { $rejected=true; }
    check_mail($rejected,'fichiers hors du stockage PDF refusés');
} finally {
    unlink($fixture);
}
