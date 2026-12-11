<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$moi = exiger_role(['responsable']);

$erreurs = [];
$d = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'role' => 'receptionniste'];
$modal = isset($_GET['ajouter']) ? 'ajouter' : null;
$cible = isset($_GET['mdp']) ? getUtilisateurById((int) $_GET['mdp']) : null;
if ($cible && $cible['role'] === 'client') {
    $cible = null;
}

if (est_post('ajouter')) {
    csrf_check();
    foreach ($d as $k => $_) {
        $d[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');
    $erreurs = validerIdentite($d['nom'], $d['prenom'], $d['email'], $d['telephone'], true);
    if (!in_array($d['role'], ['receptionniste', 'responsable'], true)) {
        $erreurs[] = 'Rôle invalide.';
    }
    if (mb_strlen($mdp) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if (!$erreurs) {
        creerPersonnel($d['nom'], $d['prenom'], $d['email'], $d['telephone'], $d['role'], $mdp);
        flash('success', 'Compte créé pour ' . $d['prenom'] . ' ' . $d['nom'] . '.');
        redirect('employes.php');
    }
    $modal = 'ajouter';
}

if (est_post('basculer')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $p = getUtilisateurById($id);
    if (!$p || $p['role'] === 'client') {
        flash('error', 'Compte introuvable.');
    } elseif ($id === $moi['id']) {
        flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
    } elseif ($p['role'] === 'responsable' && (int) $p['actif'] === 1 && nombreResponsablesActifs() <= 1) {
        flash('error', 'Il doit rester au moins un responsable actif.');
    } else {
        basculerActifUtilisateur($id);
        flash('success', 'Compte de ' . $p['prenom'] . ((int) $p['actif'] === 1 ? ' désactivé.' : ' réactivé.'));
    }
    redirect('employes.php');
}

if (est_post('role')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $role = (string) ($_POST['role'] ?? '');
    $p = getUtilisateurById($id);
    if (!$p || $p['role'] === 'client' || !in_array($role, ['receptionniste', 'responsable'], true)) {
        flash('error', 'Modification impossible.');
    } elseif ($id === $moi['id']) {
        flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
    } elseif ($p['role'] === 'responsable' && $role !== 'responsable' && (int) $p['actif'] === 1 && nombreResponsablesActifs() <= 1) {
        flash('error', 'Il doit rester au moins un responsable actif.');
    } else {
        modifierRolePersonnel($id, $role);
        flash('success', 'Rôle mis à jour.');
    }
    redirect('employes.php');
}

if (est_post('mdp')) {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $nouveau = (string) ($_POST['nouveau'] ?? '');
    $p = getUtilisateurById($id);
    if (!$p || $p['role'] === 'client') {
        flash('error', 'Compte introuvable.');
        redirect('employes.php');
    }
    if (mb_strlen($nouveau) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        $cible = $p;
    } else {
        changerMotDePasse($id, $nouveau);
        flash('success', 'Mot de passe de ' . $p['prenom'] . ' réinitialisé.');
        redirect('employes.php');
    }
}

$equipe = getPersonnel();

$pageTitle = 'Équipe';
$active = 'employes';
require __DIR__ . '/../includes/header.php';
echo entete_page('Direction', 'Équipe', 'Gérez les comptes des réceptionnistes et des responsables.',
    '<a href="?ajouter=1" class="btn btn-primary">' . icon('plus') . ' Ajouter un membre</a>');
?>

<section class="panel" data-reveal>
    <div class="table-wrapper">
        <table class="data-table responsive">
            <thead><tr><th>Membre</th><th>Contact</th><th>Rôle</th><th>Compte</th><th class="col-actions">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($equipe as $p): $soi = (int) $p['id'] === $moi['id']; ?>
                <tr>
                    <td data-label="Membre"><div class="cell-media"><span class="avatar sm"><?= e(initiales($p['prenom'], $p['nom'])) ?></span><div><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?><?= $soi ? ' (vous)' : '' ?></strong><small>Depuis le <?= e(date_fr(substr($p['created_at'], 0, 10))) ?></small></div></div></td>
                    <td data-label="Contact"><?= e($p['email']) ?><small><?= e($p['telephone'] ?: '') ?></small></td>
                    <td data-label="Rôle">
                        <?php if ($soi): ?><span class="badge badge-gold">Responsable</span>
                        <?php else: ?>
                            <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <div class="field compact"><select name="role" aria-label="Rôle" data-autosubmit>
                                    <option value="receptionniste" <?= $p['role'] === 'receptionniste' ? 'selected' : '' ?>>Réceptionniste</option>
                                    <option value="responsable" <?= $p['role'] === 'responsable' ? 'selected' : '' ?>>Responsable</option>
                                </select></div></form>
                        <?php endif; ?>
                    </td>
                    <td data-label="Compte"><?= (int) $p['actif'] === 1 ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Désactivé</span>' ?></td>
                    <td data-label="Actions" class="col-actions"><div class="row-actions">
                        <a href="?mdp=<?= (int) $p['id'] ?>" class="btn btn-sm"><?= icon('key') ?> Mot de passe</a>
                        <?php if (!$soi): ?>
                        <form method="post" class="inline-form" data-confirm="<?= (int) $p['actif'] === 1 ? 'Ce membre ne pourra plus se connecter.' : 'Ce membre pourra de nouveau se connecter.' ?>" data-confirm-title="<?= (int) $p['actif'] === 1 ? 'Désactiver le compte ?' : 'Réactiver le compte ?' ?>" data-confirm-ok="Confirmer" <?= (int) $p['actif'] === 1 ? '' : 'data-confirm-variant="info"' ?>>
                            <?= csrf_field() ?><input type="hidden" name="action" value="basculer"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= (int) $p['actif'] === 1 ? 'btn-soft-danger' : 'btn-soft-success' ?>"><?= (int) $p['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
                        </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($modal === 'ajouter'):
    echo modale_debut('Ajouter un membre', 'Nouvelle équipe', 'employes.php', 'modal-sm'); echo alerte_erreurs($erreurs); ?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="ajouter">
        <div class="form-grid">
            <div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" value="<?= e($d['prenom']) ?>" required></div>
            <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" value="<?= e($d['nom']) ?>" required></div>
            <div class="field span-2"><label for="email">E-mail *</label><input id="email" type="email" name="email" value="<?= e($d['email']) ?>" required></div>
            <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="<?= e($d['telephone']) ?>"></div>
            <div class="field"><label for="role">Rôle</label><select id="role" name="role"><option value="receptionniste" <?= $d['role'] === 'receptionniste' ? 'selected' : '' ?>>Réceptionniste</option><option value="responsable" <?= $d['role'] === 'responsable' ? 'selected' : '' ?>>Responsable</option></select></div>
            <div class="field span-2"><label for="mot_de_passe">Mot de passe provisoire *</label><input id="mot_de_passe" type="password" name="mot_de_passe" minlength="8" autocomplete="new-password" required><small>8 caractères minimum. Communiquez-le de manière sécurisée.</small></div>
        </div>
        <div class="modal-actions"><a href="employes.php" class="btn" data-close>Annuler</a><button class="btn btn-primary" type="submit">Créer le compte</button></div>
    </form>
<?php echo modale_fin(); endif; ?>

<?php if ($cible):
    echo modale_debut('Nouveau mot de passe', $cible['prenom'] . ' ' . $cible['nom'], 'employes.php', 'modal-sm'); echo alerte_erreurs($erreurs); ?>
    <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="mdp"><input type="hidden" name="id" value="<?= (int) $cible['id'] ?>">
        <div class="field"><label for="nouveau">Nouveau mot de passe</label><input id="nouveau" type="password" name="nouveau" minlength="8" autocomplete="new-password" required></div>
        <div class="modal-actions"><a href="employes.php" class="btn" data-close>Annuler</a><button class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
<?php echo modale_fin(); endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
