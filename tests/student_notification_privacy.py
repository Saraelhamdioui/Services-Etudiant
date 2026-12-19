from pathlib import Path
root = Path(__file__).resolve().parents[1]
view = (root/'app/Views/student/reclamations.php').read_text()
controller = (root/'app/Controllers/ComplementController.php').read_text()
student_list = controller.split('private function studentList(',1)[1].split('private function studentRequests(',1)[0]
staff_list = controller.split('private function staffList(',1)[1].split('private function reply(',1)[0]
assert not any(term in view for term in ('Notifications', '$notifications', 'statut_envoi', 'date_envoi', 'destinataire'))
assert 'notifications' not in student_list
assert 'd.id_etudiant=?' in student_list
assert all(term in view for term in ('REC-', 'objet', 'statut', 'texte_reponse', 'date_depot'))
assert 'FROM notifications' in staff_list and "'notifications'=>$notices" in staff_list
assert 'new NotificationService($db)' in controller
print('PASS: Student tracking hides technical notifications and preserves complaint status, reference and replies; staff notifications remain available.')
