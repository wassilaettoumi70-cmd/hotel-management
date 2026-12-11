<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = exiger_role(['responsable']);

$s = statsTableauDeBord();
$mois = encaissementsParMois(6);
$maxMois = max(1, max(array_column($mois, 'total')));
$types = repartitionParType();
$maxType = max(1, max(array_map(fn ($t) => (float) $t['montant'], $types) ?: [1]));
$top = meilleursClients(5);
$tauxAnnulation = $s['total_reservations'] > 0 ? round($s['annulees'] / $s['total_reservations'] * 100) : 0;
$equipe = count(array_filter(getPersonnel(), fn ($p) => (int) $p['actif'] === 1));

$pageTitle = 'Vue d’ensemble';
$active = 'direction';
require __DIR__ . '/../includes/header.php';
echo entete_page('Espace responsable', 'Vue d’ensemble', 'Bonjour ' . $u['prenom'] . ', voici la performance de l’hôtel.',
    '<a href="rapports.php" class="btn btn-primary">' . icon('briefcase') . ' Rapports détaillés</a>');
?>

<div class="dashboard-stats" data-reveal-group="80">
    <?= carte_stat('Encaissé ce mois', $s['encaisse_mois'], 'Chiffre d’affaires encaissé (' . DEVISE . ')', 'card', ['decimals' => 2, 'ton' => 'is-gold']) ?>
    <?= carte_stat('Taux d’occupation', $s['occupation'], $s['en_sejour'] . ' / ' . $s['chambres_dispo'] . ' chambres', 'trending', ['suffix' => ' %']) ?>
    <?= carte_stat('Réservations', $s['total_reservations'], $s['en_attente'] . ' en attente', 'calendar') ?>
    <?= carte_stat('Taux d’annulation', $tauxAnnulation, $s['annulees'] . ' annulation(s)', 'x-circle', ['suffix' => ' %', 'ton' => $tauxAnnulation > 25 ? 'is-warning' : '']) ?>
</div>

<div class="grid-2 wide-left">
    <section class="panel" data-reveal>
        <div class="panel-head"><h2><?= icon('trending') ?> Encaissements des 6 derniers mois</h2></div>
        <div class="bar-chart" data-chart role="img" aria-label="Encaissements mensuels">
            <?php foreach ($mois as $i => $m): $h = $m['total'] > 0 ? max(4, round($m['total'] / $maxMois * 100)) : 2; ?>
                <div class="bar-col">
                    <span class="bar-value"><?= $m['total'] > 0 ? e(number_format($m['total'], 0, ',', ' ')) : '0' ?></span>
                    <div class="bar-track"><div class="bar" style="--h:<?= $h ?>%; --i:<?= $i ?>"></div></div>
                    <span class="bar-label"><?= e($m['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="chart-note">Montants en <?= e(DEVISE) ?> (paiements enregistrés).</p>
    </section>

    <section class="panel" data-reveal data-delay="100">
        <div class="panel-head"><h2><?= icon('bed') ?> Revenus par type de chambre</h2></div>
        <div class="hbar-list" data-chart>
            <?php foreach ($types as $i => $t): $w = round((float) $t['montant'] / $maxType * 100); ?>
                <div class="hbar">
                    <div class="hbar-head"><span><?= e($t['type']) ?></span><strong><?= e(prix($t['montant'])) ?></strong></div>
                    <div class="hbar-track"><div class="hbar-fill" style="--w:<?= $w ?>%; --i:<?= $i ?>"></div></div>
                    <small><?= pluriel((int) $t['nb'], 'réservation') ?> · <?= pluriel((int) $t['nuits'], 'nuit') ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<div class="grid-2">
    <section class="panel" data-reveal>
        <div class="panel-head"><h2><?= icon('star') ?> Meilleurs clients</h2></div>
        <?php if (!$top): ?><p class="panel-empty">Pas encore de données.</p>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($top as $c): ?>
                    <li><span class="avatar sm"><?= e(initiales($c['prenom'], $c['nom'])) ?></span>
                        <div><strong><?= e($c['prenom'] . ' ' . $c['nom']) ?></strong><small><?= pluriel((int) $c['nb'], 'séjour') ?></small></div>
                        <strong><?= e(prix($c['montant'])) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel" data-reveal data-delay="100">
        <div class="panel-head"><h2><?= icon('shield') ?> Aperçu opérationnel</h2></div>
        <dl class="info-grid">
            <div><dt>Arrivées du jour</dt><dd><?= (int) $s['arrivees_jour'] ?></dd></div>
            <div><dt>Départs du jour</dt><dd><?= (int) $s['departs_jour'] ?></dd></div>
            <div><dt>Reste à encaisser</dt><dd><?= e(prix($s['a_encaisser'])) ?></dd></div>
            <div><dt>Chambres hors service</dt><dd><?= (int) $s['chambres_indispo'] ?></dd></div>
            <div><dt>Clients</dt><dd><?= (int) $s['total_clients'] ?></dd></div>
            <div><dt>Équipe active</dt><dd><?= $equipe ?> membre(s)</dd></div>
        </dl>
        <div class="panel-links"><a href="employes.php" class="link-arrow">Gérer l’équipe <?= icon('arrow-right') ?></a><a href="../receptionniste/index.php" class="link-arrow">Tableau opérationnel <?= icon('arrow-right') ?></a></div>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
