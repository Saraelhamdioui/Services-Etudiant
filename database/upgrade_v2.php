<?php
if (PHP_SAPI !== 'cli') exit(1);
$config = require dirname(__DIR__).'/config/database.php';
try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$config['host'],$config['port'],$config['database']),$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if (!$pdo->query("SHOW COLUMNS FROM comptes_internes LIKE 'archive_le'")->fetch()) {
        $pdo->exec('ALTER TABLE comptes_internes ADD COLUMN archive_le DATETIME NULL');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE etudiants SET nom=?,prenom=?,filiere=? WHERE email=? AND numero_apogee=? AND cin=? AND nom=? AND prenom=?');
    $file = fopen(__DIR__.'/etudiants-demo.csv','r');
    fgetcsv($file,0,',','"','');
    $count=0;
    while (($row=fgetcsv($file,0,',','"',''))!==false) {
        [$email,$apogee,$cin,$nom,$prenom,$filiere]=$row;
        $stmt->execute([$nom,$prenom,$filiere,$email,$apogee,$cin,'Demo'.substr($cin,4),'Etudiant']);
        $count += $stmt->rowCount();
    }
    fclose($file); $pdo->commit();
    echo "Mise à jour terminée : $count étudiants fictifs renommés. Données existantes conservées.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,"Mise à jour interrompue : ".$e->getMessage()."\n"); exit(1);
}
