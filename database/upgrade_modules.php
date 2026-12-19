<?php
if(PHP_SAPI!=='cli') exit(1);
try {
    $file=dirname(__DIR__).'/config/database.php';
    if(!is_file($file)) throw new RuntimeException('Configuration database.php introuvable.');
    $c=require $file;
    $pdo=new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$c['host'],$c['port'],$c['database']),$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    foreach(['regles_academiques.sql','modules_academiques.sql'] as $name) {
        foreach(explode(';',file_get_contents(__DIR__.'/'.$name)) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
    }
    $catalog=$pdo->query('SELECT COUNT(*) FROM modules_catalogue')->fetchColumn();
    $enrollments=$pdo->query('SELECT COUNT(*) FROM modules_suivis')->fetchColumn();
    echo "Migration terminée : $catalog modules au catalogue, $enrollments inscriptions fictives aux modules. Les demandes existantes sont conservées.\n";
} catch(Throwable $e) { fwrite(STDERR,"Migration interrompue : ".$e->getMessage()."\n"); exit(1); }
