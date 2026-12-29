<?php
// G├®n├¿re le PDF d'une demande accept├®e et le renvoie par e-mail.
// En cas d'├®chec, affiche la vraie cause.
// Usage : php database/renvoyer_document.php 10
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';

use App\Core\PdoDatabase;
use App\Services\{PdfService, NotificationService};

$id = (int)($argv[1] ?? 0);
if ($id < 1) exit("Usage : php database/renvoyer_document.php <numero_demande>\n");

try {
    $db = PdoDatabase::connect(require dirname(__DIR__).'/config/database.php');

    [$relative] = (new PdfService($db))->generate($id, true, false);
    echo "PDF g├®n├®r├® : $relative\n";

    $e = $db->all('SELECT e.email, e.prenom, d.date_depot FROM demandes d
        JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=?', [$id])[0];
    $reference = demande_reference($id, (string)$e['date_depot']);

    (new NotificationService($db))->send(
        $e['email'],
        'Votre document - '.$reference,
        'Bonjour '.$e['prenom'].",\n\nVeuillez trouver ci-joint votre document.\n\nR├®f├®rence : ".$reference,
        $id, null, 'DEMANDE_ACCEPTEE',
        dirname(__DIR__).'/'.$relative,
        $reference.'.pdf'
    );
    $n = $db->all('SELECT statut_envoi FROM notifications WHERE id_demande=? ORDER BY id_notification DESC LIMIT 1', [$id])[0];
    echo "Statut de l'envoi : ".$n['statut_envoi']."\n";
} catch (Throwable $erreur) {
    echo "├ëCHEC : ".$erreur->getMessage()."\n";
    exit(1);
}
