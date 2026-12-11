<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exiger_personnel();

$erreurs = [];
$modal = null;
$d = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];
$edit = null;

$lire = fn () => [
    'nom' => trim($_POST['nom'] ?? ''), 'prenom' => trim($_POST['prenom'] ?? ''),
    'email' => trim($_POST['email'] ?? ''), 'telephone' => trim($_POST['telephone'] ?? ''),
];

if (est_post('ajouter')) {
    csrf_check();
    $d = $lire();
    $erreurs = validerIdentite($d['nom'], $d['prenom'], $d['email'], $d['telephone'], false);
    if (!$erreurs) {
        creerClient($d['nom'], $d['prenom'], $d['email'], $d['telephone']);
        flash('success', 'Client ' . $d['prenom'] . ' ' . $d['nom'] . ' ajouté.');
        redirect('clients.php');
    }
    $modal = 'ajouter';
}
if (est_post('modifier')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $edit = getUtilisateurById($id);
    if (!$edit || $edit['role'] !== 'client') {
        flash('error', 'Client introuvable.');
        redirect('clients.php');
    }
    $d = $lire();
    $erreurs = validerIdentite($d['nom'], $d['prenom'], $d['email'], $d['telephone'], false, $id);
    if (!$erreurs) {
        modifierUtilisateur($id, $d['nom'], $d['prenom'], $d['email'], $d['telephone']);
        flash('success', 'Client modifié.');
        redirect('clients.php');
    }
    $modal = 'modifier';
}
if (est_post('supprimer')) {
    csrf_check();
    $r = supprimerClient((int) ($_POST['id'] ?? 0));
    $r['ok'] ? flash('success', 'Client supprimé.') : flash('error', $r['erreur']);
    redirect('clients.php');
}

if (!$modal && isset($_GET['ajouter'])) {
    $modal = 'ajouter';
}
if (!$modal && isset($_GET['modifier'])) {
    $edit = getUtilisateurById((int) $_GET['modifier']);
    if ($edit && $edit['role'] === 'client') {
        $d = ['nom' => $edit['nom'], 'prenom' => $edit['prenom'], 'email' => (string) $edit['email'], 'telephone' => (string) $edit['telephone']];
        $modal = 'modifier';
    }
}
$voir = isset($_GET['voir']) ? getUtilisateurById((int) $_GET['voir']) : null;
if ($voir && $voir['role'] !== 'client') {
    $voir = null;
}

$q = trim($_GET['q'] ?? '');
$parPage = 12;
$total = countClients($q);
$page = min(max(1, (int) ($_GET['page'] ?? 1)), max(1, (int) ceil($total / $parPage)));
$clients = getClients($q, $parPage, ($page - 1) * $parPage);

$pageTitle = 'Clients';
$active = 'clients';
require __DIR__ . '/../includes/header.php';
echo entete_page('Relation client', 'Clients', 'Consultez les fiches clients et leur historique de séjours.',
    '<a href="?ajouter=1" class="btn btn-primary">' . icon('plus') . ' Ajouter un client</a>');
?>

<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <?= champ_recherche('q', $q, 'Nom, e-mail, téléphone…') ?>
        <button class="btn btn-primary btn-sm" type="submit">Rechercher</button>
        <?php if ($q !== ''): ?><a href="clients.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>

    <?php if (!$clients): ?>
        <div class="empty-state small"><div class="empty-icon"><?= icon('users') ?></div><p>Aucun client trouvé.</p></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Client</th><th>Contact</th><th>Séjours</th><th>Total payé</th><th>Compte</th><th class="col-actions">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td data-label="Client"><div class="cell-media"><span class="avatar sm"><?= e(initiales($c['prenom'], $c['nom'])) ?></span><div><strong><?= e($c['prenom'] . ' ' . $c['nom']) ?></strong><small>Inscrit le <?= e(date_fr(substr($c['created_at'], 0, 10))) ?></small></div></div></td>
                    <td data-label="Contact"><?= e($c['email'] ?: '—') ?><small><?= e($c['telephone'] ?: '') ?></small></td>
                    <td data-label="Séjours"><?= (int) $c['nb_reservations'] ?></td>
                    <td data-label="Total payé"><?= e(prix($c['total_paye'])) ?></td>
                    <td data-label="Compte"><?= $c['mot_de_passe'] ? '<span class="badge badge-success">En ligne</span>' : '<span class="badge">Réception</span>' ?></td>
                    <td data-label="Actions" class="col-actions"><div class="row-actions">
                        <a href="?voir=<?= (int) $c['id'] ?>" class="btn btn-sm"><?= icon('eye') ?> Historique</a>
                        <a href="?modifier=<?= (int) $c['id'] ?>" class="btn btn-sm" aria-label="Modifier"><?= icon('edit') ?></a>
                        <form method="post" class="inline-form" data-confirm="Supprimer la fiche de <?= e($c['prenom'] . ' ' . $c['nom']) ?> ?" data-confirm-title="Supprimer le client ?" data-confirm-ok="Supprimer">
                            <?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-sm btn-soft-danger" type="submit" aria-label="Supprimer"><?= icon('trash') ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= pluriel($total, 'client') ?></span><?= pagination($total, $parPage, $page, array_filter(['q' => $q])) ?></div>
    <?php endif; ?>
</section>

<?php if ($modal):
    $edition = $modal === 'modifier';
    echo modale_debut($edition ? 'Modifier le client' : 'Ajouter un client', 'Fiche client', 'clients.php', 'modal-sm');
    echo alerte_erreurs($erreurs);
?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="<?= $edition ? 'modifier' : 'ajouter' ?>">
        <?php if ($edition): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="<?= e($d['prenom']) ?>" required></div>
            <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= e($d['nom']) ?>" required></div>
            <div class="field span-2"><label for="telephone">Téléphone</label><input id="telephone" type="tel" name="telephone" value="<?= e($d['telephone']) ?>"></div>
            <div class="field span-2"><label for="email">E-mail</label><input id="email" type="email" name="email" value="<?= e($d['email']) ?>"></div>
        </div>
        <div class="modal-actions"><a href="clients.php" class="btn" data-close>Annuler</a><button class="btn btn-primary" type="submit"><?= $edition ? 'Enregistrer' : 'Ajouter' ?></button></div>
    </form>
<?php echo modale_fin(); endif; ?>

<?php if ($voir):
    $histo = getReservations(['client_id' => (int) $voir['id']], 0, 0, 'r.date_arrivee DESC');
    echo modale_debut($voir['prenom'] . ' ' . $voir['nom'], 'Historique des séjours', 'clients.php');
?>
    <p class="muted" style="margin-bottom:16px"><?= e($voir['email'] ?: 'Pas d’e-mail') ?> · <?= e($voir['telephone'] ?: 'Pas de téléphone') ?></p>
    <?php if (!$histo): ?><p class="panel-empty">Aucun séjour pour ce client.</p>
    <?php else: ?>
        <ul class="mini-list compact">
            <?php foreach ($histo as $r): ?>
                <li><span class="avatar sm"><?= icon('bed') ?></span>
                    <div><strong><?= e($r['type']) ?> n° <?= e($r['numero']) ?> · <?= e(prix($r['montant_total'])) ?></strong>
                    <small><a class="cell-link" href="reservations.php?voir=<?= (int) $r['id'] ?>"><?= e($r['reference']) ?></a> · <?= e(date_fr($r['date_arrivee'], false)) ?> → <?= e(date_fr($r['date_depart'])) ?></small></div>
                    <?= badge_statut($r['statut']) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <div class="modal-actions"><a href="reservations.php?ajouter=1" class="btn btn-gold">Nouvelle réservation</a><a href="clients.php" class="btn" data-close>Fermer</a></div>
<?php echo modale_fin(); endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
