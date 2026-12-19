<section class="wrap verify-wrap">
    <a class="backlink" href="<?=url($page==='verify'?'home':'student')?>"><?=$page==='verify'?'← Retour à l’accueil':'← Retour à l’espace étudiant'?></a>
    <div class="verify-card">
        <span class="icon-box"><?=icon($page==='verify'?'shield':'file')?></span>
        <span class="eyebrow"><?=$page==='verify'?'IDENTIFICATION ÉTUDIANT':'ESPACE ÉTUDIANT'?></span>
        <h1><?=e($page==='verify'?'Bienvenue dans votre espace étudiant':$title)?>.</h1>
        <?php if($page==='verify'):?>
            <p>Renseignez vos informations : les documents que vous pouvez demander s’affichent automatiquement juste en dessous.</p>
            <div data-identity-feedback aria-live="polite"><?php if($error):?><div class="alert error" role="alert" data-identity-error><?=e($error)?></div><?php endif;?></div>
            <form method="post" action="<?=url('verify')?>" data-identity-form autocomplete="off" novalidate><?=csrf_field()?>
                <label for="email">Adresse e-mail universitaire</label>
                <input id="email" name="email" type="email" placeholder="Votre adresse universitaire" maxlength="190" autocomplete="email" value="<?=e($student['email']??'')?>" required>
                <div class="form-grid">
                    <div><label for="apogee">Numéro Apogée</label><input id="apogee" name="apogee" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" value="<?=e($student['numero_apogee']??'')?>" required></div>
                    <div><label for="cin">CIN</label><input id="cin" name="cin" pattern="[A-Za-z0-9]{2,20}" maxlength="20" value="<?=e($student['cin']??'')?>" required></div>
                </div>
                <p class="identity-status" data-identity-status role="status"><?=$student?'Identité vérifiée. Vos documents sont affichés ci-dessous.':'Vos documents s’afficheront dès que les trois champs seront remplis.'?></p>
            </form>
        <?php else:?>
            <div class="student-results">
                <?php if(!$rows):?><p>Aucun résultat.</p><?php else:?>
                    <?php foreach($rows as $r):?>
                        <article class="result-row">
                            <b><?=e($r['document']??$r['objet'])?></b>
                            <small><?=isset($r['id_demande'])&&isset($r['document'])?e('Réf. '.demande_reference((int)$r['id_demande'],(string)$r['date_depot']).' · '):''?><?=e($r['date_depot'])?></small>
                            <span class="pill neutral"><?=e(str_replace('_',' ',ucfirst(strtolower($r['statut']))))?></span>
                        </article>
                    <?php endforeach;?>
                <?php endif;?>
                <?php if($page==='student-reclamation'):?><p><a class="btn primary" href="<?=url('student-reclamation')?>">Déposer une réclamation</a></p><?php endif;?>
            </div>
        <?php endif;?>
    </div>
</section>
