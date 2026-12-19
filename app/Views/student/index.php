<section class="wrap student-page student-dashboard student-space" data-student-shell data-identified="<?=$student?'1':'0'?>" data-session-until="<?=(int)($_SESSION['student_greeting_until']??0)?>">
    <div class="student-flow" aria-label="Étapes de votre démarche">
        <span class="flow-step is-current" data-step="identity"><b>1</b> Identification</span>
        <span class="flow-step" data-step="action"><b>2</b> Démarche</span>
    </div>
    <div data-space-message role="status" hidden></div>
    <div data-identity-panel>
        <?php $page='verify'; require __DIR__.'/verify.php'; ?>
    </div>
    <div data-student-results<?=$student?'':' hidden'?>>
    <?php if ($student): ?>
        <header class="student-welcome">
            <div>
                <span class="eyebrow">PORTAIL / ESPACE ÉTUDIANT</span>
                <h1 class="page-title">Bonjour, <?=e($student['prenom'])?>.</h1>
                <p class="lead">Votre identité est vérifiée. Choisissez la démarche que vous souhaitez effectuer.</p>
            </div>
            <span class="identity-ok"><?=icon('shield')?> Identité vérifiée</span>
        </header>
        <section class="student-section" data-action-section aria-labelledby="actions-title">
            <div class="section-heading student-section-heading"><div>
                <h2 id="actions-title" tabindex="-1">2. Choisissez votre démarche</h2>
            </div></div>
            <div class="space-action-grid">
                <?php foreach ([
                    ['file','Demande','Déposer une nouvelle demande de document administratif.','student-depot'],
                    ['clock','Suivi demande','Consulter vos demandes, leurs statuts, vos PDF et vos notifications.','student-demandes'],
                    ['chat','Réclamation','Déposer une nouvelle réclamation.','student-reclamation'],
                    ['mail','Suivi réclamation','Consulter vos réclamations et leur état de traitement.','student-suivi']
                ] as $a): ?>
                    <button type="button" class="feature feature-link space-action" data-action="<?=e($a[3])?>" aria-pressed="false">
                        <span class="icon-box"><?=icon($a[0])?></span>
                        <strong><?=e($a[1])?></strong><small><?=e($a[2])?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
        <div data-action-panel hidden aria-live="polite"></div>
        <noscript><p>Activez JavaScript pour utiliser le parcours monopage. Les liens classiques restent disponibles :</p><p><a href="<?=url('student-depot')?>">Demande</a> · <a href="<?=url('student-demandes')?>">Suivi demande</a> · <a href="<?=url('student-reclamation')?>">Réclamation</a> · <a href="<?=url('student-suivi')?>">Suivi réclamation</a></p></noscript>
    <?php endif; ?>
    </div>
</section>
