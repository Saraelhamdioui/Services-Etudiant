<?php
namespace App\Services;

final class ReglesDemande {
    public static function validate(string $type,array $fields,array $records):void {
        $year=$fields['annee_universitaire']??'';
        $byYear=array_column($records,null,'libelle');
        $record=$byYear[$year]??null;
        if($type==='SCOLARITE') {
            if(!$record || !(int)$record['inscrit'])
                throw new \DomainException('Aucune inscription confirmée pour cette année universitaire. Veuillez choisir une année où vous étiez inscrit(e).');
        } elseif($type==='REUSSITE') {
            if(!$record || !(int)$record['jury_valide'])
                throw new \DomainException('L’attestation de réussite est disponible après validation des résultats par le jury pour cette année universitaire.');
        } elseif($type==='NOTES') {
            $scope=$fields['type_releve']??'';
            if($scope==='COMPLET') {
                $followed=0;
                foreach($records as $r) foreach(['s1','s2'] as $s) {
                    if(!(int)$r[$s.'_suivi']) continue;
                    $followed++;
                    if(!(int)$r[$s.'_resultats']) throw new \DomainException('Le relevé complet n’est pas encore disponible : des résultats de semestres suivis ne sont pas publiés.');
                }
                if(!$followed) throw new \DomainException('Aucun résultat de semestre suivi n’est disponible.');
            } elseif(in_array($scope,['ANNEE','SEMESTRE','MODULE'],true)) {
                $semesters=$scope==='ANNEE'?['S1','S2']:[$fields['semestre']??''];
                foreach($semesters as $sem) {
                    if(!in_array($sem,['S1','S2'],true)) throw new \DomainException('Veuillez sélectionner un semestre valide.');
                    $s=strtolower($sem);
                    if(!$record || !(int)$record[$s.'_suivi']) throw new \DomainException('Le semestre '.$sem.' n’a pas été suivi pour cette année universitaire.');
                    if(!(int)$record[$s.'_resultats']) throw new \DomainException('Les résultats du semestre '.$sem.' ne sont pas encore officiellement disponibles.');
                }
            } else throw new \DomainException('Veuillez choisir un type de relevé valide.');
        } elseif($type==='CONVENTION') {
            foreach(['encadrant_entreprise','fonction_encadrant','telephone_encadrant','email_encadrant','encadrant_ensa','annee_universitaire','date_debut','date_fin','sujet_stage','entreprise','adresse_entreprise'] as $field) {
                if(trim((string)($fields[$field]??''))==='') throw new \DomainException('Veuillez compléter toutes les informations obligatoires de la convention de stage.');
            }
            $start=\DateTimeImmutable::createFromFormat('!Y-m-d',$fields['date_debut']);
            $end=\DateTimeImmutable::createFromFormat('!Y-m-d',$fields['date_fin']);
            if(!$start || !$end || $start->format('Y-m-d')!==$fields['date_debut'] || $end->format('Y-m-d')!==$fields['date_fin'] || $end<=$start)
                throw new \DomainException('La date de fin du stage doit être postérieure à une date de début valide.');
        }
    }

    public static function signature(string $type,array $fields,?string $dateDepot=null):array {
        if($type==='SCOLARITE') {
            $year=$fields['annee_universitaire']??'';
            if($year==='' && $dateDepot && preg_match('/^(\d{4})-(\d{2})-/',$dateDepot,$m)) {
                $start=(int)$m[1]-((int)$m[2]<9?1:0);
                $year=$start.'-'.($start+1);
            }
            $fields=['annee_universitaire'=>str_replace('/','-',$year)];
        }
        if($type==='REUSSITE') $fields=['annee_universitaire'=>str_replace('/','-',$fields['annee_universitaire']??'')];
        if($type==='NOTES') {
            $scope=$fields['type_releve']??'';
            $keys=match($scope) {'COMPLET'=>['type_releve'],'ANNEE'=>['type_releve','annee_universitaire'],'SEMESTRE'=>['type_releve','annee_universitaire','semestre'],'MODULE'=>['type_releve','annee_universitaire','semestre','nom_module'],default=>array_keys($fields)};
            $fields=array_intersect_key($fields,array_fill_keys($keys,true));
        }
        if(isset($fields['annee_universitaire'])) $fields['annee_universitaire']=str_replace('/','-',$fields['annee_universitaire']);
        $normalized=[];
        foreach($fields as $key=>$value) {
            if(str_starts_with($key,'legacy_')) continue;
            $v=trim(preg_replace('/\s+/u',' ',(string)$value)??(string)$value);
            if($v!=='') $normalized[$key]=function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);
        }
        ksort($normalized);
        return $normalized;
    }
}
