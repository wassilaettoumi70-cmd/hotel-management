<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$u = exiger_client();
$compte = getUtilisateurById($u['id']);
if (!$compte) {
    redirect('deconnexion.php');
}

$erreursProfil = [];
$erreursMdp = [];

if (est_post('profil')) {
    csrf_check();
    $nom       = trim($_POST['nom'] ?? '');
    $prenom    = trim($_POST['prenom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    $erreursProfil = validerIdentite($nom, $prenom, $email, $telephone, true, $u['id']);
    if (!$erreursProfil) {
        modifierUtilisateur($u['id'], $nom, $prenom, $email, $telephone);
        $_SESSION['utilisateur_nom'] = $nom;
        $_SESSION['utilisateur_prenom'] = $prenom;
        $_SESSION['utilisateur_email'] = $email;
        flash('success', 'Votre profil a été mis à jour.');
        redirect('profil.php');
    }
    $compte = array_merge($compte, compact('nom', 'prenom', 'email', 'telephone'));
}

if (est_post('mot_de_passe')) {
    csrf_check();
    $actuel = (string) ($_POST['actuel'] ?? '');
    $nouveau = (string) ($_POST['nouveau'] ?? '');
    $confirm = (string) ($_POST['confirmation'] ?? '');

    if (!$compte['mot_de_passe'] || !password_verify($actuel, $compte['mot_de_passe'])) {
        $erreursMdp[] = 'Le mot de passe actuel est incorrect.';
    }
    if (mb_strlen($nouveau) < 8) {
        $erreursMdp[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    } elseif ($nouveau !== $confirm) {
        $erreursMdp[] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (!$erreursMdp) {
        changerMotDePasse($u['id'], $nouveau);
        flash('success', 'Votre mot de passe a été modifié.');
        redirect('profil.php');
    }
}

$pageTitle = 'Mon profil';
$bodyClass = 'page-account';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero compact">
    <div class="page-hero-inner">
        <p class="eyebrow hero-anim" style="--i:0">Espace personnel</p>
        <h1 class="hero-anim" style="--i:1">Mon <em>profil</em></h1>
    </div>
</section>

<main class="container account-page narrow">
    <section class="panel-card" data-reveal>
        <h2>Informations personnelles</h2>
        <?= alerte_erreurs($erreursProfil) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <div class="form-grid">
                <div class="field"><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" value="<?= e($compte['prenom']) ?>" required></div>
                <div class="field"><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= e($compte['nom']) ?>" required></div>
                <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" value="<?= e($compte['email']) ?>" required></div>
                <div class="field"><label for="telephone">Téléphone</label><input type="tel" id="telephone" name="telephone" value="<?= e($compte['telephone']) ?>"></div>
            </div>
            <div class="form-footer"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </section>

    <section class="panel-card" data-reveal>
        <h2>Mot de passe</h2>
        <?= alerte_erreurs($erreursMdp) ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mot_de_passe">
            <div class="form-grid">
                <div class="field span-2"><label for="actuel">Mot de passe actuel</label><input type="password" id="actuel" name="actuel" autocomplete="current-password" required></div>
                <div class="field"><label for="nouveau">Nouveau mot de passe</label><input type="password" id="nouveau" name="nouveau" minlength="8" autocomplete="new-password" required></div>
                <div class="field"><label for="confirmation">Confirmation</label><input type="password" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" required></div>
            </div>
            <div class="form-footer"><button type="submit" class="btn btn-primary">Modifier le mot de passe</button></div>
        </form>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
