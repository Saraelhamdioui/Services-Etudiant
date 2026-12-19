<section class="wrap verify-wrap">
    <a class="backlink" href="<?=url('student')?>">← Retour aux démarches</a>
    <div class="verify-card">
        <h1>Suivre une demande.</h1>
        <p>Renseignez la référence reçue par e-mail lors du dépôt de votre demande.</p>
        <form method="get" action="/" data-reference-form autocomplete="off">
            <input type="hidden" name="page" value="student-demandes">
            <label for="demande-reference">Référence de la demande</label>
            <input id="demande-reference" name="reference" type="text"
                   value="<?=e($reference)?>" placeholder="Ex. DEM-2026-000010"
                   maxlength="19" spellcheck="false" autocapitalize="characters"
                   aria-describedby="reference-help" required>
            <p id="reference-help" class="step-help">La recherche se lance automatiquement dès que la référence est renseignée.</p>
            <noscript><button class="btn primary" type="submit">Consulter le suivi</button></noscript>
            <div data-reference-result aria-live="polite" aria-atomic="true">
                <?php if ($error!==''): ?>
                    <div class="alert error" role="status"><?=e($error)?></div>
                <?php elseif ($row):
                    $labels=['EN_ATTENTE'=>'En attente','ACCEPTEE'=>'Acceptée','REFUSEE'=>'Refusée','TRAITEE'=>'Traitée'];
                    $status=$row['statut'];
                ?>
                    <article class="tracking-result" data-tracked-request>
                        <div class="tracking-result-heading">
                            <div>
                                <small class="tracking-reference"><?=e(demande_reference((int)$row['id_demande'],(string)$row['date_depot']))?></small>
                                <h2><?=e($row['document'])?></h2>
                            </div>
                            <span class="pill status-<?=e(strtolower($status))?>"><?=e($labels[$status]??$status)?></span>
                        </div>
                        <dl class="receipt">
                            <div><dt>Service en charge</dt><dd><?=e($row['service'])?></dd></div>
                            <div><dt>Date de dépôt</dt><dd><?=e(date_fr((string)$row['date_depot']))?></dd></div>
                            <?php if ($status==='REFUSEE' && !empty($row['motif_refus'])): ?>
                                <div><dt>Motif du refus</dt><dd><?=nl2br(e($row['motif_refus']))?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <?php if (in_array($status,['ACCEPTEE','TRAITEE'],true)): ?>
                            <a class="tracking-download" href="<?=e(url('student-document').'&id='.(int)$row['id_demande'])?>"><?=icon('file')?> Télécharger le PDF <?=icon('arrow')?></a>
                        <?php elseif ($status==='EN_ATTENTE'): ?>
                            <p class="step-help">Votre demande est en attente de traitement par le service concerné.</p>
                        <?php endif; ?>
                    </article>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>
