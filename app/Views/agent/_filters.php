<?php /* Formulaire de recherche et de filtres (GET, côté serveur). Attend : $route,$filters,$types,$statutOptions,$statusLabels,$errors */ ?>
<form class="table-card agent-filters" method="get" action="/" role="search" aria-label="Recherche et filtres">
<div class="agent-filter-heading"><h2>Rechercher et filtrer</h2></div>
<input type="hidden" name="page" value="<?=e($route)?>">
<div class="filter-grid">
<div class="wide"><label for="f-q">Apogée ou référence</label><input id="f-q" name="q" type="search" maxlength="40" value="<?=e($filters['q'])?>" placeholder="26000012 ou DEM-2026-000006"></div>
<div><label for="f-statut">Statut</label><select id="f-statut" name="statut"><option value="">Tous les statuts</option><?php foreach($statutOptions as $s):?><option value="<?=e($s)?>" <?=$filters['statut']===$s?'selected':''?>><?=e($statusLabels[$s])?></option><?php endforeach;?></select></div>
<div><label for="f-type">Type de document</label><select id="f-type" name="type"><option value="">Tous les types</option><?php foreach($types as $t):?><option value="<?=e($t['id_type_document'])?>" <?=(int)$filters['type']===(int)$t['id_type_document']?'selected':''?>><?=e($t['libelle'])?></option><?php endforeach;?></select></div>
<div><label for="f-du">Déposée du</label><input id="f-du" name="du" type="date" value="<?=e($filters['du'])?>"></div>
<div><label for="f-au">au</label><input id="f-au" name="au" type="date" value="<?=e($filters['au'])?>"></div>
</div>
<?php foreach($errors as $m):?><div class="alert error" role="alert"><?=e($m)?></div><?php endforeach;?>
<div class="filter-actions"><button type="submit" class="btn primary">Rechercher <?=icon('arrow')?></button><a class="btn secondary" href="<?=url($route)?>">Réinitialiser</a></div>
</form>
