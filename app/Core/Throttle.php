<?php
namespace App\Core;
final class Throttle {
    // Protection locale par IP, partagée entre sessions. Stockage hors webroot.
    public static function allow(string $scope,int $limit=10,int $seconds=300):bool {
        $dir=dirname(__DIR__,2).'/storage/limits';
        if(!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) return false;
        $file=$dir.'/'.hash('sha256',session_name().'|'.$scope.'|'.($_SERVER['REMOTE_ADDR']??'local')).'.json';
        $handle=fopen($file,'c+'); if(!$handle) return false;
        try { if(!flock($handle,LOCK_EX)) return false; $now=time(); $old=json_decode(stream_get_contents($handle),true); $hits=array_values(array_filter(is_array($old)?$old:[],fn($x)=>is_int($x)&&$x>$now-$seconds)); $allowed=count($hits)<$limit; if($allowed)$hits[]=$now; rewind($handle); ftruncate($handle,0); fwrite($handle,json_encode($hits)); fflush($handle); return $allowed; } finally { fclose($handle); }
    }
}
