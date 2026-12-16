<?php
// Charge les donnees de demonstration de la supervision SuperAdmin (database/demo_supervision.sql).
// Usage : php database/demo_supervision.php        (une seule fois, apres install.php)
//         php database/demo_supervision.php --dry-run   (affiche seulement le nombre de requetes)
if(PHP_SAPI!=='cli') exit(1);
$lines=array_filter(file(__DIR__.'/demo_supervision.sql',FILE_IGNORE_NEW_LINES),static fn($l)=>!str_starts_with(ltrim($l),'--'));
$statements=array_values(array_filter(array_map('trim',explode(';',implode("\n",$lines))),static fn($s)=>$s!==''));
if(in_array('--dry-run',$argv,true)){echo count($statements)." requetes a executer.\n";exit(0);}
if(!in_array('mysql',PDO::getAvailableDrivers(),true)){fwrite(STDERR,"Extension pdo_mysql manquante. Utilisez le PHP de XAMPP.\n");exit(1);}
$file=dirname(__DIR__).'/config/database.php';
if(!is_file($file)){fwrite(STDERR,"Copiez config/database.example.php vers config/database.php.\n");exit(1);}
$c=require $file;
try {
 if(!preg_match('/^[a-zA-Z0-9_]+$/D',$c['database'])) throw new RuntimeException('Nom de base invalide.');
 $pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$c['host'],$c['port'],$c['database']),$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 if((int)$pdo->query('SELECT COUNT(*) FROM decisions_demandes')->fetchColumn()>0||(int)$pdo->query('SELECT COUNT(*) FROM reclamations')->fetchColumn()>0)
  throw new RuntimeException('La base contient deja des decisions ou des reclamations. Chargement annule pour proteger les donnees.');
 $pdo->beginTransaction();
 foreach($statements as $sql) $pdo->exec($sql);
 $pdo->commit();
 echo "Donnees de demonstration chargees : 2 decisions, 2 notifications, 2 reclamations, 4 traces d'audit.\n";
} catch(Throwable $e) {
 if(isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
 fwrite(STDERR,"Chargement interrompu : ".$e->getMessage()."\n");exit(1);
}
