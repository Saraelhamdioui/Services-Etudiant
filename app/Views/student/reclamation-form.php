<section class="wrap verify-wrap">
    <a class="backlink" href="<?=url('student')?>">← Retour aux démarches</a>
    <div class="verify-card">
        <span class="eyebrow">DÉMARCHES UNIVERSITAIRES</span>
        <h1>Déposer une réclamation</h1>
        <p>Choisissez une demande vous appartenant et décrivez votre problème.</p>
        <?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
        <form method="post" action="<?=e(url('student-reclamation').(!empty($selectedType)?'&type='.(int)$selectedType:''))?>">
            <?=csrf_field()?>
            <label for="id_demande">Demande concernée</label>
            <select id="id_demande" name="id_demande" required>
                <option value="">Choisir une demande</option>
                <?php foreach($requests as $r):?>
                    <option value="<?=e($r['id_demande'])?>"<?=((string)$r['id_demande']===($old['id_demande']??''))?' selected':''?>>DEM-<?=e($r['id_demande'])?> · <?=e($r['document'])?> (<?=e($r['statut'])?>)</option>
                <?php endforeach;?>
            </select>
            <label for="motif">Objet de la réclamation</label>
            <select id="motif" name="motif" data-complaint-reason required>
                <option value="">Choisir</option>
                <?php foreach(\App\Services\ComplaintService::reasons() as $value=>$label):?>
                    <option value="<?=e($value)?>"<?=($value===($old['motif']??''))?' selected':''?>><?=e($label)?></option>
                <?php endforeach;?>
            </select>
            <?php $custom=($old['motif']??'')==='AUTRE'; ?>
            <div data-custom-complaint-object<?=$custom?'':' hidden'?>>
                <label for="objet">Précisez l’objet</label>
                <input id="objet" name="objet" value="<?=e($custom?($old['objet']??''):'')?>" maxlength="150" minlength="3"<?=$custom?' required':' disabled'?>>
            </div>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="6" minlength="10" maxlength="10000" required><?=e($old['description']??'')?></textarea>
            <button class="btn primary full" type="submit" data-submit>Envoyer la réclamation</button>
        </form>
    </div>
</section>
