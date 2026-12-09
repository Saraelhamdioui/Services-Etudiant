<?php
namespace App\Models;
use App\Core\Database;

/**
 * Lecture des demandes pour l'espace Agent (Meryem).
 * Toutes les requêtes sont paramétrées et filtrées par id_service : le service est TOUJOURS
 * fourni par le compte authentifié, jamais par le navigateur. Aucune écriture dans ce modèle.
 */
final class AgentDemande {
    public const STATUTS = ['EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE'];
    public const STATUTS_DECIDES = ['ACCEPTEE','REFUSEE','TRAITEE'];
    public const PER_PAGE = 10;

    private const SELECT = 'SELECT d.id_demande,d.statut,d.date_depot,t.id_type_document,t.libelle AS document,s.nom AS service,e.nom,e.prenom,e.email,e.numero_apogee,e.cin,x.decision,x.motif_refus,x.date_decision,c.prenom AS agent_prenom,c.nom AS agent_nom';
    private const FROM = ' FROM demandes d JOIN types_documents t ON t.id_type_document=d.id_type_document JOIN services s ON s.id_service=d.id_service JOIN etudiants e ON e.id_etudiant=d.id_etudiant LEFT JOIN decisions_demandes x ON x.id_demande=d.id_demande LEFT JOIN comptes_internes c ON c.id_compte=x.id_agent';

    public function __construct(private Database $db) {}

    /** Types de documents du service de l'agent. */
    public function types(int $service): array {
        return $this->db->all('SELECT id_type_document,libelle FROM types_documents WHERE id_service=? ORDER BY id_type_document', [$service]);
    }

    /** Totaux du service (vue v_statistiques_services, filtrée sur le service). */
    public function totals(int $service): array {
        $row = $this->db->all('SELECT total,en_attente,acceptees,refusees,traitees FROM v_statistiques_services WHERE id_service=?', [$service])[0] ?? [];
        $out = [];
        foreach (['total','en_attente','acceptees','refusees','traitees'] as $k) $out[$k] = (int)($row[$k] ?? 0);
        return $out;
    }

    /** Répartition par type de document (les types sans demande apparaissent avec 0). */
    public function byType(int $service): array {
        $rows = $this->db->all("SELECT t.id_type_document,t.libelle,COUNT(d.id_demande) AS total,SUM(CASE WHEN d.statut='EN_ATTENTE' THEN 1 ELSE 0 END) AS en_attente,SUM(CASE WHEN d.statut='ACCEPTEE' THEN 1 ELSE 0 END) AS acceptees,SUM(CASE WHEN d.statut='REFUSEE' THEN 1 ELSE 0 END) AS refusees,SUM(CASE WHEN d.statut='TRAITEE' THEN 1 ELSE 0 END) AS traitees FROM types_documents t LEFT JOIN demandes d ON d.id_type_document=t.id_type_document AND d.id_service=t.id_service WHERE t.id_service=? GROUP BY t.id_type_document,t.libelle ORDER BY t.id_type_document", [$service]);
        foreach ($rows as &$r) foreach (['total','en_attente','acceptees','refusees','traitees'] as $k) $r[$k] = (int)$r[$k];
        return $rows;
    }

    /** Tronque à $n caractères (UTF-8) sans dépendre de l'extension mbstring. */
    public static function cut(string $s, int $n, string $suffix = '…'): string {
        return preg_match('/^.{0,'.$n.'}$/su', $s) ? $s : (preg_match('/^.{0,'.$n.'}/su', $s, $m) ? $m[0].$suffix : '');
    }

    /**
     * Nettoie les filtres reçus en GET. Retourne [filtres propres, messages d'erreur].
     * Toute valeur inattendue est ignorée ou remplacée par une valeur neutre.
     */
    public static function cleanFilters(array $src, bool $history, array $typeIds): array {
        $f = ['q'=>'','statut'=>'','type'=>0,'du'=>'','au'=>''];
        $errors = [];
        $q = is_string($src['q'] ?? null) ? trim($src['q']) : '';
        $f['q'] = self::cut($q, 40, '');
        if ($f['q'] !== '' && !preg_match('/^DEM-\d{4}-\d{1,6}$/i', $f['q']) && !ctype_digit($f['q'])) {
            $errors[] = 'Recherche invalide : saisissez un numéro Apogée ou une référence (exemple : DEM-2026-000006).';
        }
        $statut = is_string($src['statut'] ?? null) ? $src['statut'] : '';
        if (in_array($statut, $history ? self::STATUTS_DECIDES : self::STATUTS, true)) $f['statut'] = $statut;
        $type = filter_var($src['type'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($type !== false && in_array((int)$type, $typeIds, true)) $f['type'] = (int)$type;
        foreach (['du','au'] as $k) {
            $v = is_string($src[$k] ?? null) ? $src[$k] : '';
            $d = $v === '' ? null : \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            if ($v !== '' && (!$d || $d->format('Y-m-d') !== $v)) { $errors[] = 'Date invalide ignorée.'; continue; }
            $f[$k] = $v;
        }
        if ($f['du'] !== '' && $f['au'] !== '' && $f['du'] > $f['au']) { $errors[] = 'La date de début doit précéder la date de fin : la période est ignorée.'; $f['du'] = $f['au'] = ''; }
        return [$f, array_values(array_unique($errors))];
    }

    /** Construit la clause WHERE (toujours limitée au service) et ses paramètres. */
    private function where(int $service, array $f, bool $history): array {
        $w = ['d.id_service=?']; $p = [$service];
        if ($history) $w[] = "d.statut IN ('ACCEPTEE','REFUSEE','TRAITEE')";
        if ($f['statut'] !== '') { $w[] = 'd.statut=?'; $p[] = $f['statut']; }
        if ($f['type'] > 0) { $w[] = 'd.id_type_document=?'; $p[] = $f['type']; }
        if ($f['du'] !== '') { $w[] = 'd.date_depot>=?'; $p[] = $f['du'].' 00:00:00'; }
        if ($f['au'] !== '') { $w[] = 'd.date_depot<?'; $p[] = date('Y-m-d', strtotime($f['au'].' +1 day')).' 00:00:00'; }
        $q = $f['q'];
        if ($q !== '') {
            if (preg_match('/^DEM-(\d{4})-(\d{1,6})$/i', $q, $m)) {
                // Référence : DEM-<année de dépôt>-<id_demande>
                $w[] = '(d.id_demande=? AND d.date_depot>=? AND d.date_depot<?)';
                array_push($p, (int)$m[2], $m[1].'-01-01 00:00:00', ((int)$m[1] + 1).'-01-01 00:00:00');
            } elseif (ctype_digit($q)) {
                // Numéro Apogée (début de numéro accepté) ou identifiant de demande
                $w[] = '(e.numero_apogee LIKE ? OR d.id_demande=?)';
                array_push($p, $q.'%', strlen($q) <= 9 ? (int)$q : 0);
            } else {
                $w[] = '1=0';
            }
        }
        return [' WHERE '.implode(' AND ', $w), $p];
    }

    /** Recherche paginée. $history=true : uniquement les demandes ayant une décision. */
    public function search(int $service, array $f, bool $history, int $page): array {
        [$where, $p] = $this->where($service, $f, $history);
        $total = (int)($this->db->all('SELECT COUNT(*) AS n'.self::FROM.$where, $p)[0]['n'] ?? 0);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $order = $history ? ' ORDER BY x.date_decision DESC, d.id_demande DESC' : ' ORDER BY d.date_depot DESC, d.id_demande DESC';
        $rows = $this->db->all(self::SELECT.self::FROM.$where.$order.' LIMIT '.self::PER_PAGE.' OFFSET '.(($page - 1) * self::PER_PAGE), $p);
        return ['rows'=>$rows,'total'=>$total,'page'=>$page,'pages'=>$pages];
    }

    /** Une demande, uniquement si elle appartient au service indiqué (sinon null). */
    public function find(int $id, int $service): ?array {
        return $this->db->all(self::SELECT.self::FROM.' WHERE d.id_demande=? AND d.id_service=?', [$id, $service])[0] ?? null;
    }

    /**
     * Champs complémentaires de la demande. Sont affichés : les champs obligatoires du type (même vides),
     * et tout champ ayant une valeur enregistrée (y compris les anciens champs « legacy_* » des demandes
     * déposées avant la migration V4). Les champs facultatifs/conditionnels sans valeur sont masqués.
     */
    public function fields(int $idDemande, int $idType): array {
        return $this->db->all("SELECT c.code_champ,c.libelle,c.type_valeur,v.valeur FROM champs_types_documents c LEFT JOIN valeurs_champs_demandes v ON v.id_champ=c.id_champ AND v.id_demande=? WHERE c.id_type_document=? AND ((v.valeur IS NOT NULL AND v.valeur<>'') OR (c.obligatoire=1 AND SUBSTR(c.code_champ,1,7)<>'legacy_')) ORDER BY c.id_champ", [$idDemande, $idType]);
    }
}
