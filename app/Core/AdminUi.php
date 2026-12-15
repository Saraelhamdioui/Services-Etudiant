<?php
namespace App\Core;
/** Petites fonctions d'affichage partagées par les écrans SuperAdmin. */
final class AdminUi {
    public const STATUS=['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée','EN_COURS'=>'En cours','ENVOYEE'=>'Envoyée','ECHEC'=>'Échec'];
    public const ACTIONS=[
        'CONNEXION'=>'Connexion','DECONNEXION'=>'Déconnexion',
        'CREATION_AGENT'=>'Création d’un compte agent','MODIFICATION_AGENT'=>'Modification d’un compte agent',
        'ACTIVATION_AGENT'=>'Activation d’un compte agent','DESACTIVATION_AGENT'=>'Désactivation d’un compte agent',
        'SUPPRESSION_AGENT'=>'Suppression d’un compte agent',
        'DEPOT_DEMANDE'=>'Dépôt d’une demande','ACCEPTATION_DEMANDE'=>'Acceptation d’une demande','REFUS_DEMANDE'=>'Refus d’une demande',
        'DEPOT_RECLAMATION'=>'Dépôt d’une réclamation','REPONSE_RECLAMATION'=>'Réponse à une réclamation',
    ];
    public const OBJETS=['COMPTE'=>'Compte','DEMANDE'=>'Demande','RECLAMATION'=>'Réclamation','DOCUMENT'=>'Document'];
    public const CATEGORIES=[
        'DEMANDE_ACCEPTEE'=>'Demande acceptée','DEMANDE_REFUSEE'=>'Demande refusée','DEPOT_RECLAMATION'=>'Réclamation enregistrée',
        'REPONSE_RECLAMATION'=>'Réponse à une réclamation','INFORMATION'=>'Information',
        'ACCEPTATION'=>'Demande acceptée','REFUS'=>'Demande refusée',
    ];
    public const MOTIFS=['RETARD'=>'Retard','DOCUMENT'=>'Document','ERREUR'=>'Erreur','AUTRE'=>'Autre'];
    public const PREFIXES=['DEMANDE'=>'DEM','RECLAMATION'=>'REC'];

    /** Lien interne déjà échappé pour un attribut href. Les valeurs vides sont omises. */
    public static function link(string $page,array $query=[]):string {
        $query=array_filter($query,static fn($v)=>$v!==''&&$v!==null);
        return e(url($page).($query?'&'.http_build_query($query):''));
    }
    public static function pill(?string $status):string {
        $status=(string)$status;
        return '<span class="pill status-'.e(strtolower($status)).'">'.e(self::STATUS[$status]??$status).'</span>';
    }
    public static function date(?string $value):string {
        if($value===null||$value==='')return '—';
        $time=strtotime($value);
        return $time===false?$value:date(str_contains($value,':')?'d/m/Y H:i':'d/m/Y',$time);
    }
    /** Masque la partie locale d'une adresse (supervision : pas besoin de l'adresse complète). */
    public static function mask(string $email):string {
        $at=strpos($email,'@');
        return $at===false||$at===0?'***':substr($email,0,1).'***'.substr($email,$at);
    }
    public static function action(string $code):string {
        return self::ACTIONS[$code]??ucfirst(strtolower(str_replace('_',' ',$code)));
    }
    /** Référence lisible, la même que dans les e-mails et l'espace étudiant : DEM-12, REC-3. */
    public static function ref(string $prefix,mixed $id):string { return $prefix.'-'.$id; }
    public static function objet(?string $type,mixed $id):string {
        if($type===null||$type==='')return '—';
        $hasId=$id!==null&&$id!=='';
        if(isset(self::PREFIXES[$type])&&$hasId)return self::ref(self::PREFIXES[$type],$id);
        return (self::OBJETS[$type]??ucfirst(strtolower($type))).($hasId?' #'.$id:'');
    }
    /** Les actions de l'étudiant (dépôts) n'ont pas de compte interne : id_compte est NULL. */
    public static function compte(?string $login):string { return $login!==null&&$login!==''?$login:'Étudiant (sans compte)'; }
    public static function motif(?string $code):string { return self::MOTIFS[(string)$code]??(string)$code; }
    public static function categorie(string $code):string {
        return self::CATEGORIES[$code]??ucfirst(strtolower(str_replace('_',' ',$code)));
    }
    /** Pagination : <nav> avec pages voisines. Renvoie '' s'il n'y a qu'une page. */
    public static function pager(string $page,array $query,int $current,int $pages,int $total,int $perPage):string {
        $info='<span>'.e($total).' résultat(s) · page '.e($current).' sur '.e(max($pages,1)).'</span>';
        if($pages<=1)return '<div class="pager">'.$info.'</div>';
        $href=static fn(int $n)=>self::link($page,$query+['p'=>$n>1?$n:'']);
        $out='<div class="pager">'.$info.'<nav aria-label="Pagination">';
        if($current>1)$out.='<a href="'.$href($current-1).'" rel="prev">Précédent</a>';
        $shown=[];
        foreach(array_unique(array_filter([1,$current-1,$current,$current+1,$pages],static fn($n)=>$n>=1&&$n<=$pages)) as $n)$shown[]=$n;
        sort($shown);$last=0;
        foreach($shown as $n){
            if($last&&$n-$last>1)$out.='<span class="gap">…</span>';
            $out.=$n===$current?'<span class="current" aria-current="page">'.e($n).'</span>':'<a href="'.$href($n).'">'.e($n).'</a>';
            $last=$n;
        }
        if($current<$pages)$out.='<a href="'.$href($current+1).'" rel="next">Suivant</a>';
        return $out.'</nav></div>';
    }
}
