<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_role(['responsable']);

$valide = fn (string $v, string $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $def;
$du = $valide($_GET['du'] ?? '', date('Y-m-01'));
$au = $valide($_GET['au'] ?? '', date('Y-m-d'));
if ($au < $du) {
    [$du, $au] = [$au, $du];
}

/* ---------- Export CSV des réservations de la période ---------- */
if (isset($_GET['export'])) {
    $lignes = getReservations(['du' => $du, 'au' => $au], 0, 0, 'r.date_arrivee ASC');
    $neutre = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v; // anti injection de formule
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reservations_' . $du . '_' . $au . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Référence', 'Client', 'Chambre', 'Type', 'Arrivée', 'Départ', 'Nuits', 'Voyageurs', 'Statut', 'Montant', 'Payé', 'Solde'], ';');
    foreach ($lignes as $r) {
        fputcsv($out, [
            $r['reference'], $neutre($r['prenom'] . ' ' . $r['nom']), $r['numero'], $r['type'], $r['date_arrivee'], $r['date_depart'],
            nombre_nuits($r['date_arrivee'], $r['date_depart']), $r['nb_voyageurs'], STATUTS_RESERVATION[$r['statut']],
            number_format((float) $r['montant_total'], 2, ',', ''), number_format((float) $r['paye'], 2, ',', ''), number_format(soldeReservation($r), 2, ',', ''),
        ], ';');
    }
    fclose($out);
    exit;
}

$pdo = db();
$un = function (string $sql, array $p) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); };
$encaisse   = totalPaiements(['du' => $du, 'au' => $au]);
$nbResa     = (int) $un("SELECT COUNT(*) FROM reservations WHERE statut <> 'annulee' AND date_arrivee BETWEEN ? AND ?", [$du, $au]);
$nbAnnul    = (int) $un("SELECT COUNT(*) FROM reservations WHERE statut = 'annulee' AND date_arrivee BETWEEN ? AND ?", [$du, $au]);
$nuits      = (int) $un("SELECT COALESCE(SUM(DATEDIFF(date_depart, date_arrivee)),0) FROM reservations WHERE statut <> 'annulee' AND date_arrivee BETWEEN ? AND ?", [$du, $au]);
$reserve    = (float) $un("SELECT COALESCE(SUM(montant_total),0) FROM reservations WHERE statut <> 'annulee' AND date_arrivee BETWEEN ? AND ?", [$du, $au]);
$panier     = $nbResa > 0 ? $reserve / $nbResa : 0;
$types      = repartitionParType($du, $au);
$parMode    = [];
foreach (MODES_PAIEMENT as $k => $l) {
    $parMode[$l] = totalPaiements(['du' => $du, 'au' => $au, 'methode' => $k]);
}
$maxMode = max(1, max($parMode));

$pageTitle = 'Rapports & finances';
$active = 'rapports';
require __DIR__ . '/../includes/header.php';
echo entete_page('Direction', 'Rapports & finances', 'Analysez l’activité sur la période de votre choix.',
    '<a href="?' . e(http_build_query(['du' => $du, 'au' => $au, 'export' => 1])) . '" class="btn btn-gold" data-no-transition data-no-loading>' . icon('download') . ' Exporter en CSV</a>');
?>

<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <div class="field inline-label"><label for="du">Du</label><input type="date" id="du" name="du" value="<?= e($du) ?>"></div>
        <div class="field inline-label"><label for="au">au</label><input type="date" id="au" name="au" value="<?= e($au) ?>"></div>
        <button class="btn btn-primary btn-sm" type="submit">Appliquer</button>
        <a href="?du=<?= date('Y-m-01') ?>&au=<?= date('Y-m-d') ?>" class="btn btn-ghost btn-sm">Ce mois</a>
        <a href="?du=<?= date('Y-01-01') ?>&au=<?= date('Y-m-d') ?>" class="btn btn-ghost btn-sm">Cette année</a>
    </form>
</section>

<div class="dashboard-stats" data-reveal-group="80">
    <?= carte_stat('Encaissé', $encaisse, 'Paiements sur la période (' . DEVISE . ')', 'card', ['decimals' => 2, 'ton' => 'is-gold']) ?>
    <?= carte_stat('Chiffre d’affaires réservé', $reserve, 'Séjours débutant sur la période', 'trending', ['decimals' => 2]) ?>
    <?= carte_stat('Réservations', $nbResa, $nbAnnul . ' annulée(s)', 'calendar') ?>
    <?= carte_stat('Nuitées vendues', $nuits, 'Panier moyen : ' . prix($panier), 'bed') ?>
</div>

<div class="grid-2">
    <section class="panel" data-reveal>
        <div class="panel-head"><h2><?= icon('bed') ?> Par type de chambre</h2></div>
        <div class="table-wrapper"><table class="data-table responsive">
            <thead><tr><th>Type</th><th>Réservations</th><th>Nuitées</th><th>Montant</th></tr></thead>
            <tbody>
            <?php foreach ($types as $t): ?>
                <tr><td data-label="Type"><?= e($t['type']) ?></td><td data-label="Réservations"><?= (int) $t['nb'] ?></td><td data-label="Nuitées"><?= (int) $t['nuits'] ?></td><td data-label="Montant"><strong><?= e(prix($t['montant'])) ?></strong></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="panel" data-reveal data-delay="100">
        <div class="panel-head"><h2><?= icon('card') ?> Par mode de paiement</h2></div>
        <div class="hbar-list" data-chart>
            <?php $i = 0; foreach ($parMode as $libelle => $montant): ?>
                <div class="hbar">
                    <div class="hbar-head"><span><?= e($libelle) ?></span><strong><?= e(prix($montant)) ?></strong></div>
                    <div class="hbar-track"><div class="hbar-fill" style="--w:<?= round($montant / $maxMode * 100) ?>%; --i:<?= $i++ ?>"></div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
