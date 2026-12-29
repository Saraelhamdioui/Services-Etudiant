<?php
$prefix=$admin?'admin':'agent';
$menus=['dashboard'=>['grid','Tableau de bord'],'demandes'=>['file','Demandes'],'historique'=>['clock','Historique'],'reclamations'=>['chat','Réclamations']];
if($admin){$menus['comptes']=['users','Comptes agents'];$menus['activites']=['shield','Activités'];}
$statusLabels=['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée','EN_COURS'=>'En cours'];
$chartStatusLabels=['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée'];
$chartStatusColors=['EN_ATTENTE'=>'#2f7e9b','ACCEPTEE'=>'#e89b67','REFUSEE'=>'#171a2b','TRAITEE'=>'#65aeb4'];
$chartStatusCounts=[];
foreach($chartStatusLabels as $key=>$label) $chartStatusCounts[$key]=0;
foreach(($chartStatus ?? []) as $row) {
    $key=(string)$row['statut'];
    if(array_key_exists($key,$chartStatusCounts)) $chartStatusCounts[$key]=(int)$row['total'];
}
$chartStatusTotal=array_sum($chartStatusCounts);
$chartTypesData=[];
foreach(($chartTypes ?? []) as $row) $chartTypesData[]=['type'=>(string)$row['type'],'total'=>(int)$row['total']];
$chartTypesMax=max([1,...array_column($chartTypesData,'total')]);
$wrapChartLabel=function(string $text,int $max=19):array {
    $words=preg_split('/\s+/u',trim($text)) ?: [];
    $lines=[];$line='';
    foreach($words as $word){
        preg_match_all('/./su',($line=== ''?$word:$line.' '.$word),$candidateChars);
        if($line!== '' && count($candidateChars[0])>$max){$lines[]=$line;$line=$word;}
        else {$line=$line=== ''?$word:$line.' '.$word;}
    }
    if($line!== '') $lines[]=$line;
    $out=[];
    foreach($lines as $line){
        preg_match_all('/./su',$line,$chars);
        if(count($chars[0])>$max){$out[]=implode('',array_slice($chars[0],0,$max));$remaining=implode('',array_slice($chars[0],$max));if($remaining!== '')$out[]=$remaining;}
        else {$out[]=$line;}
    }
    return array_slice($out,0,3);
};
?>
<div class="workspace"><aside class="sidebar"><div class="sidebar-label">ESPACE <?= $admin?'ADMINISTRATION':'AGENT'?></div><div class="service-label"><span class="icon-box"><?=icon($admin?'shield':'grid')?></span><span><b><?=e($admin?'SuperAdmin':$user['service'])?></b><small><?=e($admin?'Supervision globale':'Service administratif')?></small></span></div><nav aria-label="Menu de l’espace"><a class="side-link" href="<?=url()?>"><?=icon('home')?> Accueil</a><?php foreach($menus as $key=>$item):?><a class="side-link <?=$section===$key?'active':''?>" href="<?=url($prefix.($key==='dashboard'?'':'-'.$key))?>" <?=$section===$key?'aria-current="page"':''?>><?=icon($item[0])?> <?=e($item[1])?></a><?php endforeach;?></nav><div class="sidebar-end"><div class="profile"><span class="avatar"><?=e(strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1)))?></span><span><b><?=e($user['login']==='admin'?'Administration':$user['prenom'].' '.$user['nom'])?></b><small><?=e($user['login'])?></small></span></div><form method="post" action="<?=url('logout')?>"><?=csrf_field()?><button class="btn secondary full" type="submit">Se déconnecter</button></form></div></aside>
<section class="workspace-main"><div class="workspace-heading">
    <div>
        <?php
        $headingTitle = match($title) {
            'Supervision des demandes' => 'Demandes',
            'Supervision des réclamations' => 'Réclamations',
            'Historique des décisions' => 'Historique',
            default => $title
        };
        ?>
        <p class="agent-breadcrumb">
            <span>Personnel administratif</span>
            <span aria-hidden="true">/</span>
            <span><?=e($headingTitle)?></span>
        </p>
        <h1><?=e($headingTitle)?></h1>
        <p class="agent-service-caption"><?=e($admin?'Administration':'Service '.$user['service'])?></p>
    </div>
</div>
<?php if(!empty($adminView)):?><?php require __DIR__.'/../admin/'.$adminView.'.php';?>
<?php elseif($section==='dashboard'):?>
<div class="dashboard-banner"><div><span class="eyebrow light">VOTRE ESPACE DE TRAVAIL</span><h2><?=e($admin?'Bienvenue dans votre espace d’administration.':'Bienvenue dans votre espace '.$user['service'].'.')?></h2><p>Retrouvez les indicateurs de <?=e($admin?'l’ensemble des services':'votre service')?>.</p></div><span class="banner-symbol"><?=icon('grid')?></span></div>
<div class="stats-grid"><?php foreach([['total','Total demandes','file',''],['en_attente','En attente','clock','EN_ATTENTE'],['acceptees','Acceptées','check','ACCEPTEE'],['refusees','Refusées','shield','REFUSEE'],['traitees','Traitées','file','TRAITEE']] as $s):?><a class="stat stat-link" href="<?=url($prefix.'-demandes')?><?=$s[3]?'&amp;statut='.e($s[3]):''?>"><span><?=icon($s[2])?> <?=e($s[1])?></span><strong><?=e($totals[$s[0]])?></strong><small>Consulter <?=icon('arrow')?></small></a><?php endforeach;?></div>
<?php if($section==='dashboard'):?>
<div class="dashboard-charts">
  <section class="chart-card">
    <h2>Demandes par statut</h2>
    <div class="status-chart">
      <svg class="donut-chart" viewBox="0 0 220 220" role="img" aria-label="Répartition des demandes par statut">
        <circle cx="110" cy="110" r="70" fill="none" stroke="#edf1f2" stroke-width="34"/>
        <?php $offset=0; foreach($chartStatusLabels as $key=>$label):
          $value=$chartStatusCounts[$key];
          $percent=$chartStatusTotal>0?$value/$chartStatusTotal*100:0;
          $dash=sprintf('%.4F',max(0,$percent));
        ?>
          <?php if($value>0):?><circle cx="110" cy="110" r="70" fill="none" stroke="<?=e($chartStatusColors[$key])?>" stroke-width="34" pathLength="100" stroke-dasharray="<?=e($dash.' '.(100-$percent))?>" stroke-dashoffset="<?=e((string)(-$offset))?>" transform="rotate(-90 110 110)"/><?php endif;?>
        <?php $offset+=$percent; endforeach;?>
        <text x="110" y="104" text-anchor="middle" class="donut-total"><?=e($chartStatusTotal)?></text>
        <text x="110" y="127" text-anchor="middle" class="donut-caption">Demandes</text>
      </svg>
      <div class="chart-legend">
        <?php foreach($chartStatusLabels as $key=>$label):?><div><span class="legend-dot dot-<?=e(strtolower($key))?>"></span><span><?=e($label)?></span><strong><?=e($chartStatusCounts[$key])?></strong></div><?php endforeach;?>
      </div>
    </div>
  </section>
  <section class="chart-card">
    <h2>Demandes par type</h2>
    <?php if(!$chartTypesData):?>
      <div class="chart-empty">Aucune demande à afficher.</div>
    <?php else:
      $count=count($chartTypesData);
      $width=max(720,$count*145);
      $slot=$width/$count;
    ?>
    <div class="bar-chart-scroll">
      <svg class="bar-chart" viewBox="0 0 <?=e($width)?> 280" width="<?=e($width)?>" height="280" role="img" aria-label="Nombre de demandes par type">
        <line x1="48" y1="230" x2="<?=e($width-20)?>" y2="230" stroke="#d9e1e3"/>
        <?php for($i=0;$i<5;$i++): $y=230-$i*50; if($i>0):?><line x1="48" y1="<?=e($y)?>" x2="<?=e($width-20)?>" y2="<?=e($y)?>" stroke="#edf1f2"/><?php endif; endfor;?>
        <?php foreach($chartTypesData as $i=>$item):
          $height=(int)round($item['total']/$chartTypesMax*200);
          $barWidth=54;
          $x=48+$i*$slot+($slot-$barWidth)/2;
          $y=230-$height;
          $labelLines=$wrapChartLabel($item['type']);
        ?>
          <rect x="<?=e($x)?>" y="<?=e($y)?>" width="<?=e($barWidth)?>" height="<?=e($height)?>" rx="5" fill="#4c91a9"/>
          <text x="<?=e($x+$barWidth/2)?>" y="<?=e($y-8)?>" text-anchor="middle" class="bar-value"><?=e($item['total'])?></text>
          <text x="<?=e($x+$barWidth/2)?>" y="246" text-anchor="middle" class="bar-label">
            <?php foreach($labelLines as $lineIndex=>$line):?><tspan x="<?=e($x+$barWidth/2)?>" dy="<?=e($lineIndex===0?'0':'13')?>"><?=e($line)?></tspan><?php endforeach;?>
          </text>
        <?php endforeach;?>
      </svg>
    </div>
    <?php endif;?>
  </section>
</div>
<?php endif;?>
<div class="table-card"><div class="table-heading"><h2>Activité par service</h2></div><div class="table-scroll"><table><thead><tr><th>Service</th><th>Total</th><th>En attente</th><th>Acceptées</th><th>Refusées</th><th>Traitées</th></tr></thead><tbody><?php foreach($stats as $r):?><tr><td><b><?=e($r['nom'])?></b></td><?php foreach(['total','en_attente','acceptees','refusees','traitees'] as $k):?><td><?=e($r[$k])?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div></div>
<div class="section-heading quick-heading"><h2>Accès rapides</h2></div><div class="quick-grid"><?php foreach($menus as $key=>$item): if($key==='dashboard')continue;?><a class="feature feature-link" href="<?=url($prefix.'-'.$key)?>"><span class="icon-box"><?=icon($item[0])?></span><h3><?=e($item[1])?></h3><span class="link-arrow"><?=icon('arrow')?></span></a><?php endforeach;?></div>
<?php elseif($section==='comptes'): require __DIR__.'/../admin/accounts.php';?>
<?php else: ?>
<?php if($section==='demandes'):?><div class="filter-list"><?php foreach(['all'=>'Toutes']+array_intersect_key($statusLabels,array_flip(['EN_ATTENTE','ACCEPTEE','REFUSEE','TRAITEE'])) as $key=>$label):?><a class="filter-chip <?=($filter??'all')===$key?'selected':''?>" href="<?=url($prefix.'-demandes')?><?=$key==='all'?'':'&amp;statut='.e($key)?>"><?=e($label)?></a><?php endforeach;?></div><?php endif;?>
<div class="table-card"><div class="table-heading"><h2><?=e($title)?></h2><span class="pill neutral"><?=count($rows)?> résultat(s)</span></div><?php if(!$rows):?><div class="empty"><?=icon('file')?><h3>Aucun résultat</h3><p>Aucun élément ne correspond à cette consultation.</p></div><?php else:?><div class="table-scroll"><table><?php $columns=match($section){'activites'=>['action_code'=>'Action','login'=>'Compte','date_action'=>'Date'],'reclamations'=>['id_reclamation'=>'Réf.','id_demande'=>'Demande','objet'=>'Objet','statut'=>'Statut','date_depot'=>'Date'],default=>['id_demande'=>'Réf.','document'=>'Document','numero_apogee'=>'Apogée','service'=>'Service','statut'=>'Statut','date_depot'=>'Date']};?><thead><tr><?php foreach($columns as $label):?><th><?=e($label)?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($columns as $key=>$label):?><td><?php if($key==='statut'):?><span class="pill status-<?=e(strtolower($r[$key]))?>"><?=e($statusLabels[$r[$key]]??$r[$key])?></span><?php else:?><?=e($r[$key]??'')?><?php endif;?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div><?php endif;?></div><?php endif;?></section></div>
