
<section class="wrap verify-wrap">

    <a class="backlink" href="<?=url('student')?>">
        ← Retour aux démarches
    </a>

    <div class="verify-card">

        <span class="eyebrow">DÉMARCHES UNIVERSITAIRES</span>

        <h1>Suivre une demande.</h1>

        <p>
            Renseignez la référence reçue par e-mail
            lors du dépôt de votre demande.
        </p>

        <form method="get" action="/" data-reference-form autocomplete="off">

            <input type="hidden" name="page" value="student-demandes">

            <label for="demande-reference">
                Référence de la demande
            </label>

            <input
                id="demande-reference"
                name="reference"
                type="text"
                value="<?=e($reference)?>"
                placeholder="Ex. DEM-2026-000010"
                maxlength="19"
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
                        'ACCEPTEE' => 'Acceptée',
                        'REFUSEE' => 'Refusée',
                        'TRAITEE' => 'Traitée'
                    ];

                    $finalStatuses = ['ACCEPTEE', 'REFUSEE', 'TRAITEE'];

                    $steps = [
                        [
                            'title' => 'Demande déposée',
                            'description' => 'Votre demande a été enregistrée.',
                            'done' => true
                        ],
                        [
                            'title' => 'En cours de traitement',
                            'description' => 'Le service examine votre demande.',
                            'done' => $status !== 'EN_ATTENTE'
                        ],
                        [
                            'title' => 'Décision du service',
                            'description' => 'Le service a rendu sa décision concernant votre demande.',
                            'done' => in_array($status, $finalStatuses, true)
                        ]
                    ];
                    ?>

                    <article class="tracking-result">

                        <header class="tracking-header">

                            <div>
                                <span class="tracking-reference">
                                    DEMANDE N° <?=e(demande_reference(
                                        (int)$row['id_demande'],
                                        (string)$row['date_depot']
                                    ))?>
                                </span>

                                <h2><?=e($row['document'])?></h2>
                            </div>

                            <span class="tracking-status <?=e(strtolower($status))?>">
                                <span class="status-dot"></span>
                                <?=e($labels[$status] ?? $status)?>
                            </span>

                        </header>

                        <div class="tracking-details">

                            <div class="tracking-detail">
                                <span>Service en charge</span>
                                <strong><?=e($row['service'])?></strong>
                            </div>

                            <div class="tracking-detail">
                                <span>Date de dépôt</span>
                                <strong><?=e(date_fr((string)$row['date_depot']))?></strong>
                            </div>

                        </div>

                        <section class="tracking-timeline">

                            <h3>Progression de votre demande</h3>

                            <div class="timeline-steps">

                                <?php foreach ($steps as $index => $step): ?>

                                    <?php
                                    $active = !$step['done']
                                        && $status === 'EN_ATTENTE'
                                        && $index === 1;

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

                        <?php if ($status === 'REFUSEE'): ?>

                            <div class="tracking-response">

                                <h3>Motif du refus</h3>

                                <?php if (!empty($row['motif_refus'])): ?>
                                    <p><?=nl2br(e($row['motif_refus']))?></p>
                                <?php else: ?>
                                    <p>Votre demande n'a pas été acceptée.</p>
                                <?php endif; ?>

                            </div>

                        <?php elseif (in_array($status, ['ACCEPTEE', 'TRAITEE'], true)): ?>

                            <div class="tracking-response">

                                <h3>Décision du service</h3>

                                <p>
                                    Votre demande a été
                                    <?= $status === 'ACCEPTEE' ? 'acceptée' : 'traitée' ?>.
                                    Le document PDF vous a été envoyé par e-mail.
                                    Veuillez consulter votre boîte de réception.
                                </p>

                            </div>

                        <?php else: ?>

                            <div class="tracking-information">
                                <span>ⓘ</span>
                                Votre demande est prise en compte.
                                Consultez cette page pour suivre son évolution.
                            </div>

                        <?php endif; ?>

                    </article>

                <?php endif; ?>

            </div>

        </form>

    </div>

</section>
