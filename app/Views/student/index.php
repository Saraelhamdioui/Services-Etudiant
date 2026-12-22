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
                <?php if (!empty($receipt)): ?>
                    <div class="submission-receipt" data-submission-receipt role="status" tabindex="-1">
                        <span class="submission-receipt-icon"><?=icon('check')?></span>
                        <div>
                            <h2><?=($receipt['kind']==='reclamation'?'Votre réclamation a bien été enregistrée.':'Votre demande a bien été déposée.')?></h2>
                            <?php if ($receipt['document']!==''): ?><p><?=e($receipt['document'])?></p><?php endif; ?>
                            <p>Référence : <strong class="submission-reference"><?=e($receipt['reference'])?></strong></p>
                            <p>Conservez cette référence pour le suivi.</p>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="student-flow" aria-label="Progression de votre démarche">
                    <span class="flow-step is-current" data-step="identity"><b><?=icon('users')?></b> Identification</span>
                    <span class="flow-connector" aria-hidden="true"></span>
                    <span class="flow-step" data-step="action"><b><?=icon('file')?></b> Démarches</span>
                </div>
                <div data-identity-panel>
                    <?php $page='verify'; require __DIR__.'/verify.php'; ?>
                </div>
                                <section class="student-section locked-actions">
                    <div class="section-heading student-section-heading">
                        <h2>Choisissez votre démarche</h2>
                    </div>
                    <div class="space-action-grid portal-action-list">
                        <?php foreach ([
                            ['file','Demande','Demander un document administratif.'],
                            ['chat','Réclamation','Signaler un problème concernant une demande.'],
                            ['clock','Suivi','Consulter l’état d’une demande ou d’une réclamation.']
                        ] as $a): ?>
                            <label class="feature feature-link space-action">
                                <span class="icon-box"><?=icon($a[0])?></span>
                                <span class="portal-action-text">
                                    <strong><?=e($a[1])?></strong>
                                    <small><?=e($a[2])?></small>
                                </span>
                                <input class="portal-choice-input" type="radio" disabled>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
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
                            <div class="space-action-grid portal-action-list" role="radiogroup" aria-labelledby="actions-title">
                                <?php foreach ([
                                    ['file','Demande','Demander un document administratif.','student-depot'],
                                    ['chat','Réclamation','Signaler un problème concernant une demande.','student-reclamation'],
                                    ['clock','Suivi','Consulter l’état d’une demande ou d’une réclamation.','student-followup']
                                ] as $a): ?>
                                    <label class="feature feature-link space-action">
                                        <span class="icon-box"><?=icon($a[0])?></span>
                                        <span class="portal-action-text"><strong><?=e($a[1])?></strong><small><?=e($a[2])?></small></span>
                                        <input class="portal-choice-input" type="radio" name="portal_action" value="<?=e($a[3])?>" data-action="<?=e($a[3])?>">
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <fieldset class="tracking-options" data-tracking-options hidden>
                                <legend>Que souhaitez-vous suivre ?</legend>
                                <div class="space-action-grid" role="radiogroup" aria-label="Type de suivi">
                                    <?php foreach ([
                                        ['file','Suivi d’une demande','student-demandes'],
                                        ['chat','Suivi d’une réclamation','student-suivi']
                                    ] as $option): ?>
                                        <label class="space-action tracking-choice">
                                            <span class="icon-box"><?=icon($option[0])?></span>
                                            <span class="portal-action-text"><strong><?=e($option[1])?></strong></span>
                                            <input class="portal-choice-input" type="radio" name="tracking_action" value="<?=e($option[2])?>" data-tracking-action="<?=e($option[2])?>">
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        </section>
                        <div data-action-panel hidden aria-live="polite"></div>
                        <noscript><p>Activez JavaScript pour utiliser le formulaire progressif. <a href="<?=url('student-depot')?>">Demande</a> · <a href="<?=url('student-demandes')?>">Suivi demande</a> · <a href="<?=url('student-reclamation')?>">Réclamation</a> · <a href="<?=url('student-suivi')?>">Suivi réclamation</a>.</p></noscript>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
