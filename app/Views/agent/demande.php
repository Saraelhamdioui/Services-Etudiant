<?php require __DIR__.'/_sidebar.php';
$ref=demande_reference((int)$d['id_demande'],$d['date_depot']);
$back=url('agent-'.$from).(($qs=http_build_query($nav))!==''?'&amp;'.e($qs):'');
$navQuery=http_build_query(['from'=>$from]+$nav);
$pending=$d['statut']==='EN_ATTENTE';
$decided=$d['decision']!==null;
?>
<p class="back-link"><a class="mini-btn" href="<?=$back?>">← Retour à la liste</a></p>
<?php if($flash):?><div class="alert <?=$flash['ok']?'success':'error'?>" role="<?=$flash['ok']?'status':'alert'?>"><?=e($flash['msg'])?></div><?php endif;?>
<div class="detail-head"><h2><?=e($ref)?></h2><span class="pill status-<?=e(strtolower($d['statut']))?>"><?=e($statusLabels[$d['statut']]??$d['statut'])?></span></div>
<div class="detail-cards">
<div class="table-card"><div class="table-heading"><h2>Étudiant</h2></div><dl class="detail-grid">
<div><dt>Nom</dt><dd><?=e($d['nom'])?></dd></div><div><dt>Prénom</dt><dd><?=e($d['prenom'])?></dd></div>
<div><dt>Adresse e-mail</dt><dd><?=e($d['email'])?></dd></div><div><dt>Numéro Apogée</dt><dd><?=e($d['numero_apogee'])?></dd></div>
<div><dt>CIN</dt><dd><?=e($d['cin'])?></dd></div></dl></div>
<div class="table-card"><div class="table-heading"><h2>Demande</h2></div><dl class="detail-grid">
<div><dt>Référence</dt><dd><?=e($ref)?> <small>(n° <?=e($d['id_demande'])?>)</small></dd></div><div><dt>Type de document</dt><dd><?=e($d['document'])?></dd></div>
<div><dt>Service responsable</dt><dd><?=e($d['service'])?></dd></div><div><dt>Date et heure de dépôt</dt><dd><?=e(date_fr($d['date_depot']))?></dd></div>
<div><dt>Statut actuel</dt><dd><?=e($statusLabels[$d['statut']]??$d['statut'])?></dd></div></dl></div>
</div>
<div class="table-card"><div class="table-heading"><h2>Informations complémentaires</h2></div>
<?php if(!$fields):?><p class="card-note">Ce type de document ne comporte pas de champ complémentaire.</p><?php else:?><dl class="detail-grid"><?php foreach($fields as $f):?><div class="<?=$f['type_valeur']==='TEXTAREA'?'full':''?>"><dt><?=e($f['libelle'])?></dt><dd<?=$f['type_valeur']==='TEXTAREA'?' class="motif-full"':''?>><?php if($f['valeur']===null||$f['valeur']===''):?>—<?php elseif($f['type_valeur']==='DATE'):?><?=e(date_fr($f['valeur'],false))?><?php elseif($f['type_valeur']==='TEXTAREA'):?><?=nl2br(e($f['valeur']))?><?php else:?><?=e($f['valeur'])?><?php endif;?></dd></div><?php endforeach;?></dl><?php endif;?></div>
<?php if($decided):?>
<div class="table-card decision-box <?=$d['decision']==='ACCEPTEE'?'is-accepted':'is-refused'?>"><div class="table-heading"><h2>Décision</h2><span class="pill status-<?=e(strtolower($d['decision']))?>"><?=e($statusLabels[$d['decision']]??$d['decision'])?></span></div><dl class="detail-grid">
<div><dt>Décision prise</dt><dd><?=e($statusLabels[$d['decision']]??$d['decision'])?></dd></div><div><dt>Date de décision</dt><dd><?=e(date_fr($d['date_decision']))?></dd></div>
<div><dt>Agent responsable</dt><dd><?=e(trim(($d['agent_prenom']??'').' '.($d['agent_nom']??'')))?></dd></div>
<?php if($d['decision']==='REFUSEE'):?><div class="full"><dt>Motif du refus</dt><dd class="motif-full"><?=nl2br(e($d['motif_refus']))?></dd></div><?php endif;?></dl>
<p class="card-note">Cette décision est définitive : elle ne peut plus être modifiée.</p></div>
<?php endif;?>
<?php if($pending):?>
<div class="table-card decision-actions"><div class="table-heading"><h2>Décision</h2></div>
<div class="decision-forms">
<form method="post" action="<?=url('agent-decision')?>" data-modal-title="Accepter la demande" data-modal-text="Confirmer l’acceptation de la demande <?=e($ref)?> ?" data-modal-note="Cette décision est définitive." data-modal-label="Oui, accepter" data-modal-kind="primary"><?=csrf_field()?><input type="hidden" name="id" value="<?=e($d['id_demande'])?>"><input type="hidden" name="action" value="accept"><input type="hidden" name="nav" value="<?=e($navQuery)?>"><button class="btn primary" type="submit">Accepter la demande <?=icon('check')?></button></form>
<form method="post" action="<?=url('agent-decision')?>" data-refuse-form data-modal-title="Refuser la demande" data-modal-text="Confirmer le refus de la demande <?=e($ref)?> ?" data-modal-note="Le motif saisi sera enregistré. Cette décision est définitive." data-modal-label="Oui, refuser" data-modal-kind="danger" novalidate><?=csrf_field()?><input type="hidden" name="id" value="<?=e($d['id_demande'])?>"><input type="hidden" name="action" value="refuse"><input type="hidden" name="nav" value="<?=e($navQuery)?>">
<label for="motif">Motif du refus <span class="req">(obligatoire)</span></label><textarea id="motif" name="motif" rows="4" maxlength="1000" required <?=$error?'aria-invalid="true" aria-describedby="motif-error"':''?>><?=e($motif)?></textarea><span class="field-error" id="motif-error" data-motif-error <?=$error?'role="alert"':''?>><?=e($error)?></span>
<button class="btn danger" type="submit">Refuser la demande</button></form>
</div></div>
<?php elseif(!$decided):?><p class="card-note">Cette demande est au statut « <?=e($statusLabels[$d['statut']]??$d['statut'])?> » : aucune décision d’acceptation ou de refus n’est possible.</p><?php endif;?>
<dialog class="agent-modal" id="agent-modal" aria-labelledby="agent-modal-title" aria-describedby="agent-modal-text"><div class="agent-modal-box"><h2 id="agent-modal-title"></h2><p id="agent-modal-text"></p><blockquote id="agent-modal-quote" hidden></blockquote><p class="agent-modal-note" id="agent-modal-note"></p><div class="agent-modal-actions"><button type="button" class="btn secondary" data-modal-cancel>Annuler</button><button type="button" class="btn primary" data-modal-ok>Confirmer</button></div></div></dialog>
<script src="/assets/agent.js" defer></script>
</section></div>
