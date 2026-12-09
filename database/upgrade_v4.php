
<?php
// Migration V4 : champs détaillés des demandes
// et référentiel des années universitaires.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$config = require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        ),
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    // 1. Création du référentiel des années universitaires
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS annees_universitaires (
            id_annee INTEGER PRIMARY KEY AUTO_INCREMENT,
            libelle VARCHAR(9) NOT NULL UNIQUE,
            actif BOOLEAN NOT NULL DEFAULT TRUE,
            est_courante BOOLEAN NOT NULL DEFAULT FALSE
        )
    ");

    // 2. Désactivation des anciennes années
    $pdo->exec("
        UPDATE annees_universitaires
        SET actif = 0, est_courante = 0
    ");

    // 3. Insertion des cinq années universitaires
    $stmt = $pdo->prepare("
        INSERT INTO annees_universitaires
            (libelle, actif, est_courante)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            actif = VALUES(actif),
            est_courante = VALUES(est_courante)
    ");

    $annees = [
        ['2026-2027', 1, 1],
        ['2025-2026', 1, 0],
        ['2024-2025', 1, 0],
        ['2023-2024', 1, 0],
        ['2022-2023', 1, 0],
    ];

    foreach ($annees as $annee) {
        $stmt->execute($annee);
    }

    // 4. Renommage sécurisé des anciens champs du stage
    // Ne pas renommer un champ si son nom legacy existe déjà.
    $pdo->exec("
        UPDATE champs_types_documents AS original
        LEFT JOIN champs_types_documents AS existing
            ON existing.id_type_document = original.id_type_document
            AND existing.code_champ = CONCAT('legacy_', original.code_champ)
        SET
            original.code_champ = CONCAT('legacy_', original.code_champ),
            original.obligatoire = 0
        WHERE original.id_type_document = 4
            AND original.code_champ IN (
                'organisme',
                'date_debut',
                'date_fin'
            )
            AND existing.code_champ IS NULL
    ");

    // 5. Définition des champs des trois formulaires
    $fields = [
        // Attestation de réussite
        [2, 'annee_universitaire', 'Année universitaire', 'SELECT', 1],

        // Relevé de notes
        [3, 'type_releve', 'Type de relevé', 'SELECT', 1],
        [3, 'annee_universitaire', 'Année universitaire', 'SELECT', 0],
        [3, 'semestre', 'Semestre', 'SELECT', 0],
        [3, 'nom_module', 'Nom du module', 'TEXTE', 0],

        // Demande de stage
        [4, 'encadrant_entreprise', 'Encadrant de l’entreprise', 'TEXTE', 1],
        [4, 'fonction_encadrant', 'Fonction de l’encadrant de l’entreprise', 'TEXTE', 1],
        [4, 'telephone_encadrant', 'Tél. de l’encadrant de l’entreprise', 'TEXTE', 1],
        [4, 'email_encadrant', 'Email de l’encadrant de l’entreprise', 'TEXTE', 1],
        [4, 'encadrant_ensa', 'Encadrant de l’ENSA', 'SELECT', 1],
        [4, 'annee_universitaire', 'Année universitaire', 'AUTO', 1],
        [4, 'date_debut', 'Stage du', 'DATE', 1],
        [4, 'date_fin', 'Stage au', 'DATE', 1],
        [4, 'sujet_stage', 'Sujet du stage', 'TEXTAREA', 1]
    ];

    // 6. Insertion ou mise à jour des champs
    $stmt = $pdo->prepare("
        INSERT INTO champs_types_documents
            (id_type_document, code_champ, libelle, type_valeur, obligatoire)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            libelle = VALUES(libelle),
            type_valeur = VALUES(type_valeur),
            obligatoire = VALUES(obligatoire)
    ");

    foreach ($fields as $field) {
        $stmt->execute($field);
    }

    echo "Migration V4 terminée : années universitaires et champs des trois formulaires configurés.\n";

} catch (Throwable $e) {
    fwrite(
        STDERR,
        "Migration V4 interrompue : " . $e->getMessage() . "\n" .
        "Fichier : " . $e->getFile() . "\n" .
        "Ligne : " . $e->getLine() . "\n"
    );

    exit(1);
}
