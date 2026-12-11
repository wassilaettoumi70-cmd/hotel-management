<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = exiger_personnel();

$s = statsTableauDeBord();
$aujourdhui = date('Y-m-d');
$arrivees = getReservations(['arrive_le' => $aujourdhui, 'statut' => ['en_attente', 'confirmee']], 8, 0, 'r.created_at ASC');
$departs  = getReservations(['part_le' => $aujourdhui, 'statut' => ['arrivee']], 8, 0, 'r.created_at ASC');
$recentes = getReservations([], 6);

$pageTitle = 'Tableau de bord';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';

echo entete_page('Espace ' . ($u['role'] === 'responsable' ? 'responsable' : 'réceptionniste'), 'Tableau de bord',
    'Bonjour ' . $u['prenom'] . ', voici l’activité de l’hôtel aujourd’hui.',
    '<a href="reservations.php?ajouter=1" class="btn btn-primary">' . icon('plus') . ' Nouvelle réservation</a>');
?>

<div class="dashboard-stats" data-reveal-group="80">
    <?= carte_stat('Taux d’occupation', $s['occupation'], $s['en_sejour'] . ' chambre(s) occupée(s)', 'trending', ['suffix' => ' %']) ?>
    <?= carte_stat('Arrivées du jour', $s['arrivees_jour'], 'À accueillir aujourd’hui', 'login') ?>
    <?= carte_stat('Départs du jour', $s['departs_jour'], 'À enregistrer aujourd’hui', 'logout') ?>
    <?= carte_stat('Encaissé aujourd’hui', $s['encaisse_jour'], 'Paiements du jour (' . DEVISE . ')', 'card', ['decimals' => 2, 'ton' => 'is-gold']) ?>
</div>

<div class="dashboard-stats small" data-reveal-group="80">
    <?= carte_stat('Chambres', $s['total_chambres'], $s['chambres_dispo'] . ' réservables · ' . $s['chambres_indispo'] . ' hors service', 'bed') ?>
    <?= carte_stat('En attente de confirmation', $s['en_attente'], 'Réservations à traiter', 'clock', ['ton' => $s['en_attente'] ? 'is-warning' : '']) ?>
    <?= carte_stat('Clients', $s['total_clients'], 'Clients enregistrés', 'users') ?>
    <?= carte_stat('Reste à encaisser', $s['a_encaisser'], 'Soldes des réservations (' . DEVISE . ')', 'alert', ['decimals' => 2]) ?>
</div>

<div class="grid-2">
    <section class="panel" data-reveal>
        <div class="panel-head"><h2><?= icon('login') ?> Arrivées du jour</h2><a href="arrivees-departs.php" class="link-arrow">Tout voir <?= icon('arrow-right') ?></a></div>
        <?php if (!$arrivees): ?>
            <p class="panel-empty">Aucune arrivée prévue aujourd’hui.</p>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($arrivees as $r): ?>
                    <li>
                        <span class="avatar sm"><?= e(initiales($r['prenom'], $r['nom'])) ?></span>
                        <div><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong><small>Chambre <?= e($r['numero']) ?> · <?= e($r['type']) ?> · <?= pluriel(nombre_nuits($r['date_arrivee'], $r['date_depart']), 'nuit') ?></small></div>
                        <?= badge_statut($r['statut']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel" data-reveal data-delay="100">
        <div class="panel-head"><h2><?= icon('logout') ?> Départs du jour</h2><a href="arrivees-departs.php#departs" class="link-arrow">Tout voir <?= icon('arrow-right') ?></a></div>
        <?php if (!$departs): ?>
            <p class="panel-empty">Aucun départ prévu aujourd’hui.</p>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($departs as $r): ?>
                    <li>
                        <span class="avatar sm"><?= e(initiales($r['prenom'], $r['nom'])) ?></span>
                        <div><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong><small>Chambre <?= e($r['numero']) ?> · solde <?= e(prix(soldeReservation($r))) ?></small></div>
                        <?= badge_statut($r['statut']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="panel" data-reveal>
    <div class="panel-head"><h2><?= icon('calendar') ?> Dernières réservations</h2><a href="reservations.php" class="link-arrow">Toutes les réservations <?= icon('arrow-right') ?></a></div>
    <?php if (!$recentes): ?>
        <p class="panel-empty">Aucune réservation enregistrée pour le moment.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="data-table responsive">
                <thead><tr><th>Référence</th><th>Client</th><th>Chambre</th><th>Séjour</th><th>Total</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($recentes as $r): ?>
                    <tr>
                        <td data-label="Référence"><a class="cell-link" href="reservations.php?voir=<?= (int) $r['id'] ?>"><?= e($r['reference']) ?></a></td>
                        <td data-label="Client"><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
                        <td data-label="Chambre"><?= e($r['numero']) ?> · <?= e($r['type']) ?></td>
                        <td data-label="Séjour"><?= e(date_fr($r['date_arrivee'], false)) ?> → <?= e(date_fr($r['date_depart'])) ?></td>
                        <td data-label="Total"><?= e(prix($r['montant_total'])) ?></td>
                        <td data-label="Statut"><?= badge_statut($r['statut']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
