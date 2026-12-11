<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

$q = trim($_GET['q'] ?? '');
$methode = array_key_exists($_GET['methode'] ?? '', MODES_PAIEMENT) ? $_GET['methode'] : '';
$du = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['du'] ?? '') ? $_GET['du'] : '';
$au = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['au'] ?? '') ? $_GET['au'] : '';
$filtres = array_filter(['q' => $q, 'methode' => $methode, 'du' => $du, 'au' => $au]);

$parPage = 15;
$total = countPaiements($filtres);
$page = min(max(1, (int) ($_GET['page'] ?? 1)), max(1, (int) ceil($total / $parPage)));
$liste = getPaiements($filtres, $parPage, ($page - 1) * $parPage);
$somme = totalPaiements($filtres);
$jour = totalPaiements(['du' => date('Y-m-d'), 'au' => date('Y-m-d')]);
$mois = totalPaiements(['du' => date('Y-m-01')]);
$avecSolde = isset($_GET['encaisser']) ? reservationsAvecSolde() : [];
$presel = (int) ($_GET['reservation'] ?? 0);

$pageTitle = 'Paiements';
$active = 'paiements';
require __DIR__ . '/../includes/header.php';
echo entete_page('Finances', 'Paiements', 'Historique des encaissements et enregistrement des règlements.',
    '<a href="?encaisser=1" class="btn btn-gold">' . icon('plus') . ' Enregistrer un paiement</a>');
?>

<div class="dashboard-stats small" data-reveal-group="80">
    <?= carte_stat('Encaissé aujourd’hui', $jour, 'Total du jour (' . DEVISE . ')', 'card', ['decimals' => 2, 'ton' => 'is-gold']) ?>
    <?= carte_stat('Encaissé ce mois', $mois, 'Depuis le ' . date('01/m/Y') . ' (' . DEVISE . ')', 'trending', ['decimals' => 2]) ?>
    <?= carte_stat('Total filtré', $somme, pluriel($total, 'paiement') . ' (' . DEVISE . ')', 'filter', ['decimals' => 2]) ?>
</div>

<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <?= champ_recherche('q', $q, 'Référence, client, chambre…') ?>
        <div class="field"><select name="methode" aria-label="Mode de paiement" data-autosubmit>
            <option value="">Tous les modes</option>
            <?php foreach (MODES_PAIEMENT as $k => $l): ?><option value="<?= e($k) ?>" <?= $methode === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field inline-label"><label for="du">Du</label><input type="date" id="du" name="du" value="<?= e($du) ?>"></div>
        <div class="field inline-label"><label for="au">au</label><input type="date" id="au" name="au" value="<?= e($au) ?>"></div>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
        <?php if ($filtres): ?><a href="paiements.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>

    <?php if (!$liste): ?>
        <div class="empty-state small"><div class="empty-icon"><?= icon('card') ?></div><p>Aucun paiement trouvé.</p></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Date</th><th>Réservation</th><th>Client</th><th>Mode</th><th>Montant</th><th>Enregistré par</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $p): ?>
                <tr>
                    <td data-label="Date"><?= e(datetime_fr($p['created_at'])) ?></td>
                    <td data-label="Réservation"><a class="cell-link" href="reservations.php?voir=<?= (int) $p['reservation_id'] ?>"><?= e($p['reference']) ?></a><small>Chambre <?= e($p['numero']) ?></small></td>
                    <td data-label="Client"><?= e($p['prenom'] . ' ' . $p['nom']) ?></td>
                    <td data-label="Mode"><span class="badge badge-forest"><?= e(MODES_PAIEMENT[$p['methode']] ?? $p['methode']) ?></span><?= $p['note'] ? '<small>' . e($p['note']) . '</small>' : '' ?></td>
                    <td data-label="Montant"><strong><?= e(prix($p['montant'])) ?></strong></td>
                    <td data-label="Enregistré par"><?= e($p['agent'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= pluriel($total, 'paiement') ?></span><?= pagination($total, $parPage, $page, $filtres) ?></div>
    <?php endif; ?>
</section>

<?php if (isset($_GET['encaisser'])):
    echo modale_debut('Enregistrer un paiement', 'Encaissement', 'paiements.php', 'modal-sm'); ?>
    <?php if (!$avecSolde): ?>
        <p class="panel-empty">Aucune réservation avec un solde à régler.</p>
        <div class="modal-actions"><a href="paiements.php" class="btn" data-close>Fermer</a></div>
    <?php else: ?>
    <form method="post" action="action-paiement.php">
        <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e(url('receptionniste/paiements.php')) ?>">
        <div class="form-grid">
            <div class="field span-2"><label for="reservation_id">Réservation</label>
                <select id="reservation_id" name="reservation_id" data-solde-target="montant" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($avecSolde as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" data-solde="<?= e(soldeReservation($r)) ?>" <?= $presel === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['reference']) ?> — <?= e($r['prenom'] . ' ' . $r['nom']) ?> (reste <?= e(prix(soldeReservation($r))) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="montant">Montant (<?= e(DEVISE) ?>)</label><input type="number" id="montant" name="montant" min="0.01" step="0.01" required></div>
            <div class="field"><label for="methode-p">Mode</label><select id="methode-p" name="methode"><?php foreach (MODES_PAIEMENT as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field span-2"><label for="note">Note (facultatif)</label><input id="note" name="note" maxlength="200" placeholder="Acompte, solde…"></div>
        </div>
        <div class="modal-actions"><a href="paiements.php" class="btn" data-close>Annuler</a><button class="btn btn-gold" type="submit"><?= icon('card') ?> Encaisser</button></div>
    </form>
    <?php endif;
    echo modale_fin(); endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
