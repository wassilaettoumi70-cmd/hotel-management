<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

$aujourdhui = date('Y-m-d');
$retour = url('receptionniste/arrivees-departs.php');

$arrivees = getReservations(['statut' => ['en_attente', 'confirmee'], 'au' => $aujourdhui], 0, 0, 'r.date_arrivee ASC');
$arrivees = array_filter($arrivees, fn ($r) => $r['date_depart'] > $aujourdhui);   // séjours non expirés
$departs  = getReservations(['statut' => ['arrivee']], 0, 0, 'r.date_depart ASC');
$prochaines = getReservations(['statut' => ['en_attente', 'confirmee'], 'du' => date('Y-m-d', strtotime('+1 day')), 'au' => date('Y-m-d', strtotime('+7 days'))], 0, 0, 'r.date_arrivee ASC');
$departsJour = count(array_filter($departs, fn ($r) => $r['date_depart'] <= $aujourdhui));

$pageTitle = 'Arrivées et départs';
$active = 'mouvements';
require __DIR__ . '/../includes/header.php';
echo entete_page('Réception', 'Arrivées et départs', 'Accueillez les clients et clôturez les séjours.');

$ligne = function (array $r) use ($retour) { ob_start(); $solde = soldeReservation($r); ?>
    <li class="mouvement">
        <span class="avatar"><?= e(initiales($r['prenom'], $r['nom'])) ?></span>
        <div class="mouvement-info">
            <strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong>
            <small>Chambre <?= e($r['numero']) ?> · <?= e($r['type']) ?> · <?= e(date_fr($r['date_arrivee'], false)) ?> → <?= e(date_fr($r['date_depart'], false)) ?> · <?= pluriel((int) $r['nb_voyageurs'], 'pers.', 'pers.') ?></small>
            <small class="<?= $solde > 0 ? 'text-warning' : 'text-success' ?>"><?= $solde > 0 ? 'Solde à régler : ' . e(prix($solde)) : 'Séjour entièrement réglé' ?></small>
        </div>
        <div class="row-actions">
            <?= badge_statut($r['statut']) ?>
            <a href="reservations.php?voir=<?= (int) $r['id'] ?>" class="btn btn-sm" aria-label="Détail"><?= icon('eye') ?></a>
            <?php if ($r['statut'] === 'en_attente'): echo form_statut($r, 'confirmee', 'Confirmer', 'btn-soft-success', 'check', $retour); endif; ?>
            <?php if ($r['statut'] === 'confirmee'): echo form_statut($r, 'arrivee', 'Enregistrer l’arrivée', 'btn-primary', 'login', $retour); endif; ?>
            <?php if ($r['statut'] === 'arrivee'): echo actions_reservation($r, $retour); endif; ?>
        </div>
    </li>
<?php return ob_get_clean(); };
?>

<div class="tabs" data-tabs data-reveal>
    <div class="tab-list" role="tablist">
        <button type="button" class="tab is-active" data-tab="arrivees" role="tab">Arrivées <span class="count"><?= count($arrivees) ?></span></button>
        <button type="button" class="tab" data-tab="departs" role="tab">En séjour / départs <span class="count"><?= count($departs) ?></span></button>
        <button type="button" class="tab" data-tab="prochaines" role="tab">7 prochains jours <span class="count"><?= count($prochaines) ?></span></button>
        <span class="tab-indicator"></span>
    </div>

    <section class="panel tab-panel" data-panel="arrivees" role="tabpanel">
        <div class="panel-head"><h2><?= icon('login') ?> Arrivées à accueillir</h2></div>
        <?php if (!$arrivees): ?><p class="panel-empty">Aucune arrivée à traiter aujourd’hui.</p>
        <?php else: ?><ul class="mouvement-list"><?php foreach ($arrivees as $r) echo $ligne($r); ?></ul><?php endif; ?>
    </section>

    <section class="panel tab-panel" data-panel="departs" role="tabpanel" hidden>
        <div class="panel-head"><h2><?= icon('logout') ?> Clients en séjour</h2><span class="badge badge-gold"><?= $departsJour ?> départ(s) aujourd’hui ou en retard</span></div>
        <?php if (!$departs): ?><p class="panel-empty">Aucun client en séjour actuellement.</p>
        <?php else: ?><ul class="mouvement-list"><?php foreach ($departs as $r) echo $ligne($r); ?></ul><?php endif; ?>
    </section>

    <section class="panel tab-panel" data-panel="prochaines" role="tabpanel" hidden>
        <div class="panel-head"><h2><?= icon('calendar') ?> Arrivées des 7 prochains jours</h2></div>
        <?php if (!$prochaines): ?><p class="panel-empty">Aucune arrivée prévue cette semaine.</p>
        <?php else: ?><ul class="mouvement-list"><?php foreach ($prochaines as $r) echo $ligne($r); ?></ul><?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
