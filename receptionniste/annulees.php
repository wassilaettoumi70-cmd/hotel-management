<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

$q = trim($_GET['q'] ?? '');
$filtres = array_filter(['q' => $q]) + ['statut' => 'annulee'];
$parPage = 12;
$total = countReservations($filtres);
$page = min(max(1, (int) ($_GET['page'] ?? 1)), max(1, (int) ceil($total / $parPage)));
$liste = getReservations($filtres, $parPage, ($page - 1) * $parPage, 'r.annulee_le DESC, r.id DESC');
$retour = url('receptionniste/annulees.php');

$pageTitle = 'Réservations annulées';
$active = 'annulees';
require __DIR__ . '/../includes/header.php';
echo entete_page('Suivi', 'Réservations annulées', 'Retrouvez les annulations et réactivez-les si la chambre est encore libre.');
?>
<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <?= champ_recherche('q', $q, 'Référence, client, chambre…') ?>
        <button class="btn btn-primary btn-sm" type="submit">Rechercher</button>
        <?php if ($q !== ''): ?><a href="annulees.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>
    <?php if (!$liste): ?>
        <div class="empty-state small"><div class="empty-icon"><?= icon('check-circle') ?></div><p>Aucune réservation annulée.</p></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Référence</th><th>Client</th><th>Chambre</th><th>Séjour prévu</th><th>Annulée le</th><th>Motif</th><th class="col-actions">Action</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $r): ?>
                <tr>
                    <td data-label="Référence"><a class="cell-link" href="reservations.php?voir=<?= (int) $r['id'] ?>"><?= e($r['reference']) ?></a></td>
                    <td data-label="Client"><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
                    <td data-label="Chambre">N° <?= e($r['numero']) ?> · <?= e($r['type']) ?></td>
                    <td data-label="Séjour prévu"><?= e(date_fr($r['date_arrivee'], false)) ?> → <?= e(date_fr($r['date_depart'])) ?></td>
                    <td data-label="Annulée le"><?= e(datetime_fr($r['annulee_le'])) ?></td>
                    <td data-label="Motif"><?= e($r['motif_annulation'] ?: '—') ?></td>
                    <td data-label="Action" class="col-actions"><div class="row-actions"><?= actions_reservation($r, $retour) ?></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= pluriel($total, 'annulation') ?></span><?= pagination($total, $parPage, $page, array_filter(['q' => $q])) ?></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
