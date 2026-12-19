<?php $flash=$_SESSION['complaint_flash']??'';unset($_SESSION['complaint_flash']);?>
<?php if($admin):?>
<div class="workspace"><aside class="sidebar"><div class="sidebar-label">ESPACE <?= $admin?'ADMINISTRATION':'AGENT'?></div><nav><a class="side-link" href="<?=url($admin?'admin':'agent')?>">← Tableau de bord</a><a class="side-link active" href="<?=url($admin?'admin-reclamations':'agent-reclamations')?>">Réclamations</a></nav></aside><section class="workspace-main"><div class="workspace-heading"><div><span class="eyebrow">ESPACE INTERNE</span><h1>Traitement des réclamations</h1></div></div><?php if($flash):?><div class="alert"><?=e($flash)?></div><?php endif;?>
<?php if(!$rows):?><p>Aucune réclamation.</p><?php else:foreach($rows as $r):?><article class="table-card" style="padding:20px;margin-bottom:16px"><h2>REC-<?=e($r['id_reclamation'])?> · <?=e($r['objet'])?></h2><p><b>Étudiant :</b> <?=e($r['prenom'].' '.$r['nom'])?> (<?=e($r['numero_apogee'])?>) · <b>Service :</b> <?=e($r['service'])?></p><p><b>Motif :</b> <?=e($r['motif'])?> · <b>Statut :</b> <?=e($r['statut'])?></p><p><?=nl2br(e($r['description']))?></p><?php if($r['texte_reponse']):?><div class="alert success"><b>Réponse :</b><br><?=nl2br(e($r['texte_reponse']))?></div><?php elseif(!$admin):?><form method="post" action="<?=url('agent-reclamation-repondre')?>"><?=csrf_field()?><input type="hidden" name="id_reclamation" value="<?=e($r['id_reclamation'])?>"><label>Réponse à l’étudiant</label><textarea name="reponse" rows="4" maxlength="10000" required></textarea><button class="btn primary" type="submit">Envoyer la réponse et clôturer</button></form><?php else:?><p>En attente de réponse par l’agent du service.</p><?php endif;?></article><?php endforeach;endif;?><h2 style="margin-top:32px">Historique des notifications</h2><?php if(empty($notifications)):?><p>Aucune notification enregistrée.</p><?php else:?><div class="table-card"><table><thead><tr><th>Catégorie</th><th>Destinataire</th><th>Statut d’envoi</th><th>Date</th></tr></thead><tbody><?php foreach($notifications as $n):?><tr><td><?=e(str_replace('_',' ',$n['categorie']))?></td><td><?=e($n['destinataire'])?></td><td><?=e($n['statut_envoi'])?></td><td><?=e($n['date_envoi']??'—')?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section></div>

<?php else:
$section='reclamations';
require __DIR__.'/../agent/_sidebar.php';
$complaintStates=['EN_ATTENTE'=>'En attente','EN_COURS'=>'En cours','TRAITEE'=>'Traitée'];
$mailStates=['EN_ATTENTE'=>'En attente','ENVOYEE'=>'Envoyée','ECHEC'=>'Échec'];
?>
<?php if($flash):?><div class="alert" role="status"><?=e($flash)?></div><?php endif;?>
<div class="agent-complaints-heading">
    <h2>Réclamations du service</h2><span class="pill neutral"><?=count($rows)?> réclamation(s)</span>
</div>
<?php if(!$rows):?>
    <div class="table-card"><div class="empty"><?=icon('chat')?><h3>Aucune réclamation</h3></div></div>
<?php else:foreach($rows as $r):?>
    <article class="table-card agent-complaint-card">
        <div class="agent-complaint-top">
            <div><span class="agent-reference">REC-<?=e($r['id_reclamation'])?></span><h3><?=e($r['objet'])?></h3></div>
            <span class="pill status-<?=e(strtolower($r['statut']))?>"><?=e($complaintStates[$r['statut']]??$r['statut'])?></span>
        </div>
        <dl class="agent-complaint-meta">
            <div><dt>Étudiant</dt><dd><?=e($r['prenom'].' '.$r['nom'])?></dd></div>
            <div><dt>Apogée</dt><dd><?=e($r['numero_apogee'])?></dd></div>
            <div><dt>Demande concernée</dt><dd><a class="agent-text-link" href="<?=url('agent-demande')?>&amp;id=<?=e($r['id_demande'])?>">DEM-<?=e($r['id_demande'])?> <?=icon('arrow')?></a></dd></div>
            <div><dt>Déposée le</dt><dd><?=e(date_fr($r['date_depot']))?></dd></div>
        </dl>
        <div class="agent-complaint-message"><h4>Description</h4><p><?=nl2br(e($r['description']))?></p></div>
        <?php if($r['texte_reponse']):?>
            <div class="agent-complaint-reply"><h4><?=icon('check')?> Réponse du service</h4><p><?=nl2br(e($r['texte_reponse']))?></p></div>
        <?php else:?>
            <form class="agent-reply-form" method="post" action="<?=url('agent-reclamation-repondre')?>">
                <?=csrf_field()?><input type="hidden" name="id_reclamation" value="<?=e($r['id_reclamation'])?>">
                <label for="reply-<?=e($r['id_reclamation'])?>">Réponse à l’étudiant</label>
                <textarea id="reply-<?=e($r['id_reclamation'])?>" name="reponse" rows="4" maxlength="10000" required></textarea>
                <button class="btn primary" type="submit">Envoyer la réponse et clôturer <?=icon('arrow')?></button>
            </form>
        <?php endif;?>
    </article>
<?php endforeach;endif;?>
<div class="table-card agent-notifications">
    <div class="table-heading"><h2>Historique des notifications</h2><span class="pill neutral"><?=count($notifications??[])?> envoi(s)</span></div>
    <?php if(empty($notifications)):?><div class="empty"><?=icon('file')?><h3>Aucune notification enregistrée</h3></div>
    <?php else:?><div class="table-scroll"><table><thead><tr><th>Catégorie</th><th>Destinataire</th><th>Statut d’envoi</th><th>Date</th></tr></thead><tbody>
    <?php foreach($notifications as $n):?><tr><td><?=e(ucfirst(strtolower(str_replace('_',' ',$n['categorie']))))?></td><td><?=e($n['destinataire'])?></td><td><span class="pill mail-<?=e(strtolower($n['statut_envoi']))?>"><?=e($mailStates[$n['statut_envoi']]??$n['statut_envoi'])?></span></td><td><?=e($n['date_envoi']?date_fr($n['date_envoi']):'—')?></td></tr><?php endforeach;?>
    </tbody></table></div><?php endif;?>
</div>
</section></div>
<?php endif;?>
