<?php
namespace App\Services;

use App\Core\Database;

/** Contenu du relevé de notes et de l'attestation de réussite (notes lues en base). */
final class DocumentsAcademiques
{
    // Seuils de validation : à vérifier avec le règlement de l'école.
    private const SEUIL_PREPA = 10.0;
    private const SEUIL_INGENIEUR = 12.0;

    public function __construct(private Database $db) {}

    public function releve(array $d): array
    {
        $type = $d['champs']['type_releve'] ?? 'COMPLET';
        $annee = $type === 'COMPLET' ? null : $this->annee($d);
        $semestre = in_array($type, ['SEMESTRE', 'MODULE'], true) ? ($d['champs']['semestre'] ?? null) : null;
        $module = $type === 'MODULE' ? ($d['champs']['nom_module'] ?? null) : null;

        $lignes = $this->notes((int)$d['id_etudiant'], $annee, $semestre, $module);
        if (!$lignes) throw new \RuntimeException('Aucune note enregistrée pour cette demande.');

        $parAnnee = [];
        foreach ($lignes as $l) $parAnnee[$l['annee']][$l['semestre']][] = $l;
        $sousTitre = match ($type) { 'ANNEE' => 'annuel', 'SEMESTRE' => 'semestriel', 'MODULE' => 'de module', default => 'complet' };

        $pages = [];
        $n = 0;
        foreach ($parAnnee as $libelle => $semestres) {
            $n++;
            $tous = array_merge(...array_values($semestres));
            $p = [
                ['kind'=>'header'],
                ...$this->titre('RELEVÉ DE NOTES'),
                $this->t('Relevé '.$sousTitre.' · Année universitaire '.$libelle, 195, 645, 10, true),
                $this->t('Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que l’étudiant(e) :', 42, 620, 9),
                $this->t('Nom et prénom : '.$this->maj($d['nom']).' '.$d['prenom'], 42, 600, 10, true),
                $this->t('N° Apogée : '.$d['numero_apogee'], 360, 600),
                $this->t('CIN : '.$d['cin'], 42, 584),
                $this->t('Niveau : '.$this->niveau($tous[0]), 360, 584),
                $this->t('a obtenu les notes suivantes :', 42, 566, 9),
            ];
            $y = 540;
            foreach ($semestres as $sem => $mods) {
                $p[] = $this->t('Semestre '.$mods[0]['semestre_cycle'].' ('.$sem.')', 42, $y + 4, 10, true);
                $y -= 16;
                $this->rangee($p, $y, ['Code', 'Module', 'Note /20', 'Résultat'], true);
                foreach ($mods as $m) {
                    $y -= 15;
                    $note = $m['moyenne'];
                    $this->rangee($p, $y, [
                        $this->code($m),
                        $m['libelle'],
                        $note === null ? '—' : number_format((float)$note, 2, ',', ''),
                        $this->resultat($m),
                    ]);
                }
                $moy = $this->moyenne($mods);
                if ($type !== 'MODULE') {
                    $y -= 15;
                    $p[] = $this->t('Moyenne du semestre : '.($moy === null ? 'non disponible' : number_format($moy, 2, ',', '').' / 20'), 360, $y + 3, 9, true);
                }
                $y -= 24;
            }
            $moy = $this->moyenne($tous);
            if (in_array($type, ['ANNEE', 'COMPLET'], true) && count($semestres) === 2 && $moy !== null) {
                $p[] = $this->t('Moyenne annuelle : '.number_format($moy, 2, ',', '').' / 20      Mention : '.$this->mention($moy), 42, $y, 10, true);
            }
            array_push($p,
                $this->t('Fait à Tétouan, le '.$d['date_delivrance'], 370, 160),
                $this->t('Le Directeur', 410, 140, 11, true),
                ['kind'=>'footer'],
                ['kind'=>'pageNumber', 'text'=>'Page '.$n.' / '.count($parAnnee)]
            );
            $pages[] = $p;
        }
        return $pages;
    }

    public function reussite(array $d): array
    {
        $annee = $this->annee($d);
        $lignes = $this->notes((int)$d['id_etudiant'], $annee);
        $moy = $this->moyenne($lignes);
        if ($moy === null || count(array_unique(array_column($lignes, 'semestre'))) < 2) {
            throw new \RuntimeException('Les notes des deux semestres doivent être complètes.');
        }
        if ($moy < $this->seuil($lignes[0]['programme'])) {
            throw new \RuntimeException('La moyenne annuelle ne permet pas de délivrer une attestation de réussite.');
        }
        return [
            ['kind'=>'header'],
            $this->t('Année universitaire : '.$annee, 390, 705, 9, true),
            ...$this->titre('ATTESTATION DE RÉUSSITE'),
            $this->t('Le Directeur de l’École Nationale des Sciences Appliquées de Tétouan atteste que :', 60, 600, 11),
            $this->t('M./Mme '.$d['prenom'].' '.$this->maj($d['nom']), 90, 560, 14, true),
            $this->t('Carte d’identité nationale : '.$d['cin'], 60, 522, 11),
            $this->t('Numéro Apogée : '.$d['numero_apogee'], 60, 500, 11),
            $this->t('Niveau : '.$this->niveau($lignes[0]), 60, 462, 11, true),
            $this->t('a été déclaré(e) admis(e) au titre de l’année universitaire '.$annee, 60, 428, 11),
            $this->t('avec une moyenne annuelle de '.number_format($moy, 2, ',', '').' / 20, mention : '.$this->mention($moy).'.', 60, 408, 11),
            $this->t('En foi de quoi, la présente attestation lui est délivrée pour servir et valoir ce que de droit.', 60, 355, 10),
            $this->t('Fait à Tétouan, le '.$d['date_delivrance'], 350, 260, 10),
            $this->t('Le Directeur', 395, 220, 11, true),
            $this->t('Signature et cachet', 390, 202, 9),
            ['kind'=>'footer'],
        ];
    }

    private function notes(int $etudiant, ?string $annee, ?string $semestre = null, ?string $module = null): array
    {
        $sql = 'SELECT a.libelle AS annee, s.semestre, s.code_module, m.libelle, m.programme, m.semestre_cycle, r.moyenne, r.decision
            FROM modules_suivis s
            JOIN modules_catalogue m ON m.code_module=s.code_module
            JOIN annees_universitaires a ON a.id_annee=s.id_annee
            JOIN dossiers_academiques d ON d.id_etudiant=s.id_etudiant AND d.id_annee=s.id_annee
            LEFT JOIN resultats_modules r ON r.id_etudiant=s.id_etudiant AND r.id_annee=s.id_annee
                AND r.semestre=s.semestre AND r.code_module=s.code_module
            WHERE s.id_etudiant=?
              AND ((s.semestre=\'S1\' AND d.s1_resultats=1) OR (s.semestre=\'S2\' AND d.s2_resultats=1))';
        $params = [$etudiant];
        foreach (['a.libelle'=>$annee, 's.semestre'=>$semestre, 'm.libelle'=>$module] as $colonne => $valeur) {
            if ($valeur === null || $valeur === '') continue;
            $sql .= " AND $colonne=?";
            $params[] = $valeur;
        }
        return $this->db->all($sql.' ORDER BY a.libelle, s.semestre, s.code_module', $params);
    }

    private function maj(string $v): string { return function_exists('mb_strtoupper') ? mb_strtoupper($v, 'UTF-8') : strtoupper($v); }
    private function annee(array $d): string { return str_replace('/', '-', $d['champs']['annee_universitaire'] ?? '2025-2026'); }
    private function seuil(string $programme): float { return $programme === '2AP' ? self::SEUIL_PREPA : self::SEUIL_INGENIEUR; }

    private function moyenne(array $lignes): ?float
    {
        if (!$lignes) return null;
        foreach ($lignes as $l) if ($l['moyenne'] === null) return null;
        return round(array_sum(array_map('floatval', array_column($lignes, 'moyenne'))) / count($lignes), 2);
    }

    private function resultat(array $m): string
    {
        if ($m['decision'] === 'ABSENT') return 'Absent';
        if ($m['moyenne'] === null) return 'En attente';
        return (float)$m['moyenne'] >= $this->seuil($m['programme']) ? 'Validé' : 'Non validé';
    }

    private function mention(float $m): string
    {
        return $m >= 16 ? 'Très bien' : ($m >= 14 ? 'Bien' : ($m >= 12 ? 'Assez bien' : 'Passable'));
    }

    private function niveau(array $l): string
    {
        $an = (int)ceil((int)$l['semestre_cycle'] / 2);
        $rang = $an === 1 ? '1ère année' : $an.'ème année';
        return $l['programme'] === '2AP' ? $rang.' préparatoire (2AP)' : $rang.' du cycle ingénieur '.$l['programme'];
    }

    /** Code officiel : GI-S3-03 devient M233. */
    private function code(array $m): string
    {
        $s = (int)$m['semestre_cycle'];
        return 'M'.(int)ceil($s / 2).$s.(int)substr($m['code_module'], -2);
    }

    private function t(string $texte, int $x, int $y, int $taille = 10, bool $gras = false): array
    {
        return ['kind'=>'text', 'text'=>$texte, 'x'=>$x, 'y'=>$y, 'size'=>$taille, 'bold'=>$gras];
    }

    private function titre(string $texte): array
    {
        return [
            ['kind'=>'rect', 'x'=>130, 'y'=>663, 'w'=>335, 'h'=>30],
            $this->t($texte, $texte === 'RELEVÉ DE NOTES' ? 217 : 164, 672, 17, true),
        ];
    }

    private function rangee(array &$p, int $y, array $cellules, bool $entete = false): void
    {
        foreach ([[42, 50], [92, 335], [427, 55], [482, 71]] as $i => [$x, $w]) {
            $p[] = ['kind'=>'rect', 'x'=>$x, 'y'=>$y, 'w'=>$w, 'h'=>15];
            $p[] = $this->t($cellules[$i], $x + 4, $y + 4, 8, $entete);
        }
    }
}