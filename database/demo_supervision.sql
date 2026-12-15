-- Donnees de demonstration pour la supervision SuperAdmin.
-- A executer UNE SEULE FOIS apres database/install.php, sur une base de demonstration.
-- A supprimer des que les modules decisions, PDF, reclamations et e-mails produisent leurs propres donnees.
-- Ne jamais utiliser en production. Aucun document PDF n'est cree : ils sont generes par le module PDF.

-- Demande 1 (Scolarite) : acceptee par l'agent Scolarite, e-mail envoye
UPDATE demandes SET statut='ACCEPTEE',date_decision='2026-12-05 10:00:00' WHERE id_demande=1;
INSERT INTO decisions_demandes(id_demande,id_agent,decision,date_decision)
VALUES (1,(SELECT id_compte FROM comptes_internes WHERE login='agent'),'ACCEPTEE','2026-12-05 10:00:00');
INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi,date_envoi)
VALUES (1,'DEMANDE_ACCEPTEE',(SELECT e.email FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=1),'ENVOYEE','2026-12-05 10:01:00');

-- Demande 4 (Stage) : refusee par l'agent Stage, e-mail en echec
UPDATE demandes SET statut='REFUSEE',date_decision='2026-12-05 11:00:00' WHERE id_demande=4;
INSERT INTO decisions_demandes(id_demande,id_agent,decision,motif_refus,date_decision)
VALUES (4,(SELECT id_compte FROM comptes_internes WHERE login='stage'),'REFUSEE','Dossier incomplet : convention non signee','2026-12-05 11:00:00');
INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi)
VALUES (4,'DEMANDE_REFUSEE',(SELECT e.email FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=4),'ECHEC');

-- Reclamations : une en attente (demande refusee), une traitee avec reponse
INSERT INTO reclamations(id_demande,objet,motif,description,statut,date_depot)
VALUES (4,'Refus de ma convention de stage','ERREUR','Je pense que mon dossier etait complet. Merci de reexaminer ma demande.','EN_ATTENTE','2026-12-06 09:00:00');
INSERT INTO reclamations(id_demande,id_agent_prise_en_charge,objet,motif,description,statut,date_depot,date_traitement)
VALUES (1,(SELECT id_compte FROM comptes_internes WHERE login='agent'),'Document recu avec retard','RETARD','Ma demande a ete traitee apres plusieurs jours.','TRAITEE','2026-12-04 09:00:00','2026-12-05 12:00:00');
INSERT INTO reponses_reclamations(id_reclamation,id_agent,texte_reponse,date_reponse)
VALUES ((SELECT MAX(id_reclamation) FROM reclamations),(SELECT id_compte FROM comptes_internes WHERE login='agent'),'Votre attestation a bien ete acceptee le 5 decembre.','2026-12-05 12:00:00');

-- Traces d'audit correspondantes (journal des activites)
INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action)
VALUES ((SELECT id_compte FROM comptes_internes WHERE login='agent'),'ACCEPTATION_DEMANDE','DEMANDE',1,'2026-12-05 10:00:00');
INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action)
VALUES ((SELECT id_compte FROM comptes_internes WHERE login='stage'),'REFUS_DEMANDE','DEMANDE',4,'2026-12-05 11:00:00');
INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action)
VALUES (NULL,'DEPOT_RECLAMATION','RECLAMATION',1,'2026-12-06 09:00:00');
INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action)
VALUES ((SELECT id_compte FROM comptes_internes WHERE login='agent'),'REPONSE_RECLAMATION','RECLAMATION',2,'2026-12-05 12:00:00');
