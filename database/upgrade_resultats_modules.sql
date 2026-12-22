CREATE TABLE IF NOT EXISTS resultats_modules (
    id_etudiant INT NOT NULL,
    id_annee INT NOT NULL,
    semestre VARCHAR(2) NOT NULL,
    code_module VARCHAR(30) NOT NULL,

    note_cc DECIMAL(4,2) NULL,
    note_tp DECIMAL(4,2) NULL,
    note_examen DECIMAL(4,2) NULL,
    moyenne DECIMAL(4,2) NULL,

    decision ENUM(
        'VALIDE',
        'NON_VALIDE',
        'ABSENT',
        'EN_ATTENTE'
    ) NOT NULL DEFAULT 'EN_ATTENTE',

    session ENUM(
        'NORMALE',
        'RATTRAPAGE'
    ) NOT NULL DEFAULT 'NORMALE',

    PRIMARY KEY (
        id_etudiant,
        id_annee,
        semestre,
        code_module
    ),

    FOREIGN KEY (
        id_etudiant,
        id_annee,
        semestre,
        code_module
    ) REFERENCES modules_suivis (
        id_etudiant,
        id_annee,
        semestre,
        code_module
    ),

    CHECK (semestre IN ('S1', 'S2')),

    CHECK (note_cc IS NULL OR note_cc BETWEEN 0 AND 20),
    CHECK (note_tp IS NULL OR note_tp BETWEEN 0 AND 20),
    CHECK (note_examen IS NULL OR note_examen BETWEEN 0 AND 20),
    CHECK (moyenne IS NULL OR moyenne BETWEEN 0 AND 20)
);

ALTER TABLE dossiers_academiques
ADD COLUMN moyenne_annuelle DECIMAL(4,2) NULL,
ADD COLUMN decision_jury ENUM(
    'ADMIS',
    'AJOURNE',
    'REDOUBLANT'
) NULL;