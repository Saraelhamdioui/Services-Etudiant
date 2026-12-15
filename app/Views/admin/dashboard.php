<?php use App\Core\AdminUi as U; ?>
<div class="dashboard-banner"><div><span class="eyebrow light">SUPERVISION GLOBALE</span><h2>Bienvenue dans votre espace d’administration.</h2><p>Suivez en un coup d’œil les demandes, les réclamations, les agents et les notifications de l’ensemble des services.</p></div><span class="banner-symbol"><?=icon('grid')?></span></div>

<div class="stats-grid"><?php foreach([['total','Total demandes','file',''],['en_attente','En attente','clock','EN_ATTENTE'],['acceptees','Acceptées','check','ACCEPTEE'],['refusees','Refusées','shield','REFUSEE'],['traitees','Traitées','file','TRAITEE']] as $s):?>
<a class="stat stat-link" href="<?=U::link('admin-demandes',['statut'=>$s[3]])?>"><span><?=icon($s[2])?> <?=e($s[1])?></span><strong><?=e($totals[$s[0]])?></strong><small>Consulter <?=icon('arrow')?></small></a>
<?php endforeach;?></div>

<div class="stats-grid">
<a class="stat stat-link" href="<?=U::link('admin-reclamations')?>"><span><?=icon('chat')?> Réclamations</span><strong><?=e($rec['total'])?></strong><small>Consulter <?=icon('arrow')?></small></a>
<a class="stat stat-link" href="<?=U::link('admin-reclamations',['statut'=>'EN_ATTENTE'])?>"><span><?=icon('clock')?> À traiter</span><strong><?=e($rec['EN_ATTENTE'])?></strong><small>Consulter <?=icon('arrow')?></small></a>
<a class="stat stat-link" href="<?=url('admin-comptes')?>"><span><?=icon('users')?> Agents actifs</span><strong><?=e($agents['actifs'])?></strong><small>Gérer <?=icon('arrow')?></small></a>
<a class="stat stat-link" href="<?=url('admin-comptes')?>"><span><?=icon('lock')?> Agents désactivés</span><strong><?=e($agents['inactifs'])?></strong><small>Gérer <?=icon('arrow')?></small></a>
<div class="stat"><span><?=icon('shield')?> E-mails en échec</span><strong><?=e($notifs['ECHEC'])?></strong><small><?=e($notifs['ENVOYEE'])?> envoyé(s) · <?=e($notifs['EN_ATTENTE'])?> en attente</small></div>
</div>

<div class="two-col">
<div class="panel"><h2>Répartition des demandes</h2><div class="progress-list"><?php foreach([['en_attente','En attente'],['acceptees','Acceptées'],['refusees','Refusées'],['traitees','Traitées']] as $b):?>
<div class="progress-row"><span><?=e($b[1])?></span><progress max="<?=e(max($totals['total'],1))?>" value="<?=e($totals[$b[0]])?>"></progress><b><?=e($totals[$b[0]])?></b></div><?php endforeach;?></div></div>
<div class="panel"><h2>Répartition des réclamations</h2><div class="progress-list"><?php foreach([['EN_ATTENTE','En attente'],['EN_COURS','En cours'],['TRAITEE','Traitées']] as $b):?>
<div class="progress-row"><span><?=e($b[1])?></span><progress max="<?=e(max($rec['total'],1))?>" value="<?=e($rec[$b[0]])?>"></progress><b><?=e($rec[$b[0]])?></b></div><?php endforeach;?></div></div>
</div>

<div class="table-card"><div class="table-heading"><h2>Vue par service</h2></div><div class="table-scroll"><table><thead><tr><th>Service</th><th>Agents actifs</th><th>Demandes</th><th>En attente</th><th>Acceptées</th><th>Refusées</th><th>Traitées</th><th>Réclamations ouvertes</th></tr></thead><tbody>
<?php foreach($services as $r):?><tr><td><a class="mini-btn" href="<?=U::link('admin-demandes',['service'=>$r['id_service']])?>"><?=e($r['nom'])?></a></td><td><?=e($r['actifs'])?><?php if($r['inactifs']):?> <small class="cell-sub"><?=e($r['inactifs'])?> désactivé(s)</small><?php endif;?></td><td><?=e($r['total'])?></td><td><?=e($r['en_attente'])?></td><td><?=e($r['acceptees'])?></td><td><?=e($r['refusees'])?></td><td><?=e($r['traitees'])?></td><td><?=e($r['ouvertes'])?> / <?=e($r['reclamations'])?></td></tr><?php endforeach;?>
</tbody></table></div></div>

<div class="table-card"><div class="table-heading"><h2>Dernières activités</h2><a class="mini-btn" href="<?=url('admin-activites')?>">Tout l’historique</a></div>
<?php if(!$recent):?><div class="empty"><?=icon('clock')?><h3>Aucune activité</h3><p>Les actions des comptes internes apparaîtront ici.</p></div><?php else:?><div class="table-scroll"><table><thead><tr><th>Date</th><th>Compte</th><th>Action</th><th>Objet</th></tr></thead><tbody>
<?php foreach($recent as $r):?><tr><td><?=e(U::date($r['date_action']))?></td><td><?=e(U::compte($r['login']))?></td><td><?=e(U::action($r['action_code']))?></td><td><?=e(U::objet($r['objet_type'],$r['objet_id']))?></td></tr><?php endforeach;?>
</tbody></table></div><?php endif;?></div>

<div class="table-card"><div class="table-heading"><h2>Dernières notifications</h2><span class="pill neutral">E-mails aux étudiants</span></div>
<?php if(!$dernieresNotifs):?><div class="empty"><?=icon('chat')?><h3>Aucune notification</h3><p>Les e-mails envoyés aux étudiants apparaîtront ici.</p></div><?php else:?><div class="table-scroll"><table><thead><tr><th>Catégorie</th><th>Élément</th><th>Destinataire</th><th>Envoi</th><th>Date</th></tr></thead><tbody>
<?php foreach($dernieresNotifs as $n):?><tr><td><?=e(U::categorie($n['categorie']))?></td><td><?php if($n['id_demande']):?><a class="mini-btn" href="<?=U::link('admin-demande',['id'=>$n['id_demande']])?>"><?=e(U::ref('DEM',$n['id_demande']))?></a><?php else:?><a class="mini-btn" href="<?=U::link('admin-reclamation',['id'=>$n['id_reclamation']])?>"><?=e(U::ref('REC',$n['id_reclamation']))?></a><?php endif;?></td><td><?=e(U::mask($n['destinataire']))?></td><td><?=U::pill($n['statut_envoi'])?></td><td><?=e(U::date($n['date_envoi']))?></td></tr><?php endforeach;?>
</tbody></table></div><?php endif;?></div>
