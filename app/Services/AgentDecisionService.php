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
            return (string)$this->db->transaction(function (Database $db) use ($idDemande, $service, $idAgent, $decision, $motif, $code): string {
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
        } catch (\Throwable $e) {
            // Décision simultanée d'un autre agent : violation d'unicité => demande déjà décidée.
            $m = $e->getMessage();
            if ($e->getCode() === '23000' || stripos($m, 'UNIQUE') !== false || stripos($m, 'Duplicate entry') !== false) return self::ALREADY;
            throw $e;
        }
    }
}
