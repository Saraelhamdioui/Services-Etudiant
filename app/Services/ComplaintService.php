<?php
namespace App\Services;
use App\Core\Database;
final class ComplaintService {
 public function __construct(private Database $db, private NotificationService $notifications) {}
 public static function reasons():array { return ['RETARD'=>'Retard de traitement','DOCUMENT'=>'Document délivré','ERREUR'=>'Erreur dans le dossier','AUTRE'=>'Autre']; }
 public static function resolveSubject(string $reason,string $custom):string {
  $reasons=self::reasons();
  if(!isset($reasons[$reason])) throw new \InvalidArgumentException('Choisissez l’objet de votre réclamation.');
  $subject=$reason==='AUTRE'?trim($custom):$reasons[$reason];
  $len=preg_match_all('/./us',$subject);
  if($len===false||$len<3||$len>150) throw new \InvalidArgumentException('Précisez l’objet de votre réclamation (3 à 150 caractères).');
  return $subject;
 }
 private function length(string $value): int { return preg_match_all('/./us',$value) ?: 0; }
 public function create(int $studentId,int $requestId,string $subject,string $reason,string $description): int {
  $subject=self::resolveSubject($reason,$subject);$description=trim($description);
  if($this->length($description)<10||$this->length($description)>10000) throw new \InvalidArgumentException('Vérifiez les champs de la réclamation.');
  $row=$this->db->all('SELECT d.id_demande,e.email FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE d.id_demande=? AND d.id_etudiant=?',[$requestId,$studentId])[0]??null;
  if(!$row) throw new \RuntimeException('Demande introuvable.');
  $id=$this->db->transaction(function(Database $db)use($requestId,$subject,$reason,$description):int{
   $id=$db->insert('INSERT INTO reclamations(id_demande,objet,motif,description) VALUES (?,?,?,?)',[$requestId,$subject,$reason,$description]);
   $db->execute('INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id) VALUES (NULL,?,?,?)',['DEPOT_RECLAMATION','RECLAMATION',$id]);
   return $id;
  });
  try {
   $this->notifications->send($row['email'],'Réclamation enregistrée','Votre réclamation « '.$subject.' » a bien été enregistrée. Référence : REC-'.$id.'.',null,$id,'DEPOT_RECLAMATION');
  } catch(\Throwable $e) { error_log('Notification réclamation '.$id.' : '.$e->getMessage()); }
  return $id;
 }
 public function reply(int $id,int $service,int $agentId,string $reply): void {
  $reply=trim($reply); if($reply===''||$this->length($reply)>10000) throw new \InvalidArgumentException('La réponse est obligatoire (10 000 caractères maximum).');
  $r=$this->db->all('SELECT r.id_reclamation,r.statut,d.id_demande,e.email FROM reclamations r JOIN demandes d ON d.id_demande=r.id_demande JOIN etudiants e ON e.id_etudiant=d.id_etudiant WHERE r.id_reclamation=? AND d.id_service=?',[$id,$service])[0]??null;
  if(!$r) throw new \RuntimeException('Réclamation introuvable pour votre service.');
  if($r['statut']==='TRAITEE') throw new \RuntimeException('Cette réclamation est déjà traitée.');
  $this->db->transaction(function(Database $db)use($id,$agentId,$reply){$db->execute('INSERT INTO reponses_reclamations(id_reclamation,id_agent,texte_reponse) VALUES (?,?,?)',[$id,$agentId,$reply]);$db->execute("UPDATE reclamations SET statut='TRAITEE',id_agent_prise_en_charge=?,date_traitement=CURRENT_TIMESTAMP WHERE id_reclamation=?",[$agentId,$id]);$db->execute('INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id) VALUES (?,?,?,?)',[$agentId,'REPONSE_RECLAMATION','RECLAMATION',$id]);});
  $this->notifications->send($r['email'],'Réponse à votre réclamation','Une réponse a été apportée à votre réclamation REC-'.$id.'.\n\n'.$reply,null,$id,'REPONSE_RECLAMATION');
 }
}
