<section class="wrap student-page student-dashboard">
    <header class="student-welcome">
        <div>
            <span class="eyebrow">PORTAIL / ESPACE ÉTUDIANT</span>
            <h1 class="page-title">Bonjour, <?=e($student['prenom'])?>.</h1>
            <p class="lead">Retrouvez vos documents et suivez vos démarches administratives.</p>
        </div>
        <a class="btn primary" href="<?=url('student-depot')?>"><?=icon('file')?> Nouvelle demande <?=icon('arrow')?></a>
    </header>
    <section class="student-section" aria-labelledby="documents-title">
        <div class="section-heading student-section-heading"><div>
            <h2 id="documents-title">Demander un document</h2>
            <p>Choisissez le document dont vous avez besoin.</p>
        </div></div>
        <div class="student-doc-grid">
            <?php foreach($types as $t):?>
                <a class="student-doc feature-link" href="<?=e(url('student-depot').'&type='.(int)$t['id_type_document'])?>">
                    <span class="icon-box"><?=icon('file')?></span>
                    <span class="student-doc-text"><strong><?=e($t['libelle'])?></strong><small>Service <?=e($t['service'])?></small></span>
                    <span class="student-doc-arrow"><?=icon('arrow')?></span>
                </a>
            <?php endforeach;?>
        </div>
    </section>
    <section class="student-section" aria-labelledby="suivi-title">
        <div class="section-heading student-section-heading"><div><h2 id="suivi-title">Mes démarches</h2><p>Consultez vos demandes et vos réclamations.</p></div></div>
        <div class="feature-grid student-actions-grid">
            <?php foreach([
                ['file','Mes demandes','Consultez vos documents demandés et leur état.','student-demandes'],
                ['chat','Réclamations','Consultez les demandes concernées par une réclamation.','student-reclamation'],
                ['clock','Suivi des réclamations','Retrouvez leur état et les dates de suivi.','student-suivi']
            ] as $f):?>
                <a class="feature feature-link" href="<?=url($f[3])?>">
                    <span class="icon-box"><?=icon($f[0])?></span><h3><?=e($f[1])?></h3><p><?=e($f[2])?></p><span class="link-arrow"><?=icon('arrow')?></span>
                </a>
            <?php endforeach;?>
        </div>
    </section>
</section>
