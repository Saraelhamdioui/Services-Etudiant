
<section class="wrap verify-wrap">

    <a class="backlink" href="<?=url('student')?>">
        ← Retour aux démarches
    </a>

    <div class="verify-card">

        <span class="eyebrow">DÉMARCHES UNIVERSITAIRES</span>

        <h1>Suivre une réclamation.</h1>

        <p>
            Renseignez la référence reçue par e-mail
            lors du dépôt de votre réclamation.
        </p>

        <form method="get" action="/" data-reference-form autocomplete="off">

            <input type="hidden" name="page" value="student-suivi">

            <label for="reclamation-reference">
                Référence de la réclamation
            </label>

            <input
                id="reclamation-reference"
                name="reference"
                type="text"
                value="<?=e($reference)?>"
                placeholder="Ex. REC-1"
                maxlength="14"
                spellcheck="false"
                autocapitalize="characters"
                required
            >

            <div data-reference-result aria-live="polite" aria-atomic="true">

                <?php if ($error !== ''): ?>

                    <div class="alert error" role="status">
                        <?=e($error)?>
                    </div>

                <?php elseif ($row): ?>

                    <?php
                    $status = $row['statut'];

                    $labels = [
                        'EN_ATTENTE' => 'En attente',
                        'EN_COURS' => 'En cours',
                        'TRAITEE' => 'Traitée'
                    ];

                    $steps = [
                        [
                            'title' => 'Réclamation déposée',
                            'description' => 'Votre réclamation a été enregistrée.',
                            'done' => true
                        ],
                        [
                            'title' => 'En cours de traitement',
                            'description' => 'Le service examine votre réclamation.',
                            'done' => in_array($status, ['EN_COURS', 'TRAITEE'], true)
                        ],
                        [
                            'title' => 'Réclamation traitée',
                            'description' => 'Le traitement de votre réclamation est terminé.',
                            'done' => $status === 'TRAITEE'
                        ]
                    ];
                    ?>

                    <article class="tracking-result">

                        <header class="tracking-header">

                            <div>
                                <span class="tracking-reference">
                                    RÉCLAMATION N° REC-<?=e($row['id_reclamation'])?>
                                </span>

                                <h2><?=e($row['objet'])?></h2>
                            </div>

                            <span class="tracking-status <?=e(strtolower($status))?>">
                                <span class="status-dot"></span>
                                <?=e($labels[$status] ?? $status)?>
                            </span>

                        </header>

                        <div class="tracking-details">

                            <div class="tracking-detail">
                                <span>Document concerné</span>
                                <strong><?=e($row['document'])?></strong>
                            </div>

                            <div class="tracking-detail">
                                <span>Date de dépôt</span>
                                <strong><?=e(date_fr($row['date_depot']))?></strong>
                            </div>

                        </div>

                        <section class="tracking-timeline">

                            <h3>Progression de votre réclamation</h3>

                            <div class="timeline-steps">

                                <?php foreach ($steps as $index => $step): ?>

                                    <?php
                                    $active = !$step['done']
                                        && (
                                            ($status === 'EN_ATTENTE' && $index === 1)
                                            || ($status === 'EN_COURS' && $index === 2)
                                        );

                                    $class = $step['done']
                                        ? 'completed'
                                        : ($active ? 'active' : 'waiting');
                                    ?>

                                    <div class="timeline-step <?=e($class)?>">

                                        <div class="timeline-icon">
                                            <?php if ($step['done']): ?>
                                                ✓
                                            <?php elseif ($active): ?>
                                                ◷
                                            <?php else: ?>
                                                <?=($index + 1)?>
                                            <?php endif; ?>
                                        </div>

                                        <div class="timeline-content">
                                            <strong><?=e($step['title'])?></strong>
                                            <p><?=e($step['description'])?></p>
                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </section>

                        <?php if ($status === 'TRAITEE'): ?>

                            <div class="tracking-response">
                                <h3>Réponse du service</h3>

                                <?php if (!empty($row['texte_reponse'])): ?>
                                    <p><?=nl2br(e($row['texte_reponse']))?></p>
                                <?php else: ?>
                                    <p>Votre réclamation a été traitée.</p>
                                <?php endif; ?>
                            </div>

                        <?php else: ?>

                            <div class="tracking-information">
                                <span>ⓘ</span>
                                Votre réclamation est prise en compte.
                                Consultez cette page pour suivre son évolution.
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endif; ?>

            </div>

        </form>

    </div>

</section>
