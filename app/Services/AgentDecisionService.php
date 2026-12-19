<?php
namespace App\Services;
use App\Core\Database;

/**
 * Décision d'un agent sur une demande (acceptation / refus avec motif).
 * Une seule transaction : décision + statut + trace dans historique_actions.
 * La contrainte UNIQUE(decisions_demandes.id_demande) garantit qu'une demande ne reçoit qu'une décision,
 * même si deux agents cliquent en même temps.
 */
final class AgentDecisionService {
    public const OK = 'OK';
    public const NOT_FOUND = 'NOT_FOUND';
    public const ALREADY = 'ALREADY';
    public const MOTIF = 'MOTIF';
    public const MOTIF_MAX = 1000;

    public function __construct(private Database $db) {}

    /** Supprime les espaces (y compris insécables) en début et fin de motif. */
    public static function cleanMotif(string $motif): string {
        return preg_replace('/^[\s\p{Z}\x{200B}]+|[\s\p{Z}\x{200B}]+$/u', '', $motif) ?? '';
    }

    public static function motifValid(string $motif): bool {
        return $motif !== '' && preg_match_all('/./su', $motif) <= self::MOTIF_MAX;
    }

    /**
     * @param string $decision 'ACCEPTEE' ou 'REFUSEE'
     * @return string constante de résultat (OK, NOT_FOUND, ALREADY, MOTIF)
     */
    public function decide(int $idDemande, int $service, int $idAgent, string $decision, string $motif = ''): string {
        if (!in_array($decision, ['ACCEPTEE','REFUSEE'], true)) throw new \InvalidArgumentException('Décision inconnue.');
        $motif = self::cleanMotif($motif);
        if ($decision === 'REFUSEE' && !self::motifValid($motif)) return self::MOTIF;
        $code = $decision === 'ACCEPTEE' ? 'ACCEPTATION_DEMANDE' : 'REFUS_DEMANDE';
        try {
            $result = (string)$this->db->transaction(function (Database $db) use ($idDemande, $service, $idAgent, $decision, $motif, $code): string {
                // 1-2. La demande doit exister ET appartenir au service de l'agent
                $row = $db->all('SELECT statut FROM demandes WHERE id_demande=? AND id_service=?', [$idDemande, $service])[0] ?? null;
                if (!$row) return self::NOT_FOUND;
                // 3. Elle doit être en attente et ne pas avoir déjà de décision
                if ($row['statut'] !== 'EN_ATTENTE' || $db->all('SELECT id_decision FROM decisions_demandes WHERE id_demande=?', [$idDemande])) return self::ALREADY;
                // 4-6. Décision, agent responsable, date (UNIQUE sur id_demande = filet de sécurité)
                $db->execute('INSERT INTO decisions_demandes(id_demande,id_agent,decision,motif_refus) VALUES (?,?,?,?)', [$idDemande, $idAgent, $decision, $decision === 'REFUSEE' ? $motif : null]);
                // 7. Statut et date de décision identique à celle de la décision
                $db->execute('UPDATE demandes SET statut=?, date_decision=(SELECT date_decision FROM decisions_demandes WHERE id_demande=?) WHERE id_demande=? AND id_service=? AND statut=?', [$decision, $idDemande, $idDemande, $service, 'EN_ATTENTE']);
                $check = $db->all('SELECT statut FROM demandes WHERE id_demande=?', [$idDemande])[0]['statut'] ?? '';
                if ($check !== $decision) throw new \RuntimeException('Conflit : le statut n’a pas pu être mis à jour.');
                // 8. Trace dans l'historique des activités (table immuable)
                $db->execute('INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id) VALUES (?,?,?,?)', [$idAgent, $code, 'DEMANDE', $idDemande]);
                return self::OK;
            });
            if ($result === self::OK) {
                $this->notifyStudent($idDemande, $decision, $motif);
            }
            return $result;
        } catch (\Throwable $e) {
            // Décision simultanée d'un autre agent : violation d'unicité => demande déjà décidée.
            $m = $e->getMessage();
            if ($e->getCode() === '23000' || stripos($m, 'UNIQUE') !== false || stripos($m, 'Duplicate entry') !== false) return self::ALREADY;
            throw $e;
        }
    }
    /** Les notifications et le PDF sont produits après validation de la décision. */
    private function notifyStudent(int $requestId, string $decision, string $motif): void {
        try {
            $student = $this->db->all('SELECT e.email,e.prenom,d.id_demande,d.date_depot,t.libelle FROM demandes d JOIN etudiants e ON e.id_etudiant=d.id_etudiant JOIN types_documents t ON t.id_type_document=d.id_type_document WHERE d.id_demande=?', [$requestId])[0] ?? null;
            if (!$student) return;
            $notifications = new NotificationService($this->db);
            $reference = demande_reference($requestId,(string)$student['date_depot']);
            if ($decision === 'ACCEPTEE') {
                try {
                    [$relative] = (new PdfService($this->db))->generate($requestId, true, false);
                    $path = dirname(__DIR__,2).'/'.$relative;
                } catch (\Throwable $e) {
                    error_log('Génération PDF demande '.$requestId.' : '.$e->getMessage());
                    $notifications->send($student['email'], 'Demande acceptée', "Votre demande a été acceptée. Le document est en cours de préparation.\nRéférence : ".$reference, $requestId, null, 'DEMANDE_ACCEPTEE');
                    return;
                }
                $body = 'Bonjour '.$student['prenom'].",\n\nVotre demande « ".$student['libelle']." » a été acceptée. Votre document PDF est joint à ce message.\n\nRéférence : ".$reference."\n\nVous pouvez également télécharger ce document dans le suivi de votre demande.";
                $notifications->send($student['email'], 'Demande acceptée - '.$reference, $body, $requestId, null, 'DEMANDE_ACCEPTEE', $path, $reference.'.pdf');
            } else {
                $notifications->send($student['email'], 'Demande refusée - '.$reference, 'Bonjour '.$student['prenom'].",\n\nVotre demande « ".$student['libelle']." » a été refusée.\nMotif : ".$motif."\n\nRéférence : ".$reference, $requestId, null, 'DEMANDE_REFUSEE');
            }
        } catch (\Throwable $e) {
            // Une panne du service de messagerie ne doit jamais annuler une décision déjà enregistrée.
            error_log('Notification décision demande '.$requestId.' : '.$e->getMessage());
        }
    }

}
