CREATE TRIGGER historique_no_update BEFORE UPDATE ON historique_actions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historique immuable';
CREATE TRIGGER historique_no_delete BEFORE DELETE ON historique_actions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historique immuable';
