<?php
// Crée la table des notes et la remplit avec des notes FICTIVES pour les comptes DEMO.
// Peut être relancée sans risque. Usage : php database/upgrade_notes.php
if (PHP_SAPI !== 'cli') exit(1);
$c = require dirname(__DIR__).'/config/database.php';
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['database']),
    $c['user'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

$pdo->exec("CREATE TABLE IF NOT EXISTS resultats_modules (
    id_etudiant INT NOT NULL,
    id_annee INT NOT NULL,
    semestre VARCHAR(2) NOT NULL,
    code_module VARCHAR(30) NOT NULL,
    moyenne DECIMAL(4,2) NULL,
    decision VARCHAR(12) NOT NULL DEFAULT 'EN_ATTENTE',
    PRIMARY KEY (id_etudiant, id_annee, semestre, code_module),
    FOREIGN KEY (id_etudiant, id_annee, semestre, code_module)
        REFERENCES modules_suivis (id_etudiant, id_annee, semestre, code_module),
    CHECK (moyenne IS NULL OR moyenne BETWEEN 0 AND 20)
)");

// 1) Inscrire aux modules les comptes DEMO qui n'en ont pas (ex. compte ajouté à la main).
$courante = (int)$pdo->query('SELECT libelle FROM annees_universitaires WHERE est_courante=1')->fetchColumn();
$dossiers = $pdo->query("SELECT d.*, e.filiere, a.libelle FROM dossiers_academiques d
    JOIN etudiants e ON e.id_etudiant=d.id_etudiant
    JOIN annees_universitaires a ON a.id_annee=d.id_annee WHERE e.cin LIKE 'DEMO%'")->fetchAll();
$existe = $pdo->prepare('SELECT COUNT(*) FROM modules_suivis WHERE id_etudiant=? AND id_annee=? AND semestre=?');
$inscrire = $pdo->prepare('INSERT INTO modules_suivis(id_etudiant,id_annee,semestre,code_module)
    SELECT ?,?,?,code_module FROM modules_catalogue WHERE programme=? AND semestre_cycle=? AND demo_selection=1');
foreach ($dossiers as $d) {
    if (!preg_match('/^([A-Z]+)([1-3])$/', $d['filiere'], $m)) continue;
    $an = (int)$m[2] - ($courante - (int)$d['libelle']);
    $programme = $m[1];
    if ($an < 1) { $programme = '2AP'; $an += 2; }
    if ($an < 1) continue;
    foreach (['S1'=>2*$an-1, 'S2'=>2*$an] as $sem => $cycle) {
        if (!$d[strtolower($sem).'_resultats']) continue;
        $existe->execute([$d['id_etudiant'], $d['id_annee'], $sem]);
        if (!$existe->fetchColumn()) $inscrire->execute([$d['id_etudiant'], $d['id_annee'], $sem, $programme, $cycle]);
    }
}

// 2) Notes fictives entre 12 et 18.
$lignes = $pdo->query("SELECT s.* FROM modules_suivis s
    JOIN etudiants e ON e.id_etudiant=s.id_etudiant
    JOIN dossiers_academiques d ON d.id_etudiant=s.id_etudiant AND d.id_annee=s.id_annee
    WHERE e.cin LIKE 'DEMO%' AND ((s.semestre='S1' AND d.s1_resultats=1) OR (s.semestre='S2' AND d.s2_resultats=1))")->fetchAll();
$note = $pdo->prepare("INSERT IGNORE INTO resultats_modules(id_etudiant,id_annee,semestre,code_module,moyenne,decision) VALUES (?,?,?,?,?,'VALIDE')");
$total = 0;
$pdo->beginTransaction();
foreach ($lignes as $l) {
    $valeur = 12 + (crc32($l['id_etudiant'].'|'.$l['id_annee'].'|'.$l['code_module']) % 61) / 10;
    $note->execute([$l['id_etudiant'], $l['id_annee'], $l['semestre'], $l['code_module'], $valeur]);
    $total += $note->rowCount();
}
$pdo->commit();
echo "Migration terminée : $total notes fictives ajoutées.\n";