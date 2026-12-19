<?php
if(PHP_SAPI!=='cli') exit(1);
if(!in_array('mysql',PDO::getAvailableDrivers(),true)) {fwrite(STDERR,"Extension pdo_mysql manquante. Utilisez le PHP de XAMPP.\n");exit(1);}
$file=dirname(__DIR__).'/config/database.php';
if(!is_file($file)) {fwrite(STDERR,"Copiez config/database.example.php vers config/database.php.\n");exit(1);}
$c=require $file;
try {
 if(!preg_match('/^[a-zA-Z0-9_]+$/D',$c['database'])) throw new RuntimeException('Nom de base invalide.');
 $pdo=new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4',$c['host'],$c['port']),$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $db=$c['database'];
 $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
 $pdo->exec("USE `$db`");
 if($pdo->query('SHOW FULL TABLES')->fetch()) throw new RuntimeException('La base contient déjà des objets. Installation annulée pour protéger les données. Choisissez une nouvelle base vide.');
 foreach(['schema.sql','triggers.sql','seed.sql','regles_academiques.sql','modules_academiques.sql'] as $name) {
  foreach(explode(';',file_get_contents(__DIR__.'/'.$name)) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
 }
 echo "Installation terminée : 19 tables, 4 vues, 2 triggers, 4 modèles PDF, 101 étudiants, 3 comptes internes.\n";
} catch(Throwable $e) {fwrite(STDERR,"Installation interrompue : ".$e->getMessage()."\nEn cas d'installation partielle, utilisez une nouvelle base vide.\n");exit(1);}
