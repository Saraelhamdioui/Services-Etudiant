<?php
// Migration V3 : mémorisation durable de la vérification d'identité des étudiants.
// À lancer une seule fois sur une base existante :  php database\upgrade_v3.php  (sans effet destructif).
if (PHP_SAPI !== 'cli') exit(1);
$config = require dirname(__DIR__).'/config/database.php';
try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',$config['host'],$config['port'],$config['database']),$config['user'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if ($pdo->query("SHOW TABLES LIKE 'appareils_etudiants'")->fetch()) { echo "Déjà à jour : la table appareils_etudiants existe.\n"; exit(0); }
    $pdo->exec('CREATE TABLE appareils_etudiants (
 jeton_hash CHAR(64) PRIMARY KEY, id_etudiant INTEGER NOT NULL, date_verification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, derniere_utilisation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_etudiant) REFERENCES etudiants(id_etudiant)
)');
    echo "Mise à jour terminée : table appareils_etudiants créée. Données existantes conservées.\n";
} catch (Throwable $e) {
    fwrite(STDERR,"Mise à jour interrompue : ".$e->getMessage()."\n"); exit(1);
}
