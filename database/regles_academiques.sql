CREATE TABLE IF NOT EXISTS dossiers_academiques (
 id_etudiant INTEGER NOT NULL,
 id_annee INTEGER NOT NULL,
 inscrit BOOLEAN NOT NULL DEFAULT FALSE,
 jury_valide BOOLEAN NOT NULL DEFAULT FALSE,
 s1_suivi BOOLEAN NOT NULL DEFAULT FALSE,
 s1_resultats BOOLEAN NOT NULL DEFAULT FALSE,
 s2_suivi BOOLEAN NOT NULL DEFAULT FALSE,
 s2_resultats BOOLEAN NOT NULL DEFAULT FALSE,
 PRIMARY KEY (id_etudiant,id_annee),
 FOREIGN KEY (id_etudiant) REFERENCES etudiants(id_etudiant),
 FOREIGN KEY (id_annee) REFERENCES annees_universitaires(id_annee),
 CHECK (s1_resultats=0 OR s1_suivi=1),
 CHECK (s2_resultats=0 OR s2_suivi=1)
);

INSERT INTO dossiers_academiques(id_etudiant,id_annee,inscrit,jury_valide,s1_suivi,s1_resultats,s2_suivi,s2_resultats)
 SELECT e.id_etudiant,a.id_annee,
 CASE WHEN a.libelle='2026-2027' AND e.cin='DEMO002' THEN 0 ELSE 1 END,
 CASE WHEN a.libelle='2025-2026' AND e.cin<>'DEMO001' THEN 1 ELSE 0 END,
 CASE WHEN a.libelle='2026-2027' AND e.cin='DEMO002' THEN 0 ELSE 1 END,
 CASE WHEN a.libelle='2026-2027' AND e.cin IN ('DEMO001','DEMO002') THEN 0 ELSE 1 END,
 CASE WHEN a.libelle='2025-2026' THEN 1 ELSE 0 END,
 CASE WHEN a.libelle='2025-2026' THEN 1 ELSE 0 END
 FROM etudiants e CROSS JOIN annees_universitaires a
 WHERE e.cin LIKE 'DEMO%' AND LENGTH(e.cin)=7 AND e.email LIKE 'etudiant%@etu.uae.ac.ma'
 AND a.libelle IN ('2025-2026','2026-2027')
 AND NOT EXISTS (SELECT 1 FROM dossiers_academiques d WHERE d.id_etudiant=e.id_etudiant AND d.id_annee=a.id_annee);

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'annee_universitaire','Année universitaire','SELECT',1 FROM types_documents t
 WHERE t.code='SCOLARITE' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='annee_universitaire');

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'annee_etude','Année d’étude','TEXTE',1 FROM types_documents t
 WHERE t.code='SCOLARITE' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='annee_etude');

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'entreprise','Nom de l’entreprise d’accueil','TEXTE',1 FROM types_documents t
 WHERE t.code='CONVENTION' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='entreprise');

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'adresse_entreprise','Adresse de l’entreprise','TEXTE',1 FROM types_documents t
 WHERE t.code='CONVENTION' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='adresse_entreprise');

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'telephone_entreprise','Téléphone de l’entreprise','TEXTE',0 FROM types_documents t
 WHERE t.code='CONVENTION' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='telephone_entreprise');

INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire)
 SELECT t.id_type_document,'email_entreprise','E-mail de l’entreprise','TEXTE',0 FROM types_documents t
 WHERE t.code='CONVENTION' AND NOT EXISTS (SELECT 1 FROM champs_types_documents c WHERE c.id_type_document=t.id_type_document AND c.code_champ='email_entreprise');
