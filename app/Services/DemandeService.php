<?php
namespace App\Services;
use App\Models\Demande;
final class DemandeService {
    public function __construct(private Demande $demandes) {}
    public function types():array { return $this->demandes->types(); }
    public function champs():array { return $this->demandes->champsParType(); }
    public function annees():array { return $this->demandes->anneesUniversitaires(); }
    public function anneeCourante():?array { return $this->demandes->anneeCourante(); }
    public function modules(int $idEtudiant):array { return $this->demandes->modulesDisponibles($idEtudiant); }
    public function encadrants():array { return $this->demandes->encadrantsEnsa(); }
    public function findType(int $id):?array { foreach($this->demandes->types() as $t) if((int)$t['id_type_document']===$id) return $t; return null; }
    /**
     * Valide les champs complémentaires du type choisi. Les champs non prévus pour ce type sont ignorés.
     * Retourne [erreurs par code_champ, valeurs à enregistrer par id_champ, valeurs saisies par code_champ].
     */
    public function validateFields(array $champs,array $posted,array $options=[],string $typeCode=''):array {
        $errors=[];$values=[];$old=[];$byCode=[];
        $releveType=is_string($posted['type_releve']??null)?$posted['type_releve']:'';
        foreach($champs as $c) {
            $code=$c['code_champ']; $raw=is_string($posted[$code]??null)?trim($posted[$code]):''; $old[$code]=$raw; $label=$c['libelle'];
            $required=(int)$c['obligatoire']===1;
            if($typeCode==='NOTES') {
                $needed=match($code) {'type_releve'=>true,'annee_universitaire'=>in_array($releveType,['ANNEE','SEMESTRE','MODULE'],true),'semestre'=>in_array($releveType,['SEMESTRE','MODULE'],true),'nom_module'=>$releveType==='MODULE',default=>$required};
                if(!$needed) { $old[$code]=''; continue; }
                $required=$needed;
            }
            if(in_array($typeCode,['CONVENTION','SCOLARITE','REUSSITE'],true) && $code==='annee_universitaire') $required=true;
            if($raw==='') { if($required) $errors[$code]='Le champ « '.$label.' » est obligatoire.'; continue; }
            if($c['type_valeur']==='DATE') {
                $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
                if(!$d || $d->format('Y-m-d')!==$raw || (int)$d->format('Y')<2000 || (int)$d->format('Y')>2100) { $errors[$code]='Le champ « '.$label.' » doit être une date valide.'; continue; }
                $byCode[$code]=$d;
            } elseif($c['type_valeur']==='SELECT' || ($typeCode==='NOTES' && $code==='nom_module')) {
                if(!in_array($raw,$options[$code]??[],true)) { $errors[$code]=$code==='nom_module'?'Choisissez un module suivi dont les résultats sont disponibles.':'Veuillez choisir une valeur valide pour « '.$label.' ».'; continue; }
            } else {
                $len=preg_match_all('/./su',$raw);
                $max=$code==='sujet_stage'?2000:150;
                if($len===false || $len<2 || $len>$max) { $errors[$code]='Le champ « '.$label.' » doit contenir entre 2 et '.$max.' caractères.'; continue; }
                if(in_array($code,['telephone_encadrant','telephone_entreprise'],true)) { if(!preg_match('/^[0-9+() .\-]{8,25}$/',$raw)) { $errors[$code]='Veuillez saisir un numéro de téléphone valide.'; continue; } }
                elseif(!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .,\'’&()\/\-@+:]*$/u',$raw)) { $errors[$code]='Le champ « '.$label.' » contient des caractères non autorisés.'; continue; }
                if(in_array($code,['email_encadrant','email_entreprise'],true) && !filter_var($raw,FILTER_VALIDATE_EMAIL)) { $errors[$code]='Veuillez saisir une adresse email valide.'; continue; }
            }
            $values[(int)$c['id_champ']]=$raw;
        }
        if(isset($byCode['date_debut'],$byCode['date_fin']) && !isset($errors['date_fin']) && $byCode['date_fin']<=$byCode['date_debut']) $errors['date_fin']='La date de fin doit être postérieure à la date de début.';
        if($typeCode==='NOTES' && !in_array($releveType,['COMPLET','ANNEE','SEMESTRE','MODULE'],true)) $errors['type_releve']='Veuillez choisir un type de relevé valide.';
        return [$errors,$values,$old];
    }
    public function create(int $idEtudiant,array $type,array $values):int { return $this->demandes->create($idEtudiant,$type,$values); }
    public function findForStudent(int $id,int $idEtudiant):?array { return $this->demandes->findForStudent($id,$idEtudiant); }
}
