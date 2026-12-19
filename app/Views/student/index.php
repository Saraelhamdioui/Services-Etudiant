<section class="wrap student-page student-dashboard student-space" data-student-shell data-identified="<?=$student?'1':'0'?>" data-session-until="<?=(int)($_SESSION['student_greeting_until']??0)?>">
    <div class="student-flow" aria-label="Étapes de votre démarche">
        <span class="flow-step is-current" data-step="identity"><b>1</b> Identification</span>
        <span class="flow-step" data-step="document"><b>2</b> Document</span>
        <span class="flow-step" data-step="action"><b>3</b> Démarche</span>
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
                <p class="lead">Votre identité est vérifiée. Voici les documents que vous pouvez demander : choisissez-en un pour accéder aux démarches correspondantes.</p>
            </div>
            <span class="identity-ok"><?=icon('shield')?> Identité vérifiée</span>
        </header>
        <section class="student-section" aria-labelledby="documents-title">
            <div class="section-heading student-section-heading"><div>
                <h2 id="documents-title" tabindex="-1">2. Documents que vous pouvez demander</h2>
                <p>Les démarches disponibles s’affichent après votre sélection.</p>
            </div></div>
            <div class="student-doc-grid">
                <?php foreach($types as $t): ?>
                    <a class="student-doc feature-link" data-document="<?=(int)$t['id_type_document']?>" data-label="<?=e($t['libelle'])?>" href="<?=e(url('student-depot').'&type='.(int)$t['id_type_document'])?>">
                        <span class="icon-box"><?=icon('file')?></span>
                        <span class="student-doc-text"><strong><?=e($t['libelle'])?></strong><small>Service <?=e($t['service'])?></small></span>
                        <span class="student-doc-arrow"><?=icon('arrow')?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (!$types): ?><p>Aucun document disponible pour le moment.</p><?php endif; ?>
        </section>
        <section class="student-section" data-action-section hidden aria-labelledby="actions-title">
            <div class="section-heading student-section-heading"><div>
                <h2 id="actions-title" tabindex="-1">3. Choisissez votre démarche</h2>
                <p data-selected-label></p>
            </div></div>
            <div class="space-action-grid">
                <?php foreach ([
                    ['file','Faire une demande','Déposer une nouvelle demande.','student-depot'],
                    ['clock','Mes demandes','Consulter les demandes et leurs statuts.','student-demandes'],
                    ['chat','Faire une réclamation','Signaler un problème sur une demande.','student-reclamation'],
                    ['mail','Suivi, documents et notifications','Consulter les réponses, télécharger les PDF et voir les notifications.','student-suivi']
                ] as $a): ?>
                    <button type="button" class="feature feature-link space-action" data-action="<?=e($a[3])?>" aria-pressed="false">
                        <span class="icon-box"><?=icon($a[0])?></span>
                        <strong><?=e($a[1])?></strong><small><?=e($a[2])?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
        <div data-action-panel hidden aria-live="polite"></div>
        <noscript><p>Activez JavaScript pour utiliser le parcours monopage. Les liens classiques restent disponibles :</p><p><a href="<?=url('student-demandes')?>">Mes demandes</a> · <a href="<?=url('student-reclamation')?>">Réclamations</a> · <a href="<?=url('student-suivi')?>">Suivi et documents</a></p></noscript>
    <?php endif; ?>
    </div>
</section>
