<?php require __DIR__.'/_sidebar.php'; ?>
<div class="dashboard-banner agent-welcome">
    <div class="agent-welcome-copy">
        <h2>Bienvenue dans votre<br><em>espace <?=e($user['service'])?>.</em></h2>
        <?php if((int)$totals['en_attente']>0):?>
            <a class="agent-banner-link" href="<?=url('agent-demandes')?>&amp;statut=EN_ATTENTE">Consulter les demandes en attente <?=icon('arrow')?></a>
        <?php else:?>
            <p>Aucune demande en attente de décision.</p>
        <?php endif;?>
    </div>
</div>
<div class="stats-grid agent-stats" aria-label="Indicateurs du service">
<?php foreach([['total','Total demandes','file','','all'],['en_attente','En attente','clock','EN_ATTENTE','pending'],['acceptees','Acceptées','check','ACCEPTEE','accepted'],['refusees','Refusées','shield','REFUSEE','refused'],['traitees','Traitées','file','TRAITEE','treated']] as $s):?>
    <a class="stat stat-link agent-stat-<?=e($s[4])?>" href="<?=url('agent-demandes')?><?=$s[3]?'&amp;statut='.e($s[3]):''?>">
        <span class="stat-label"><span class="stat-icon"><?=icon($s[2])?></span><span><?=e($s[1])?></span></span>
        <strong><?=e($totals[$s[0]])?></strong>
        <small>Consulter <?=icon('arrow')?></small>
    </a>
<?php endforeach;?>
</div>
<?php
$statusChart=[
    'EN_ATTENTE'=>['label'=>'En attente','value'=>(int)$totals['en_attente'],'color'=>'#2f7e9b'],
    'ACCEPTEE'=>['label'=>'Acceptée','value'=>(int)$totals['acceptees'],'color'=>'#e89b67'],
    'REFUSEE'=>['label'=>'Refusée','value'=>(int)$totals['refusees'],'color'=>'#171a2b'],
    'TRAITEE'=>['label'=>'Traitée','value'=>(int)$totals['traitees'],'color'=>'#65aeb4'],
];
$statusTotal=array_sum(array_column($statusChart,'value'));
$typesMax=max(1,...array_map(fn($r)=>(int)$r['total'],$byType));
$wrapChartLabel=function(string $text,int $max=19):array {
    $words=preg_split('/\s+/u',trim($text)) ?: [];
    $lines=[];$line='';
    foreach($words as $word){
        preg_match_all('/./su',$word,$wordChars);
        preg_match_all('/./su',($line=== ''?$word:$line.' '.$word),$candidateChars);
        if($line!=='' && count($candidateChars[0])>$max){
            $lines[]=$line;$line=$word;
        } else {
            $line=$line=== ''?$word:$line.' '.$word;
        }
    }
    if($line!== '') $lines[]=$line;
    $out=[];
    foreach($lines as $line){
        preg_match_all('/./su',$line,$chars);
        if(count($chars[0])>$max){
            $out[]=implode('',array_slice($chars[0],0,$max));
            $remaining=implode('',array_slice($chars[0],$max));
            if($remaining!== '') $out[]=$remaining;
        } else {$out[]=$line;}
    }
    return array_slice($out,0,3);
};
?>
<div class="agent-dashboard-charts">
    <section class="agent-chart-card">
        <h2>Demandes par statut</h2>
        <div class="agent-status-chart">
            <svg class="agent-donut" viewBox="0 0 220 220" role="img" aria-label="Répartition des demandes par statut">
                <circle cx="110" cy="110" r="70" fill="none" stroke="#edf1f2" stroke-width="34"/>
                <?php $offset=0; foreach($statusChart as $key=>$item):
                    $percent=$statusTotal>0?$item['value']/$statusTotal*100:0;
                    $gap=max(0,100-$percent);
                ?>
                    <?php if($item['value']>0):?><circle cx="110" cy="110" r="70" fill="none" stroke="<?=e($item['color'])?>" stroke-width="34" pathLength="100" stroke-dasharray="<?=e(number_format($percent,4,'.','').' '.$gap)?>" stroke-dashoffset="<?=e((string)(-$offset))?>" transform="rotate(-90 110 110)"/><?php endif;?>
                <?php $offset+=$percent; endforeach;?>
                <text x="110" y="104" text-anchor="middle" class="agent-donut-total"><?=e($statusTotal)?></text>
                <text x="110" y="127" text-anchor="middle" class="agent-donut-caption">Demandes</text>
            </svg>
            <div class="agent-chart-legend">
                <?php foreach($statusChart as $key=>$item):?><div><span class="agent-dot agent-dot-<?=e(strtolower($key))?>"></span><small><?=e($item['label'])?></small><strong><?=e($item['value'])?></strong></div><?php endforeach;?>
            </div>
        </div>
    </section>
    <section class="agent-chart-card">
        <h2>Demandes par type</h2>
        <?php if(!$byType):?>
            <div class="agent-chart-empty">Aucune demande à afficher.</div>
        <?php else:
            $count=count($byType);
            $chartWidth=max(720,$count*145);
            $slot=$chartWidth/$count;
        ?>
        <div class="agent-bar-scroll">
            <svg class="agent-bar-chart" viewBox="0 0 <?=e($chartWidth)?> 280" width="<?=e($chartWidth)?>" height="280" role="img" aria-label="Nombre de demandes par type">
                <line x1="48" y1="230" x2="<?=e($chartWidth-20)?>" y2="230" stroke="#d9e1e3"/>
                <?php for($i=0;$i<5;$i++): $y=230-$i*50; if($i>0):?><line x1="48" y1="<?=e($y)?>" x2="<?=e($chartWidth-20)?>" y2="<?=e($y)?>" stroke="#edf1f2"/><?php endif; endfor;?>
                <?php foreach($byType as $i=>$r):
                    $height=(int)round((int)$r['total']/$typesMax*200);
                    $barWidth=54;
                    $x=48+$i*$slot+($slot-$barWidth)/2;
                    $y=230-$height;
                    $labelLines=$wrapChartLabel((string)$r['libelle']);
                ?>
                    <rect x="<?=e($x)?>" y="<?=e($y)?>" width="<?=e($barWidth)?>" height="<?=e($height)?>" rx="5" fill="#4c91a9"/>
                    <text x="<?=e($x+$barWidth/2)?>" y="<?=e($y-8)?>" text-anchor="middle" class="agent-bar-value"><?=e($r['total'])?></text>
                    <text x="<?=e($x+$barWidth/2)?>" y="246" text-anchor="middle" class="agent-bar-label">
                        <?php foreach($labelLines as $lineIndex=>$line):?><tspan x="<?=e($x+$barWidth/2)?>" dy="<?=e($lineIndex===0?'0':'13')?>"><?=e($line)?></tspan><?php endforeach;?>
                    </text>
                <?php endforeach;?>
            </svg>
        </div>
        <?php endif;?>
    </section>
</div>
<div class="table-card">
    <div class="table-heading"><h2>Répartition par type de document</h2><span class="pill neutral"><?=count($byType)?> type(s)</span></div>
    <?php if(!$byType):?>
        <div class="empty"><?=icon('file')?><h3>Aucun type de document</h3><p>Aucun type n’est rattaché à votre service.</p></div>
    <?php else:?>
        <div class="table-scroll"><table>
            <thead><tr><th>Type de document</th><th>Part du service</th><th>Total</th><th>En attente</th><th>Acceptées</th><th>Refusées</th><th>Traitées</th></tr></thead>
            <tbody><?php foreach($byType as $r):$percentage=(int)$totals['total']>0?round(100*(int)$r['total']/(int)$totals['total']):0;?>
                <tr>
                    <td><a href="<?=url('agent-demandes')?>&amp;type=<?=e($r['id_type_document'])?>"><b><?=e($r['libelle'])?></b></a></td>
                    <td><div class="agent-share"><progress max="<?=e(max(1,$totals['total']))?>" value="<?=e($r['total'])?>" aria-label="Part de <?=e($r['libelle'])?>"></progress><span><?=e($percentage)?> %</span></div></td>
                    <td><?=e($r['total'])?></td><td><?=e($r['en_attente'])?></td><td><?=e($r['acceptees'])?></td><td><?=e($r['refusees'])?></td><td><?=e($r['traitees'])?></td>
                </tr>
            <?php endforeach;?></tbody>
        </table></div>
    <?php endif;?>
</div>
</section></div>
