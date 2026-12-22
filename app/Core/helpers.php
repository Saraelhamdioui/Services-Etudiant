<?php
function e(mixed $value):string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function url(string $page='home'):string { return '/?page='.rawurlencode($page); }
function redirect(string $page):never { header('Location: '.url($page),true,303); exit; }
function csrf():string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field():string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function input(string $key):string { return is_string($_POST[$key]??null)?trim($_POST[$key]):''; }
function view(string $template,array $data=[]):void { extract($data,EXTR_SKIP); require __DIR__.'/../Views/layouts/main.php'; }
function demande_reference(int $id,string $dateDepot):string { $year=preg_match('/^(\d{4})-/',$dateDepot,$m)?$m[1]:date('Y'); return sprintf('DEM-%s-%06d',$year,$id); }
function date_fr(string $date,bool $time=true):string { $ts=strtotime($date); return $ts===false?$date:date($time?'d/m/Y H:i':'d/m/Y',$ts); }
function icon(string $name):string {
    $paths=['logout'=>'<path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>','home'=>'<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>','logo'=>'<path d="M2 9 12 4l10 5-10 5-10-5Zm4 3v5c4 3 8 3 12 0v-5M22 9v7"/>','arrow'=>'<path d="M4 12h15m-6-6 6 6-6 6"/>','file'=>'<path d="M6 3h8l4 4v14H6zM14 3v5h5M9 13h6m-6 4h6"/>','shield'=>'<path d="m12 3 8 4v5c0 5-8 9-8 9s-8-4-8-9V7l8-4Zm-4 9 3 3 5-6"/>','grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>','chat'=>'<path d="M4 4h16v12H9l-5 4zM8 8h8m-8 4h5"/>','users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5"/>','lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/>','check'=>'<path d="m5 12 4 4L19 6"/>','mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>','eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>'];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['file']).'</svg>';
}
function filiere_options():array { return ['2AP1','2AP2','GI1','GI2','GI3','BDIA1','BDIA2','BDIA3','GSTR1','GSTR2','GSTR3','GCSE1','GCSE2','GCSE3','GM1','GM2','GM3','SCM1','SCM2','SCM3','GC1','GC2','GC3']; }