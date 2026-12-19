<?php
// Vérification du vrai générateur PDF, sans base de données et sans envoi de mail.
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\PdfService;
function check_pdf(bool $condition,string $label):void {
    if (!$condition) throw new RuntimeException('FAIL: '.$label);
    echo 'PASS: '.$label.PHP_EOL;
}
$class=new ReflectionClass(PdfService::class);
$service=$class->newInstanceWithoutConstructor();
$build=$class->getMethod('buildPdf');
$text=$class->getMethod('pdfText');
$current=$class->getMethod('hasCurrentEncoding');
$cases=[
    'éèêëÉÈÊËàâùûüçÇîïôöœŒ' => 'E9E8EAEB C9C8CACB E0E2F9FBFCE7C7EEEF F4F69C8C',
    'N° étudiant – l’École « à Tétouan »' => '4EB020E974756469616E742096206C92C9636F6C6520AB20E02054E9746F75616E20BB',
    '(test)\\' => '2874657374295C'
];
foreach ($cases as $input=>$expected) {
    check_pdf($text->invoke($service,$input)===str_replace(' ','',$expected),'encodage '.bin2hex($input));
}
$pdf=$build->invoke($service,[[['kind'=>'text','text'=>'École, année, réussite, Tétouan','bold'=>true],['kind'=>'text','text'=>'N° étudiant – l’École « à Tétouan »','y'=>650]]],null);
check_pdf(substr_count($pdf,'/Encoding /WinAnsiEncoding')===2,'polices normale et grasse');
check_pdf(str_contains($pdf,'<'.str_replace(' ','',$cases['N° étudiant – l’École « à Tétouan »']).'> Tj'),'octets accentués intégrés au PDF');
$path=tempnam(sys_get_temp_dir(),'ensa_pdf_test_');
if(!$path) throw new RuntimeException('Fichier de test indisponible.');
try {
    file_put_contents($path,"%PDF-1.4\n% Ancien PDF\n");
    check_pdf($current->invoke($service,$path)===false,'ancien PDF à régénérer');
    file_put_contents($path,$pdf);
    check_pdf($current->invoke($service,$path)===true,'nouveau PDF conservé');
} finally { unlink($path); }
