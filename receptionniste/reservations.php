<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = exiger_personnel();

$erreurs = [];
$f = ['mode_client' => 'existant', 'client_id' => '', 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
      'chambre_id' => (string) (int) ($_GET['chambre'] ?? 0), 'date_arrivee' => date('Y-m-d'), 'date_depart' => date('Y-m-d', strtotime('+1 day')),
      'nb_voyageurs' => '2', 'statut' => 'confirmee', 'notes' => ''];
$ouvrirAjout = isset($_GET['ajouter']);

if (est_post('creer')) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = trim((string) ($_POST[$k] ?? $f[$k]));
    }
    $ouvrirAjout = true;

    $clientId = 0;
    if ($f['mode_client'] === 'nouveau') {
        $erreurs = validerIdentite($f['nom'], $f['prenom'], $f['email'], $f['telephone'], false);
    } else {
        $clientId = (int) $f['client_id'];
        $c = $clientId ? getUtilisateurById($clientId) : null;
        if (!$c || $c['role'] !== 'client') {
            $erreurs[] = 'Veuillez choisir un client.';
        }
    }
    if (!in_array($f['statut'], ['en_attente', 'confirmee'], true)) {
        $f['statut'] = 'confirmee';
    }

    if (!$erreurs) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($f['mode_client'] === 'nouveau') {
                $clientId = creerClient($f['nom'], $f['prenom'], $f['email'], $f['telephone']);
            }
            $r = creerReservation($clientId, (int) $f['chambre_id'], $f['date_arrivee'], $f['date_depart'], (int) $f['nb_voyageurs'], $f['notes'], $f['statut'], $u['id']);
            if ($r['ok']) {
                $pdo->commit();
                flash('success', 'Réservation ' . $r['reference'] . ' créée.');
                redirect('reservations.php?voir=' . $r['id']);
            }
            $pdo->rollBack();
            $erreurs[] = $r['erreur'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Création réservation : ' . $e->getMessage());
            $erreurs[] = 'Enregistrement impossible. Veuillez réessayer.';
        }
    }
}

/* ---------- Filtres & liste ---------- */
$q      = trim($_GET['q'] ?? '');
$statut = $_GET['statut'] ?? '';
$statut = array_key_exists($statut, STATUTS_RESERVATION) ? $statut : '';
$du     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['du'] ?? '') ? $_GET['du'] : '';
$au     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['au'] ?? '') ? $_GET['au'] : '';
$filtres = array_filter(['q' => $q, 'statut' => $statut, 'du' => $du, 'au' => $au]);
$parPage = 12;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$total   = countReservations($filtres);
$page    = min($page, max(1, (int) ceil($total / $parPage)));
$liste   = getReservations($filtres, $parPage, ($page - 1) * $parPage);
$qs      = array_filter(['q' => $q, 'statut' => $statut, 'du' => $du, 'au' => $au]);
$retour  = url('receptionniste/reservations.php') . ($qs ? '?' . http_build_query($qs + ['page' => $page]) : '');

$detail = isset($_GET['voir']) ? getReservationById((int) $_GET['voir']) : null;

$clients = getClients();
$chambresDispo = array_filter(getChambres(), fn ($c) => (int) $c['disponible'] === 1);

$pageTitle = 'Réservations';
$active = 'reservations';
require __DIR__ . '/../includes/header.php';

echo entete_page('Séjours', 'Réservations', 'Suivez, confirmez et gérez toutes les réservations.',
    '<a href="?ajouter=1" class="btn btn-primary">' . icon('plus') . ' Nouvelle réservation</a>');
?>

<section class="panel" data-reveal>
    <form method="get" class="filters" data-no-loading>
        <?= champ_recherche('q', $q, 'Référence, client, chambre…') ?>
        <div class="field"><select name="statut" aria-label="Statut" data-autosubmit>
            <option value="">Tous les statuts</option>
            <?php foreach (STATUTS_RESERVATION as $k => $l): ?><option value="<?= e($k) ?>" <?= $statut === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field inline-label"><label for="du">Arrivée du</label><input type="date" id="du" name="du" value="<?= e($du) ?>"></div>
        <div class="field inline-label"><label for="au">au</label><input type="date" id="au" name="au" value="<?= e($au) ?>"></div>
        <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
        <?php if ($filtres): ?><a href="reservations.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>

    <?php if (!$liste): ?>
        <div class="empty-state small"><div class="empty-icon"><?= icon('calendar') ?></div><p><?= $filtres ? 'Aucune réservation ne correspond à ces filtres.' : 'Aucune réservation pour le moment.' ?></p></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Référence</th><th>Client</th><th>Chambre</th><th>Séjour</th><th>Montant</th><th>Statut</th><th class="col-actions">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $r): $solde = soldeReservation($r); ?>
                <tr>
                    <td data-label="Référence"><a class="cell-link" href="?voir=<?= (int) $r['id'] ?>"><?= e($r['reference']) ?></a><small><?= e(date_fr(substr($r['created_at'], 0, 10))) ?></small></td>
                    <td data-label="Client"><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong><small><?= e($r['telephone'] ?: $r['email']) ?></small></td>
                    <td data-label="Chambre">N° <?= e($r['numero']) ?><small><?= e($r['type']) ?></small></td>
                    <td data-label="Séjour"><?= e(date_fr($r['date_arrivee'], false)) ?> → <?= e(date_fr($r['date_depart'])) ?><small><?= pluriel(nombre_nuits($r['date_arrivee'], $r['date_depart']), 'nuit') ?> · <?= pluriel((int) $r['nb_voyageurs'], 'pers.', 'pers.') ?></small></td>
                    <td data-label="Montant"><strong><?= e(prix($r['montant_total'])) ?></strong>
                        <?php if ($r['statut'] !== 'annulee'): ?><small class="<?= $solde > 0 ? 'text-warning' : 'text-success' ?>"><?= $solde > 0 ? 'Reste ' . e(prix($solde)) : 'Soldé' ?></small><?php endif; ?></td>
                    <td data-label="Statut"><?= badge_statut($r['statut']) ?></td>
                    <td data-label="Actions" class="col-actions"><div class="row-actions">
                        <a href="?voir=<?= (int) $r['id'] ?>" class="btn btn-sm" aria-label="Voir <?= e($r['reference']) ?>"><?= icon('eye') ?></a>
                        <?= actions_reservation($r, $retour) ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= pluriel($total, 'réservation') ?></span><?= pagination($total, $parPage, $page, $qs) ?></div>
    <?php endif; ?>
</section>

<?php if ($detail):
    $paiements = getPaiementsReservation((int) $detail['id']);
    $solde = soldeReservation($detail);
    $fermer = $retour;
    echo modale_debut('Réservation ' . $detail['reference'], 'Détail', $fermer);
?>
    <div class="detail-top"><?= badge_statut($detail['statut']) ?><span class="muted">Créée le <?= e(datetime_fr($detail['created_at'])) ?></span></div>
    <dl class="info-grid">
        <div><dt>Client</dt><dd><?= e($detail['prenom'] . ' ' . $detail['nom']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= e($detail['telephone'] ?: '—') ?><br><small><?= e($detail['email'] ?: '') ?></small></dd></div>
        <div><dt>Chambre</dt><dd>N° <?= e($detail['numero']) ?> · <?= e($detail['type']) ?></dd></div>
        <div><dt>Voyageurs</dt><dd><?= (int) $detail['nb_voyageurs'] ?></dd></div>
        <div><dt>Arrivée</dt><dd><?= e(date_longue($detail['date_arrivee'])) ?></dd></div>
        <div><dt>Départ</dt><dd><?= e(date_longue($detail['date_depart'])) ?> <small>(<?= pluriel(nombre_nuits($detail['date_arrivee'], $detail['date_depart']), 'nuit') ?>)</small></dd></div>
        <div><dt>Total</dt><dd><strong><?= e(prix($detail['montant_total'])) ?></strong></dd></div>
        <div><dt>Payé / Solde</dt><dd><?= e(prix($detail['paye'])) ?> / <strong class="<?= $solde > 0 ? 'text-warning' : 'text-success' ?>"><?= e(prix($solde)) ?></strong></dd></div>
        <?php if ($detail['notes']): ?><div class="span-2"><dt>Notes du client</dt><dd><?= nl2br(e($detail['notes'])) ?></dd></div><?php endif; ?>
        <?php if ($detail['statut'] === 'annulee'): ?><div class="span-2"><dt>Annulation</dt><dd><?= e(datetime_fr($detail['annulee_le'])) ?> — <?= e($detail['motif_annulation'] ?: 'Sans motif') ?></dd></div><?php endif; ?>
    </dl>

    <h3 class="modal-subtitle">Paiements</h3>
    <?php if ($paiements): ?>
        <ul class="mini-list compact">
            <?php foreach ($paiements as $p): ?>
                <li><span class="avatar sm"><?= icon('card') ?></span><div><strong><?= e(prix($p['montant'])) ?></strong><small><?= e(MODES_PAIEMENT[$p['methode']] ?? $p['methode']) ?> · <?= e(datetime_fr($p['created_at'])) ?><?= $p['note'] ? ' · ' . e($p['note']) : '' ?></small></div></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?><p class="panel-empty">Aucun paiement enregistré.</p><?php endif; ?>

    <?php if ($solde > 0 && $detail['statut'] !== 'annulee'): ?>
        <form method="post" action="action-paiement.php" class="pay-form">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int) $detail['id'] ?>">
            <input type="hidden" name="retour" value="<?= e(url('receptionniste/reservations.php?voir=' . (int) $detail['id'])) ?>">
            <div class="field"><label for="p-montant">Montant (<?= e(DEVISE) ?>)</label><input type="number" id="p-montant" name="montant" min="0.01" max="<?= e($solde) ?>" step="0.01" value="<?= e($solde) ?>" required></div>
            <div class="field"><label for="p-methode">Mode</label><select id="p-methode" name="methode"><?php foreach (MODES_PAIEMENT as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
            <button type="submit" class="btn btn-gold"><?= icon('card') ?> Encaisser</button>
        </form>
    <?php endif; ?>

    <div class="modal-actions between">
        <div class="row-actions"><?= actions_reservation($detail, url('receptionniste/reservations.php?voir=' . (int) $detail['id'])) ?></div>
        <a href="<?= e($fermer) ?>" class="btn" data-close>Fermer</a>
    </div>
<?php echo modale_fin(); endif; ?>

<?php if ($ouvrirAjout):
    echo modale_debut('Nouvelle réservation', 'Réception', 'reservations.php');
    echo alerte_erreurs($erreurs);
?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="creer">
        <div class="segmented" data-segment>
            <label><input type="radio" name="mode_client" value="existant" <?= $f['mode_client'] === 'existant' ? 'checked' : '' ?>><span>Client existant</span></label>
            <label><input type="radio" name="mode_client" value="nouveau" <?= $f['mode_client'] === 'nouveau' ? 'checked' : '' ?>><span>Nouveau client</span></label>
        </div>

        <div class="form-grid segment-panel" data-segment-panel="existant">
            <div class="field span-2"><label for="client_id">Client</label>
                <select id="client_id" name="client_id"><option value="">Choisir un client…</option>
                    <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $f['client_id'] ? 'selected' : '' ?>><?= e($c['prenom'] . ' ' . $c['nom']) ?> — <?= e($c['email'] ?: $c['telephone'] ?: 'sans contact') ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <div class="form-grid segment-panel" data-segment-panel="nouveau" hidden>
            <div class="field"><label for="n-prenom">Prénom</label><input id="n-prenom" name="prenom" value="<?= e($f['prenom']) ?>"></div>
            <div class="field"><label for="n-nom">Nom</label><input id="n-nom" name="nom" value="<?= e($f['nom']) ?>"></div>
            <div class="field"><label for="n-tel">Téléphone</label><input id="n-tel" type="tel" name="telephone" value="<?= e($f['telephone']) ?>"></div>
            <div class="field"><label for="n-email">E-mail (facultatif)</label><input id="n-email" type="email" name="email" value="<?= e($f['email']) ?>"></div>
        </div>

        <div class="form-grid" style="margin-top:18px">
            <div class="field span-2"><label for="chambre_id">Chambre</label>
                <select id="chambre_id" name="chambre_id" required><option value="">Choisir une chambre…</option>
                    <?php foreach ($chambresDispo as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $f['chambre_id'] ? 'selected' : '' ?>>N° <?= e($c['numero']) ?> · <?= e($c['type']) ?> · <?= e(prix($c['prix'])) ?>/nuit · <?= (int) $c['capacite'] ?> pers.</option><?php endforeach; ?>
                </select></div>
            <div class="field"><label for="date_arrivee">Arrivée</label><input type="date" id="date_arrivee" name="date_arrivee" value="<?= e($f['date_arrivee']) ?>" data-min-today required></div>
            <div class="field"><label for="date_depart">Départ</label><input type="date" id="date_depart" name="date_depart" value="<?= e($f['date_depart']) ?>" data-min-today required></div>
            <div class="field"><label for="nb_voyageurs">Voyageurs</label><input type="number" id="nb_voyageurs" name="nb_voyageurs" min="1" max="12" value="<?= e($f['nb_voyageurs']) ?>"></div>
            <div class="field"><label for="statut-n">Statut initial</label><select id="statut-n" name="statut"><option value="confirmee" <?= $f['statut'] === 'confirmee' ? 'selected' : '' ?>>Confirmée</option><option value="en_attente" <?= $f['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option></select></div>
            <div class="field span-2"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="2" maxlength="500"><?= e($f['notes']) ?></textarea></div>
        </div>
        <div class="modal-actions"><a href="reservations.php" class="btn" data-close>Annuler</a><button type="submit" class="btn btn-primary">Créer la réservation</button></div>
    </form>
<?php echo modale_fin(); endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
