<?php
if(PHP_SAPI!=='cli') exit(1);
try {
    $file=dirname(__DIR__).'/config/database.php';
    if(!is_file($file)) throw new RuntimeException('Configuration database.php introuvable.');
    $c=require $file;
    $pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$c['host'],$c['port'],$c['database']),$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    foreach(explode(';',file_get_contents(__DIR__.'/regles_academiques.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
    $count=$pdo->query('SELECT COUNT(*) FROM dossiers_academiques')->fetchColumn();
    echo "Migration terminée : $count dossiers académiques. Les demandes existantes sont conservées.\n";
} catch(Throwable $e) { fwrite(STDERR,"Migration interrompue : ".$e->getMessage()."\n"); exit(1); }
