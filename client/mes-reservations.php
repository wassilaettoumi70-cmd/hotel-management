<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$u = exiger_client();

if (est_post('annuler')) {
    csrf_check();
    $r = annulerReservationClient((int) ($_POST['id'] ?? 0), $u['id']);
    $r['ok'] ? flash('success', 'Votre réservation a été annulée.') : flash('error', $r['erreur'] ?? 'Annulation impossible.');
    redirect('mes-reservations.php');
}

$toutes = getReservations(['client_id' => $u['id']], 0, 0, 'r.date_arrivee DESC');
$aVenir = array_values(array_filter($toutes, fn ($r) => in_array($r['statut'], STATUTS_ACTIFS, true)));
$passees = array_values(array_filter($toutes, fn ($r) => !in_array($r['statut'], STATUTS_ACTIFS, true)));

$pageTitle = 'Mes réservations';
$bodyClass = 'page-account';
require __DIR__ . '/includes/header.php';

$carte = function (array $r) {
    $peutAnnuler = in_array($r['statut'], ['en_attente', 'confirmee'], true) && $r['date_arrivee'] > date('Y-m-d');
    $solde = soldeReservation($r);
    ob_start(); ?>
    <article class="resa-card">
        <div class="resa-image media"><img src="<?= e(image_url($r['image'])) ?>" alt="" loading="lazy"></div>
        <div class="resa-body">
            <div class="resa-top">
                <div>
                    <p class="resa-ref">Réf. <?= e($r['reference']) ?></p>
                    <h3><?= e($r['type']) ?> · n° <?= e($r['numero']) ?></h3>
                </div>
                <?= badge_statut($r['statut']) ?>
            </div>
            <ul class="resa-meta">
                <li><?= icon('calendar') ?> <?= e(date_longue($r['date_arrivee'])) ?> → <?= e(date_longue($r['date_depart'])) ?> <span>(<?= pluriel(nombre_nuits($r['date_arrivee'], $r['date_depart']), 'nuit') ?>)</span></li>
                <li><?= icon('users') ?> <?= pluriel((int) $r['nb_voyageurs'], 'voyageur') ?></li>
                <li><?= icon('card') ?> <?= e(prix($r['montant_total'])) ?>
                    <?php if ($r['statut'] !== 'annulee'): ?>
                        <span><?= $solde > 0 ? '· reste ' . e(prix($solde)) . ' à régler à l’hôtel' : '· entièrement réglé' ?></span>
                    <?php endif; ?>
                </li>
            </ul>
            <?php if ($r['statut'] === 'annulee' && $r['motif_annulation']): ?>
                <p class="resa-note">Motif : <?= e($r['motif_annulation']) ?></p>
            <?php endif; ?>
            <?php if ($peutAnnuler): ?>
                <form method="post" class="resa-actions" data-confirm="Cette réservation sera annulée. Cette action est définitive."
                      data-confirm-title="Annuler la réservation ?" data-confirm-ok="Oui, annuler">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="annuler">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="btn btn-soft-danger btn-sm"><?= icon('x-circle') ?> Annuler la réservation</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
    <?php return ob_get_clean();
};
?>

<section class="page-hero compact">
    <div class="page-hero-inner">
        <p class="eyebrow hero-anim" style="--i:0">Espace personnel</p>
        <h1 class="hero-anim" style="--i:1">Mes <em>réservations</em></h1>
    </div>
</section>

<main class="container account-page">
    <?php if (!$toutes): ?>
        <div class="empty-state" data-reveal>
            <div class="empty-icon"><?= icon('calendar') ?></div>
            <h3>Aucune réservation pour le moment</h3>
            <p>Découvrez nos chambres et réservez votre prochain séjour en quelques clics.</p>
            <a href="chambres.php" class="btn btn-primary">Découvrir les chambres</a>
        </div>
    <?php else: ?>
        <div class="tabs" data-tabs data-reveal>
            <div class="tab-list" role="tablist">
                <button type="button" class="tab" data-tab="avenir" role="tab">À venir &amp; en cours <span class="count"><?= count($aVenir) ?></span></button>
                <button type="button" class="tab" data-tab="historique" role="tab">Historique <span class="count"><?= count($passees) ?></span></button>
                <span class="tab-indicator"></span>
            </div>

            <div class="tab-panel" data-panel="avenir" role="tabpanel">
                <?php if ($aVenir): ?>
                    <div class="resa-list" data-reveal-group="90"><?php foreach ($aVenir as $r) echo $carte($r); ?></div>
                <?php else: ?>
                    <div class="empty-state small"><p>Aucun séjour à venir.</p><a href="chambres.php" class="btn btn-primary btn-sm">Réserver une chambre</a></div>
                <?php endif; ?>
            </div>

            <div class="tab-panel" data-panel="historique" role="tabpanel" hidden>
                <?php if ($passees): ?>
                    <div class="resa-list"><?php foreach ($passees as $r) echo $carte($r); ?></div>
                <?php else: ?>
                    <div class="empty-state small"><p>Votre historique est vide.</p></div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
