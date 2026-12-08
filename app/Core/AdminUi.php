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
    ];
    public const OBJETS=['COMPTE'=>'Compte','DEMANDE'=>'Demande','RECLAMATION'=>'Réclamation','DOCUMENT'=>'Document'];
    public const CATEGORIES=['ACCEPTATION'=>'Acceptation de demande','REFUS'=>'Refus de demande','REPONSE_RECLAMATION'=>'Réponse à une réclamation'];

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
    public static function objet(?string $type,mixed $id):string {
        if($type===null||$type==='')return '—';
        return (self::OBJETS[$type]??ucfirst(strtolower($type))).($id!==null&&$id!==''?' #'.$id:'');
    }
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
