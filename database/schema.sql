CREATE TABLE services (
 id_service INTEGER PRIMARY KEY AUTO_INCREMENT, code VARCHAR(30) NOT NULL UNIQUE, nom VARCHAR(80) NOT NULL, actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE TABLE annees_universitaires (
 id_annee INTEGER PRIMARY KEY AUTO_INCREMENT, libelle VARCHAR(9) NOT NULL UNIQUE, actif BOOLEAN NOT NULL DEFAULT TRUE, est_courante BOOLEAN NOT NULL DEFAULT FALSE
);
CREATE TABLE etudiants (
 id_etudiant INTEGER PRIMARY KEY AUTO_INCREMENT, numero_apogee VARCHAR(20) NOT NULL UNIQUE, cin VARCHAR(20) NOT NULL UNIQUE, email VARCHAR(190) NOT NULL UNIQUE, nom VARCHAR(80) NOT NULL, prenom VARCHAR(80) NOT NULL, filiere VARCHAR(30) NOT NULL
);
CREATE TABLE comptes_internes (
 id_compte INTEGER PRIMARY KEY AUTO_INCREMENT, id_service INTEGER NULL, nom VARCHAR(80) NOT NULL, prenom VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, login VARCHAR(80) NOT NULL UNIQUE, mot_de_passe_hash VARCHAR(255) NOT NULL, role_compte VARCHAR(10) NOT NULL, actif BOOLEAN NOT NULL DEFAULT TRUE, archive_le DATETIME NULL,
 FOREIGN KEY(id_service) REFERENCES services(id_service), CHECK ((role_compte='ADMIN' AND id_service IS NULL) OR (role_compte='AGENT' AND id_service IS NOT NULL))
);
CREATE TABLE types_documents (
 id_type_document INTEGER PRIMARY KEY AUTO_INCREMENT, id_service INTEGER NOT NULL, code VARCHAR(40) NOT NULL UNIQUE, libelle VARCHAR(100) NOT NULL, UNIQUE(id_type_document,id_service), FOREIGN KEY(id_service) REFERENCES services(id_service)
);
CREATE TABLE modeles_documents (
 id_modele INTEGER PRIMARY KEY AUTO_INCREMENT, id_type_document INTEGER NOT NULL UNIQUE, nom VARCHAR(100) NOT NULL, chemin_modele VARCHAR(255) NOT NULL, version_modele VARCHAR(20) NOT NULL DEFAULT '1', FOREIGN KEY(id_type_document) REFERENCES types_documents(id_type_document)
);
CREATE TABLE champs_types_documents (
 id_champ INTEGER PRIMARY KEY AUTO_INCREMENT, id_type_document INTEGER NOT NULL, code_champ VARCHAR(60) NOT NULL, libelle VARCHAR(100) NOT NULL, type_valeur VARCHAR(20) NOT NULL, obligatoire BOOLEAN NOT NULL DEFAULT TRUE, UNIQUE(id_type_document,code_champ), FOREIGN KEY(id_type_document) REFERENCES types_documents(id_type_document)
);
CREATE TABLE demandes (
 id_demande INTEGER PRIMARY KEY AUTO_INCREMENT, id_etudiant INTEGER NOT NULL, id_type_document INTEGER NOT NULL, id_service INTEGER NOT NULL, date_depot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, statut VARCHAR(20) NOT NULL DEFAULT 'EN_ATTENTE', date_decision DATETIME NULL, date_traitement DATETIME NULL,
 FOREIGN KEY(id_etudiant) REFERENCES etudiants(id_etudiant), FOREIGN KEY(id_type_document,id_service) REFERENCES types_documents(id_type_document,id_service), CHECK (statut IN ('EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE'))
);
CREATE TABLE valeurs_champs_demandes (
 id_demande INTEGER NOT NULL, id_champ INTEGER NOT NULL, valeur TEXT NOT NULL, PRIMARY KEY(id_demande,id_champ), FOREIGN KEY(id_demande) REFERENCES demandes(id_demande), FOREIGN KEY(id_champ) REFERENCES champs_types_documents(id_champ)
);
CREATE TABLE decisions_demandes (
 id_decision INTEGER PRIMARY KEY AUTO_INCREMENT, id_demande INTEGER NOT NULL UNIQUE, id_agent INTEGER NOT NULL, decision VARCHAR(20) NOT NULL, motif_refus TEXT NULL, date_decision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_demande) REFERENCES demandes(id_demande), FOREIGN KEY(id_agent) REFERENCES comptes_internes(id_compte), CHECK ((decision='ACCEPTEE' AND motif_refus IS NULL) OR (decision='REFUSEE' AND motif_refus IS NOT NULL AND LENGTH(TRIM(motif_refus))>0))
);
CREATE TABLE documents_generes (
 id_document INTEGER PRIMARY KEY AUTO_INCREMENT, id_demande INTEGER NOT NULL UNIQUE, id_modele INTEGER NOT NULL, id_agent_generateur INTEGER NOT NULL, chemin_fichier VARCHAR(255) NOT NULL, empreinte VARCHAR(64) NOT NULL, date_generation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_demande) REFERENCES demandes(id_demande), FOREIGN KEY(id_modele) REFERENCES modeles_documents(id_modele), FOREIGN KEY(id_agent_generateur) REFERENCES comptes_internes(id_compte)
);
CREATE TABLE reclamations (
 id_reclamation INTEGER PRIMARY KEY AUTO_INCREMENT, id_demande INTEGER NOT NULL, id_agent_prise_en_charge INTEGER NULL, objet VARCHAR(150) NOT NULL, motif VARCHAR(80) NOT NULL, description TEXT NOT NULL, statut VARCHAR(25) NOT NULL DEFAULT 'EN_ATTENTE', date_depot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, date_traitement DATETIME NULL,
 FOREIGN KEY(id_demande) REFERENCES demandes(id_demande), FOREIGN KEY(id_agent_prise_en_charge) REFERENCES comptes_internes(id_compte), CHECK (statut IN ('EN_ATTENTE','EN_COURS','TRAITEE'))
);
CREATE TABLE reponses_reclamations (
 id_reponse INTEGER PRIMARY KEY AUTO_INCREMENT, id_reclamation INTEGER NOT NULL UNIQUE, id_agent INTEGER NOT NULL, texte_reponse TEXT NOT NULL, date_reponse DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(id_reclamation) REFERENCES reclamations(id_reclamation), FOREIGN KEY(id_agent) REFERENCES comptes_internes(id_compte), CHECK(LENGTH(TRIM(texte_reponse))>0)
);
CREATE TABLE notifications (
 id_notification INTEGER PRIMARY KEY AUTO_INCREMENT, id_demande INTEGER NULL, id_reclamation INTEGER NULL, categorie VARCHAR(35) NOT NULL, destinataire VARCHAR(190) NOT NULL, statut_envoi VARCHAR(20) NOT NULL DEFAULT 'EN_ATTENTE', date_envoi DATETIME NULL,
 FOREIGN KEY(id_demande) REFERENCES demandes(id_demande), FOREIGN KEY(id_reclamation) REFERENCES reclamations(id_reclamation), CHECK ((id_demande IS NULL AND id_reclamation IS NOT NULL) OR (id_demande IS NOT NULL AND id_reclamation IS NULL)), CHECK(statut_envoi IN ('EN_ATTENTE','ENVOYEE','ECHEC'))
);
CREATE TABLE historique_actions (
 id_action INTEGER PRIMARY KEY AUTO_INCREMENT, id_compte INTEGER NULL, action_code VARCHAR(50) NOT NULL, objet_type VARCHAR(50) NOT NULL, objet_id INTEGER NULL, date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(id_compte) REFERENCES comptes_internes(id_compte)
);
CREATE TABLE appareils_etudiants (
 jeton_hash CHAR(64) PRIMARY KEY, id_etudiant INTEGER NOT NULL, date_verification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, derniere_utilisation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(id_etudiant) REFERENCES etudiants(id_etudiant)
);
CREATE VIEW v_demandes AS SELECT d.*, t.libelle AS document, s.nom AS service, e.numero_apogee FROM demandes d JOIN types_documents t ON t.id_type_document=d.id_type_document JOIN services s ON s.id_service=d.id_service JOIN etudiants e ON e.id_etudiant=d.id_etudiant;
CREATE VIEW v_historique_demandes AS SELECT d.*, x.decision, x.motif_refus, x.id_agent FROM v_demandes d JOIN decisions_demandes x ON x.id_demande=d.id_demande;
CREATE VIEW v_reclamations AS SELECT r.*, d.id_service, d.id_etudiant FROM reclamations r JOIN demandes d ON d.id_demande=r.id_demande;
CREATE VIEW v_statistiques_services AS SELECT s.id_service,s.nom,COUNT(d.id_demande) AS total, SUM(CASE WHEN d.statut='EN_ATTENTE' THEN 1 ELSE 0 END) AS en_attente,SUM(CASE WHEN d.statut='ACCEPTEE' THEN 1 ELSE 0 END) AS acceptees,SUM(CASE WHEN d.statut='REFUSEE' THEN 1 ELSE 0 END) AS refusees,SUM(CASE WHEN d.statut='TRAITEE' THEN 1 ELSE 0 END) AS traitees FROM services s LEFT JOIN demandes d ON s.id_service=d.id_service GROUP BY s.id_service,s.nom;
