-- Donnees de demonstration pour la supervision SuperAdmin.
-- A executer UNE SEULE FOIS apres database/install.php, sur une base de demonstration.
-- A supprimer des que les modules decisions, PDF, reclamations et e-mails produisent leurs propres donnees.
-- Ne jamais utiliser en production.

INSERT INTO modeles_documents(id_type_document,nom,chemin_modele,version_modele)
VALUES (1,'Modele attestation de scolarite (demo)','storage/modeles/demo.docx','demo');

-- Demande 1 (Scolarite) : acceptee par l'agent Scolarite, PDF genere, e-mail envoye
UPDATE demandes SET statut='TRAITEE',date_decision='2026-12-05 10:00:00',date_traitement='2026-12-05 10:05:00' WHERE id_demande=1;
INSERT INTO decisions_demandes(id_demande,id_agent,decision,date_decision)
VALUES (1,(SELECT id_compte FROM comptes_internes WHERE login='agent'),'ACCEPTEE','2026-12-05 10:00:00');
INSERT INTO documents_generes(id_demande,id_modele,id_agent_generateur,chemin_fichier,empreinte,date_generation)
VALUES (1,(SELECT id_modele FROM modeles_documents WHERE version_modele='demo'),(SELECT id_compte FROM comptes_internes WHERE login='agent'),'storage/documents/demo-1.pdf','3f2a9c71d4e85b60a1c7e9f20b4d6a83c5e1f7092b8d4a6c1e3f5a7b9d0c2e48','2026-12-05 10:05:00');
INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi,date_envoi)
VALUES (1,'ACCEPTATION',(SELECT e.email FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=1),'ENVOYEE','2026-12-05 10:06:00');

-- Demande 4 (Stage) : refusee par l'agent Stage, e-mail en echec
UPDATE demandes SET statut='REFUSEE',date_decision='2026-12-05 11:00:00' WHERE id_demande=4;
INSERT INTO decisions_demandes(id_demande,id_agent,decision,motif_refus,date_decision)
VALUES (4,(SELECT id_compte FROM comptes_internes WHERE login='stage'),'REFUSEE','Dossier incomplet : convention non signee','2026-12-05 11:00:00');
INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi)
VALUES (4,'REFUS',(SELECT e.email FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=4),'ECHEC');

-- Reclamations : une en attente (demande refusee), une traitee avec reponse
INSERT INTO reclamations(id_demande,objet,motif,description,statut,date_depot)
VALUES (4,'Refus de ma convention de stage','REFUS','Je pense que mon dossier etait complet. Merci de reexaminer ma demande.','EN_ATTENTE','2026-12-06 09:00:00');
INSERT INTO reclamations(id_demande,id_agent_prise_en_charge,objet,motif,description,statut,date_depot,date_traitement)
VALUES (1,(SELECT id_compte FROM comptes_internes WHERE login='agent'),'Document recu avec retard','RETARD','Ma demande a ete traitee apres plusieurs jours.','TRAITEE','2026-12-04 09:00:00','2026-12-05 12:00:00');
INSERT INTO reponses_reclamations(id_reclamation,id_agent,texte_reponse,date_reponse)
VALUES ((SELECT MAX(id_reclamation) FROM reclamations),(SELECT id_compte FROM comptes_internes WHERE login='agent'),'Votre attestation a bien ete envoyee par e-mail le 5 decembre.','2026-12-05 12:00:00');
