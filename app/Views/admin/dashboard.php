<?php
use App\Core\AdminUi as U;

$totalDemandes = max(0, (int)($totals['total'] ?? 0));

$demandeParts = [
    ['key' => 'en_attente', 'label' => 'En attente', 'color' => '#d69a38'],
    ['key' => 'acceptees', 'label' => 'Acceptées', 'color' => '#39866e'],
    ['key' => 'refusees', 'label' => 'Refusées', 'color' => '#c66b61'],
    ['key' => 'traitees', 'label' => 'Traitées', 'color' => '#547b9d'],
];

$cursor = 0;
$gradientParts = [];

foreach ($demandeParts as $part) {
    $value = max(0, (int)($totals[$part['key']] ?? 0));
    $percent = $totalDemandes > 0 ? ($value / $totalDemandes) * 100 : 0;
    $end = $cursor + $percent;

    $gradientParts[] = $part['color'] . ' ' .
        number_format($cursor, 3, '.', '') . '% ' .
        number_format($end, 3, '.', '') . '%';

    $cursor = $end;
}

$donutStyle = $totalDemandes > 0
    ? 'background:conic-gradient(' . implode(',', $gradientParts) . ');'
    : 'background:conic-gradient(#e8e6e1 0% 100%);';

$maxService = 1;

foreach ($services as $serviceRow) {
    $maxService = max($maxService, (int)($serviceRow['total'] ?? 0));
}

$maxRec = max(1, (int)($rec['total'] ?? 0));
?>

<style nonce="<?=e($GLOBALS['cspNonce'])?>">
.admin-dashboard {
    --dash-ink: #1d3043;
    --dash-muted: #718092;
    --dash-line: #e7ebef;
    --dash-paper: #fff;
    --dash-bg: #f5f7fa;
    --dash-teal: #26766f;

    color: var(--dash-ink);
    display: grid;
    gap: 22px;
}

.admin-dashboard * {
    box-sizing: border-box;
}

.admin-dashboard .dash-intro {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
}

.admin-dashboard .dash-kicker {
    margin: 0 0 7px;
    color: #9a744b;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.7px;
    text-transform: uppercase;
}

.admin-dashboard .dash-title {
    margin: 0;
    color: #20364a;
    font: 500 clamp(27px, 3vw, 38px)/1.15 Georgia, "Times New Roman", serif;
    letter-spacing: -.6px;
}

.admin-dashboard .dash-subtitle {
    margin: 8px 0 0;
    color: var(--dash-muted);
    font-size: 14px;
}

.admin-dashboard .dash-date {
    padding: 9px 13px;
    border: 1px solid var(--dash-line);
    border-radius: 9px;
    background: #fff;
    color: #627184;
    font-size: 12px;
}

.admin-dashboard .dash-hero {
    position: relative;
    overflow: hidden;
    padding: 26px 29px;
    border-radius: 15px;
    background: linear-gradient(110deg, #1d344a 0%, #294e60 62%, #2b746f 100%);
    color: #fff;
    box-shadow: 0 12px 28px #20364a18;
}

.admin-dashboard .dash-hero:after {
    content: "";
    position: absolute;
    width: 250px;
    height: 250px;
    border: 1px solid #ffffff20;
    border-radius: 50%;
    right: 7%;
    top: -145px;
    box-shadow: 0 0 0 28px #ffffff08, 0 0 0 58px #ffffff06;
}

.admin-dashboard .dash-hero h2 {
    position: relative;
    z-index: 1;
    margin: 0 0 8px;
    color: #fff;
    font: 500 clamp(24px, 2.8vw, 34px)/1.15 Georgia, "Times New Roman", serif;
}

.admin-dashboard .dash-hero p {
    position: relative;
    z-index: 1;
    max-width: 590px;
    margin: 0;
    color: #e0e9ed;
    font-size: 13px;
    line-height: 1.7;
}

.admin-dashboard .dash-kpis {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 13px;
}

.admin-dashboard .dash-kpi {
    position: relative;
    min-width: 0;
    padding: 17px 17px 15px;
    border: 1px solid var(--dash-line);
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 3px 12px #20364a07;
    transition: transform .2s, box-shadow .2s;
}

.admin-dashboard .dash-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    color: #718092;
    font-size: 11px;
    font-weight: 700;
}

.admin-dashboard .dash-kpi-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: #edf3f4;
    color: #2c6d70;
}

.admin-dashboard .dash-kpi-icon svg {
    width: 17px;
    height: 17px;
}

.admin-dashboard .dash-kpi strong {
    display: block;
    margin: 13px 0 5px;
    color: #20364a;
    font: 600 31px/1.1 Georgia, "Times New Roman", serif;
}

.admin-dashboard .dash-kpi small {
    color: #84909c;
    font-size: 11px;
}

.admin-dashboard .dash-kpi.kpi-wait .dash-kpi-icon {
    background: #fbf2e3;
    color: #a87527;
}

.admin-dashboard .dash-kpi.kpi-ok .dash-kpi-icon {
    background: #eaf4ef;
    color: #39866e;
}

.admin-dashboard .dash-kpi.kpi-no .dash-kpi-icon {
    background: #faeeec;
    color: #b65f55;
}

.admin-dashboard .dash-kpi.kpi-done .dash-kpi-icon {
    background: #edf2f8;
    color: #547b9d;
}

.admin-dashboard .dash-kpi-link {
    display: block;
    color: inherit;
    text-decoration: none;
    transition: transform .18s, box-shadow .18s;
}

.admin-dashboard .dash-kpi-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px #20364a12;
}

.admin-dashboard .dash-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}

.admin-dashboard .dash-section-head h2 {
    margin: 0;
    color: #20364a;
    font: 500 20px/1.25 Georgia, "Times New Roman", serif;
}

.admin-dashboard .dash-section-head p {
    margin: 5px 0 0;
    color: #8994a0;
    font-size: 11px;
}

.admin-dashboard .dash-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 16px;
}

.admin-dashboard .dash-card {
    min-width: 0;
    padding: 20px;
    border: 1px solid var(--dash-line);
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 3px 14px #20364a06;
    transition: box-shadow .2s, transform .2s;
}

.admin-dashboard .dash-card:hover {
    box-shadow: 0 9px 25px #20364a12;
}

.admin-dashboard .dash-donut-layout {
    display: flex;
    align-items: center;
    gap: 25px;
    min-height: 190px;
}

.admin-dashboard .dash-donut {
    position: relative;
    flex: 0 0 166px;
    width: 166px;
    height: 166px;
    border-radius: 50%;
    <?= $donutStyle ?>
}

.admin-dashboard .dash-donut:after {
    content: "";
    position: absolute;
    inset: 24px;
    border-radius: 50%;
    background: #fff;
}

.admin-dashboard .dash-donut-center {
    position: absolute;
    z-index: 1;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.admin-dashboard .dash-donut-center strong {
    font: 600 29px/1 Georgia, "Times New Roman", serif;
    color: #20364a;
}

.admin-dashboard .dash-donut-center span {
    margin-top: 5px;
    color: #8a96a2;
    font-size: 10px;
}

.admin-dashboard .dash-legend {
    display: grid;
    gap: 12px;
    flex: 1;
    min-width: 0;
}

.admin-dashboard .dash-legend-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    color: #657487;
    font-size: 12px;
}

.admin-dashboard .dash-legend-label {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}

.admin-dashboard .dash-dot {
    width: 9px;
    height: 9px;
    flex: none;
    border-radius: 3px;
}

.admin-dashboard .dash-legend-row strong {
    color: #263d51;
    font-size: 12px;
}

.admin-dashboard .dash-bars {
    display: grid;
    gap: 16px;
}

.admin-dashboard .dash-bar-row {
    display: grid;
    grid-template-columns: minmax(90px, 125px) minmax(50px, 1fr) 34px;
    align-items: center;
    gap: 10px;
}

.admin-dashboard .dash-bar-label {
    overflow: hidden;
    color: #687789;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-dashboard .dash-track {
    height: 9px;
    overflow: hidden;
    border-radius: 20px;
    background: #eef1f4;
}

.admin-dashboard .dash-fill {
    height: 100%;
    min-width: 0;
    border-radius: 20px;
    background: linear-gradient(90deg, #2c7772, #6ca69a);
}

.admin-dashboard .dash-bar-value {
    text-align: right;
    color: #263d51;
    font-size: 12px;
    font-weight: 700;
}

.admin-dashboard .dash-chart-note {
    margin: 17px 0 0;
    padding-top: 12px;
    border-top: 1px solid #eef1f4;
    color: #98a1ab;
    font-size: 10px;
}

.admin-dashboard .dash-service-list {
    display: grid;
    gap: 15px;
}

.admin-dashboard .dash-service-item {
    display: grid;
    gap: 7px;
}

.admin-dashboard .dash-service-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.admin-dashboard .dash-service-top a {
    overflow: hidden;
    color: #334b60;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-dashboard .dash-service-top a:hover {
    color: #26766f;
    text-decoration: underline;
}

.admin-dashboard .dash-service-top strong {
    color: #20364a;
    font-size: 12px;
}

.admin-dashboard .dash-service-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    color: #8994a0;
    font-size: 10px;
}

.admin-dashboard .dash-service-meta span:before {
    content: "";
    display: inline-block;
    width: 6px;
    height: 6px;
    margin: 0 5px 1px 0;
    border-radius: 2px;
    background: #d69a38;
}

.admin-dashboard .dash-service-meta span:nth-child(2):before {
    background: #39866e;
}

.admin-dashboard .dash-service-meta span:nth-child(3):before {
    background: #c66b61;
}

.admin-dashboard .dash-service-meta span:nth-child(4):before {
    background: #547b9d;
}

/* Nouveau graphique comparatif par service */

.admin-dashboard .dash-stacked-list {
    display: grid;
    gap: 19px;
}

.admin-dashboard .dash-stacked-item {
    display: grid;
    gap: 8px;
}

.admin-dashboard .dash-stacked-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.admin-dashboard .dash-stacked-heading strong {
    color: #263d51;
    font-size: 12px;
}

.admin-dashboard .dash-stacked-heading small {
    color: #84909c;
    font-size: 11px;
}

.admin-dashboard .dash-stacked-track {
    display: flex;
    width: 100%;
    height: 13px;
    overflow: hidden;
    border-radius: 20px;
    background: #eef1f4;
}

.admin-dashboard .dash-stacked-segment {
    height: 100%;
    min-width: 0;
    transition: width .35s ease;
}

.admin-dashboard .dash-stacked-segment:first-child {
    border-radius: 20px 0 0 20px;
}

.admin-dashboard .dash-stacked-segment:last-child {
    border-radius: 0 20px 20px 0;
}

.admin-dashboard .dash-stacked-values {
    display: flex;
    flex-wrap: wrap;
    gap: 7px 14px;
    color: #8994a0;
    font-size: 10px;
}

.admin-dashboard .dash-stacked-values b {
    color: #536477;
    font-weight: 700;
}

.admin-dashboard .dash-chart-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    margin-top: 17px;
    padding-top: 13px;
    border-top: 1px solid #edf0f3;
}

.admin-dashboard .dash-chart-legend span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #718092;
    font-size: 11px;
}

.admin-dashboard .dash-table-wrap {
    overflow-x: auto;
}

.admin-dashboard .dash-table-wrap table {
    width: 100%;
    border-collapse: collapse;
}

.admin-dashboard .dash-table-wrap th {
    background: #f6f8fa;
    color: #778493;
    font-size: 10px;
    letter-spacing: .4px;
    text-transform: uppercase;
}

.admin-dashboard .dash-table-wrap th,
.admin-dashboard .dash-table-wrap td {
    padding: 12px 13px;
    border-bottom: 1px solid #edf0f3;
    white-space: nowrap;
}

.admin-dashboard .dash-table-wrap td {
    color: #536477;
    font-size: 12px;
}

.admin-dashboard .dash-table-wrap tbody tr:last-child td {
    border-bottom: 0;
}

.admin-dashboard .dash-table-wrap tbody tr:hover {
    background: #fafbfd;
}

.admin-dashboard .dash-empty {
    padding: 24px;
    text-align: center;
    color: #8a96a2;
    font-size: 12px;
}

.admin-dashboard .dash-secondary-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.admin-dashboard .dash-secondary {
    padding: 14px 16px;
    border: 1px solid var(--dash-line);
    border-radius: 11px;
    background: #fff;
    transition: transform .2s, box-shadow .2s;
}

.admin-dashboard .dash-secondary span {
    display: block;
    color: #84909c;
    font-size: 11px;
}

.admin-dashboard .dash-secondary strong {
    display: block;
    margin-top: 6px;
    color: #263d51;
    font: 600 24px/1.1 Georgia, "Times New Roman", serif;
}

.admin-dashboard .dash-link {
    color: #315d6b;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
}

.admin-dashboard .dash-link:hover {
    text-decoration: underline;
}

.admin-dashboard .table-card {
    margin-top: 0;
}

.admin-dashboard .table-card .table-heading {
    padding: 17px 20px;
}

@media(max-width:1150px) {
    .admin-dashboard .dash-kpis {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media(max-width:900px) {
    .admin-dashboard .dash-grid {
        grid-template-columns: 1fr;
    }

    .admin-dashboard .dash-secondary-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width:620px) {
    .admin-dashboard {
        gap: 15px;
    }

    .admin-dashboard .dash-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .admin-dashboard .dash-kpi {
        padding: 13px;
    }

    .admin-dashboard .dash-kpi strong {
        font-size: 27px;
    }

    .admin-dashboard .dash-card {
        padding: 15px;
    }

    .admin-dashboard .dash-donut-layout {
        flex-direction: column;
        align-items: center;
    }

    .admin-dashboard .dash-legend {
        width: 100%;
    }

    .admin-dashboard .dash-bar-row {
        grid-template-columns: 88px minmax(35px, 1fr) 28px;
        gap: 7px;
    }

    .admin-dashboard .dash-secondary-kpis {
        gap: 8px;
    }

    .admin-dashboard .dash-hero {
        padding: 21px;
    }

    .admin-dashboard .dash-intro {
        align-items: flex-start;
    }
}
</style>

<div class="admin-dashboard">

    <section class="dash-intro">
        <div>
            <p class="dash-kicker">Espace de pilotage · ENSA Services</p>
            <!-- Titre principal déjà affiché par workspace.php -->
            <p class="dash-subtitle">Une vue claire et synthétique de l'activité de vos services.</p>
        </div>

        <div class="dash-date">
            <?=e(date('d/m/Y'))?> <span aria-hidden="true">·</span> Vue générale
        </div>
    </section>

    <section class="dash-hero">
        <h2>Bienvenue dans votre administration.</h2>
        <p>
            Suivez les demandes, les réclamations et l'activité des équipes
            depuis un espace de supervision centralisé.
        </p>
    </section>

    <section class="dash-kpis" aria-label="Indicateurs des demandes">
        <?php
        $kpis = [
            ['total', 'Demandes au total', 'Tous statuts', 'file', ''],
            ['en_attente', 'En attente', 'À examiner', 'clock', 'EN_ATTENTE'],
            ['acceptees', 'Acceptées', 'Décisions favorables', 'check', 'ACCEPTEE'],
            ['refusees', 'Refusées', 'Décisions défavorables', 'shield', 'REFUSEE'],
            ['traitees', 'Traitées', 'Dossiers finalisés', 'file', 'TRAITEE'],
        ];

        foreach ($kpis as $i => $k):
            $classes = ['', 'kpi-wait', 'kpi-ok', 'kpi-no', 'kpi-done'];
            $href = U::link('admin-demandes', ['statut' => $k[4]]);
        ?>
            <a class="dash-kpi dash-kpi-link <?=e($classes[$i])?>" href="<?=e($href)?>">
                <span class="dash-kpi-top">
                    <span><?=e($k[1])?></span>
                    <span class="dash-kpi-icon"><?=icon($k[3])?></span>
                </span>

                <strong><?=e((int)($totals[$k[0]] ?? 0))?></strong>

                <small><?=e($k[2])?> · Voir les dossiers</small>
            </a>
        <?php endforeach; ?>
    </section>

    <section class="dash-secondary-kpis" aria-label="Autres indicateurs">

        <a class="dash-secondary dash-kpi-link" href="<?=e(U::link('admin-reclamations'))?>">
            <span>Réclamations</span>
            <strong><?=e((int)($rec['total'] ?? 0))?></strong>
        </a>

        <a class="dash-secondary dash-kpi-link" href="<?=e(U::link('admin-reclamations', ['statut' => 'EN_ATTENTE']))?>">
            <span>Réclamations à traiter</span>
            <strong><?=e((int)($rec['EN_ATTENTE'] ?? 0))?></strong>
        </a>

        <a class="dash-secondary dash-kpi-link" href="<?=e(url('admin-comptes'))?>">
            <span>Agents actifs</span>
            <strong><?=e((int)($agents['actifs'] ?? 0))?></strong>
        </a>

        <div class="dash-secondary">
            <span>E-mails en échec</span>
            <strong><?=e((int)($notifs['ECHEC'] ?? 0))?></strong>
        </div>

    </section>

    <section class="dash-grid">

        <article class="dash-card">
            <div class="dash-section-head">
                <div>
                    <h2>Répartition des demandes</h2>
                    <p>Part de chaque statut dans le volume global</p>
                </div>
            </div>

            <div class="dash-donut-layout">

                <div class="dash-donut"
                     role="img"
                     aria-label="Répartition des demandes par statut">

                    <div class="dash-donut-center">
                        <strong><?=e($totalDemandes)?></strong>
                        <span>DEMANDES</span>
                    </div>
                </div>

                <div class="dash-legend">
                    <?php foreach ($demandeParts as $part):
                        $value = (int)($totals[$part['key']] ?? 0);
                        $pct = $totalDemandes > 0
                            ? round($value / $totalDemandes * 100)
                            : 0;
                    ?>
                        <div class="dash-legend-row">
                            <span class="dash-legend-label">
                                <i class="dash-dot" style="background:<?=e($part['color'])?>"></i>
                                <?=e($part['label'])?>
                            </span>

                            <strong>
                                <?=e($value)?>
                                <small style="color:#98a1ab;font-weight:500">
                                    (<?=e($pct)?>%)
                                </small>
                            </strong>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </article>

        <article class="dash-card">
            <div class="dash-section-head">
                <div>
                    <h2>Suivi des réclamations</h2>
                    <p>État de traitement des réclamations enregistrées</p>
                </div>
            </div>

            <div class="dash-bars">
                <?php foreach ([
                    ['EN_ATTENTE', 'En attente', '#d69a38'],
                    ['EN_COURS', 'En cours', '#547b9d'],
                    ['TRAITEE', 'Traitées', '#39866e']
                ] as $b):
                    $v = (int)($rec[$b[0]] ?? 0);
                    $w = min(100, $v / $maxRec * 100);
                ?>
                    <div class="dash-bar-row">
                        <span class="dash-bar-label"><?=e($b[1])?></span>

                        <div class="dash-track">
                            <div class="dash-fill"
                                 style="width:<?=e(number_format($w, 2, '.', ''))?>%;background:<?=e($b[2])?>">
                            </div>
                        </div>

                        <strong class="dash-bar-value"><?=e($v)?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="dash-chart-note">
                Total : <?=e((int)($rec['total'] ?? 0))?> réclamation(s)
            </p>
        </article>

    </section>

    <section class="dash-card">
        <div class="dash-section-head">
            <div>
                <h2>Activité par service</h2>
                <p>Comparaison du volume des demandes par service</p>
            </div>

            <a class="dash-link" href="<?=e(U::link('admin-demandes'))?>">
                Toutes les demandes →
            </a>
        </div>

        <?php if (!$services): ?>
            <div class="dash-empty">Aucun service à afficher pour le moment.</div>
        <?php else: ?>
            <div class="dash-service-list">
                <?php foreach ($services as $r):
                    $serviceTotal = max(0, (int)($r['total'] ?? 0));
                    $serviceWidth = min(100, $serviceTotal / $maxService * 100);
                ?>
                    <div class="dash-service-item">
                        <div class="dash-service-top">
                            <a href="<?=e(U::link('admin-demandes', ['service' => $r['id_service']]))?>">
                                <?=e($r['nom'])?>
                            </a>

                            <strong><?=e($serviceTotal)?> demande(s)</strong>
                        </div>

                        <div class="dash-track">
                            <div class="dash-fill"
                                 style="width:<?=e(number_format($serviceWidth, 2, '.', ''))?>%">
                            </div>
                        </div>

                        <div class="dash-service-meta">
                            <span><?=e((int)($r['en_attente'] ?? 0))?> en attente</span>
                            <span><?=e((int)($r['acceptees'] ?? 0))?> acceptées</span>
                            <span><?=e((int)($r['refusees'] ?? 0))?> refusées</span>
                            <span><?=e((int)($r['traitees'] ?? 0))?> traitées</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- NOUVEAU GRAPHIQUE : STATUTS PAR SERVICE -->

    <section class="dash-card">
        <div class="dash-section-head">
            <div>
                <h2>Répartition des demandes par service</h2>
                <p>Comparaison des statuts de traitement dans chaque service</p>
            </div>
        </div>

        <?php if (!$services): ?>
            <div class="dash-empty">Aucune donnée disponible pour le moment.</div>
        <?php else: ?>

            <div class="dash-stacked-list">

                <?php foreach ($services as $r):
                    $attente = max(0, (int)($r['en_attente'] ?? 0));
                    $acceptees = max(0, (int)($r['acceptees'] ?? 0));
                    $refusees = max(0, (int)($r['refusees'] ?? 0));
                    $traitees = max(0, (int)($r['traitees'] ?? 0));

                    $sommeStatuts = $attente + $acceptees + $refusees + $traitees;
                    $base = max(1, $sommeStatuts);

                    $pAttente = $attente / $base * 100;
                    $pAcceptees = $acceptees / $base * 100;
                    $pRefusees = $refusees / $base * 100;
                    $pTraitees = $traitees / $base * 100;
                ?>

                    <div class="dash-stacked-item">

                        <div class="dash-stacked-heading">
                            <strong><?=e($r['nom'])?></strong>
                            <small><?=e((int)($r['total'] ?? 0))?> demande(s)</small>
                        </div>

                        <div class="dash-stacked-track"
                             role="img"
                             aria-label="<?=e($r['nom'])?> : <?=e($attente)?> en attente, <?=e($acceptees)?> acceptées, <?=e($refusees)?> refusées et <?=e($traitees)?> traitées">

                            <div class="dash-stacked-segment"
                                 style="width:<?=e(number_format($pAttente, 2, '.', ''))?>%;background:#d69a38">
                            </div>

                            <div class="dash-stacked-segment"
                                 style="width:<?=e(number_format($pAcceptees, 2, '.', ''))?>%;background:#39866e">
                            </div>

                            <div class="dash-stacked-segment"
                                 style="width:<?=e(number_format($pRefusees, 2, '.', ''))?>%;background:#c66b61">
                            </div>

                            <div class="dash-stacked-segment"
                                 style="width:<?=e(number_format($pTraitees, 2, '.', ''))?>%;background:#547b9d">
                            </div>

                        </div>

                        <div class="dash-stacked-values">
                            <span>En attente : <b><?=e($attente)?></b></span>
                            <span>Acceptées : <b><?=e($acceptees)?></b></span>
                            <span>Refusées : <b><?=e($refusees)?></b></span>
                            <span>Traitées : <b><?=e($traitees)?></b></span>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="dash-chart-legend">
                <span><i class="dash-dot" style="background:#d69a38"></i>En attente</span>
                <span><i class="dash-dot" style="background:#39866e"></i>Acceptées</span>
                <span><i class="dash-dot" style="background:#c66b61"></i>Refusées</span>
                <span><i class="dash-dot" style="background:#547b9d"></i>Traitées</span>
            </div>

        <?php endif; ?>
    </section>

    <section class="dash-card">
        <div class="dash-section-head">
            <div>
                <h2>Vue détaillée par service</h2>
                <p>Effectifs, demandes et réclamations ouvertes</p>
            </div>
        </div>

        <div class="dash-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Agents actifs</th>
                        <th>Demandes</th>
                        <th>En attente</th>
                        <th>Acceptées</th>
                        <th>Refusées</th>
                        <th>Traitées</th>
                        <th>Réclamations ouvertes</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($services as $r): ?>
                        <tr>
                            <td>
                                <a class="mini-btn" href="<?=e(U::link('admin-demandes', ['service' => $r['id_service']]))?>">
                                    <?=e($r['nom'])?>
                                </a>
                            </td>

                            <td>
                                <?=e((int)($r['actifs'] ?? 0))?>

                                <?php if (!empty($r['inactifs'])): ?>
                                    <small class="cell-sub">
                                        <?=e((int)$r['inactifs'])?> désactivé(s)
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td><?=e((int)($r['total'] ?? 0))?></td>
                            <td><?=e((int)($r['en_attente'] ?? 0))?></td>
                            <td><?=e((int)($r['acceptees'] ?? 0))?></td>
                            <td><?=e((int)($r['refusees'] ?? 0))?></td>
                            <td><?=e((int)($r['traitees'] ?? 0))?></td>

                            <td>
                                <?=e((int)($r['ouvertes'] ?? 0))?> /
                                <?=e((int)($r['reclamations'] ?? 0))?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="table-card">
        <div class="table-heading">
            <h2>Dernières activités</h2>
            <a class="mini-btn" href="<?=e(url('admin-activites'))?>">
                Tout l'historique
            </a>
        </div>

        <?php if (!$recent): ?>
            <div class="empty">
                <?=icon('clock')?>
                <h3>Aucune activité</h3>
                <p>Les actions des comptes internes apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Compte</th>
                            <th>Action</th>
                            <th>Objet</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><?=e(U::date($r['date_action']))?></td>
                                <td><?=e(U::compte($r['login']))?></td>
                                <td><?=e(U::action($r['action_code']))?></td>
                                <td><?=e(U::objet($r['objet_type'], $r['objet_id']))?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="table-card">
        <div class="table-heading">
            <h2>Dernières notifications</h2>
            <span class="pill neutral">E-mails aux étudiants</span>
        </div>

        <?php if (!$dernieresNotifs): ?>
            <div class="empty">
                <?=icon('chat')?>
                <h3>Aucune notification</h3>
                <p>Les e-mails envoyés aux étudiants apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Catégorie</th>
                            <th>Élément</th>
                            <th>Destinataire</th>
                            <th>Envoi</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($dernieresNotifs as $n): ?>
                            <tr>
                                <td><?=e(U::categorie($n['categorie']))?></td>

                                <td>
                                    <?php if ($n['id_demande']): ?>
                                        <a class="mini-btn" href="<?=e(U::link('admin-demande', ['id' => $n['id_demande']]))?>">
                                            <?=e(U::ref('DEM', $n['id_demande']))?>
                                        </a>
                                    <?php else: ?>
                                        <a class="mini-btn" href="<?=e(U::link('admin-reclamation', ['id' => $n['id_reclamation']]))?>">
                                            <?=e(U::ref('REC', $n['id_reclamation']))?>
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <td><?=e(U::mask($n['destinataire']))?></td>
                                <td><?=U::pill($n['statut_envoi'])?></td>
                                <td><?=e(U::date($n['date_envoi']))?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</div>
