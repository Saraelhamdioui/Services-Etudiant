<section class="wrap student-page student-dashboard student-space academic-portal" data-student-shell data-identified="<?=$student?'1':'0'?>" data-session-until="<?=(int)($_SESSION['student_greeting_until']??0)?>">
    <div class="portal-grid">
        <aside class="portal-intro" aria-labelledby="portal-title">
            <span class="portal-kicker">Scolarité &amp; vie étudiante</span>
            <h1 id="portal-title">À vos côtés, <em>à chaque étape.</em></h1>
            <p class="portal-intro-copy">L'ENSA Tétouan vous accompagne dans vos démarches administratives, de votre inscription à votre parcours professionnel.</p>
            <div class="portal-institution">
                <span class="institution-rule"></span>
                <span>École Nationale des Sciences Appliquées<br><strong>Tétouan · Université Abdelmalek Essaâdi</strong></span>
            </div>
        </aside>

        <div class="portal-form-column">
            <div data-space-message role="status" hidden></div>
            <div class="portal-sheet">
                <div class="student-flow" aria-label="Progression de votre démarche">
                    <span class="flow-step is-current" data-step="identity"><b><?=icon('users')?></b> Identification</span>
                    <span class="flow-connector" aria-hidden="true"></span>
                    <span class="flow-step" data-step="action"><b><?=icon('file')?></b> Démarches</span>
                </div>
                <div data-identity-panel>
                    <?php $page='verify'; require __DIR__.'/verify.php'; ?>
                </div>
                <div data-student-results<?=$student?'':' hidden'?>>
                    <?php if ($student): ?>
                        <header class="student-welcome">
                            <div>
                                <h2 class="page-title">Bonjour, <?=e($student['prenom'])?>.</h2>
                                <p class="lead">Que pouvons-nous faire pour vous ?</p>
                            </div>
                            <span class="identity-ok"><?=icon('check')?> Identité vérifiée</span>
                        </header>
                        <section class="student-section" data-action-section aria-labelledby="actions-title">
                            <div class="section-heading student-section-heading"><h2 id="actions-title" tabindex="-1">Choisissez votre démarche</h2></div>
                            <div class="space-action-grid portal-action-list">
                                <?php foreach ([
                                    ['file','Demander un document','Attestation, relevé de notes ou convention de stage.','student-depot'],
                                    ['chat','Déposer une réclamation','Signaler un problème concernant une demande.','student-reclamation'],
                                    ['clock','Suivre une demande','Consulter son traitement et les documents disponibles.','student-demandes'],
                                    ['mail','Suivre une réclamation','Consulter les réponses apportées à votre réclamation.','student-suivi']
                                ] as $a): ?>
                                    <button type="button" class="feature feature-link space-action" data-action="<?=e($a[3])?>" aria-pressed="false">
                                        <span class="icon-box"><?=icon($a[0])?></span>
                                        <span class="portal-action-text"><strong><?=e($a[1])?></strong><small><?=e($a[2])?></small></span>
                                        <span class="portal-action-arrow"><?=icon('arrow')?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <div data-action-panel hidden aria-live="polite"></div>
                        <noscript><p>Activez JavaScript pour utiliser le formulaire progressif. <a href="<?=url('student-depot')?>">Demande</a> · <a href="<?=url('student-demandes')?>">Suivi demande</a> · <a href="<?=url('student-reclamation')?>">Réclamation</a> · <a href="<?=url('student-suivi')?>">Suivi réclamation</a>.</p></noscript>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
