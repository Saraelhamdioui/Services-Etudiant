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
