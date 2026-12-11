<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$utilisateur = utilisateur_connecte();
if ($utilisateur) {
    redirect(accueil_du_role($utilisateur['role']));
}

$retour = (string) ($_POST['redirect'] ?? $_GET['redirect'] ?? '');
$erreurs = [];
$nom = $prenom = $email = $telephone = '';

if (est_post()) {
    csrf_check();
    $nom       = trim($_POST['nom'] ?? '');
    $prenom    = trim($_POST['prenom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $mdp       = (string) ($_POST['mot_de_passe'] ?? '');
    $confirm   = (string) ($_POST['confirmation'] ?? '');

    $erreurs = validerIdentite($nom, $prenom, $email, $telephone, true);

    if (mb_strlen($mdp) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $confirm) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$erreurs) {
        try {
            creerClient($nom, $prenom, $email, $telephone, $mdp);
            $suite = $retour !== '' ? '&redirect=' . urlencode($retour) : '';
            redirect('connexion.php?inscription=success' . $suite);
        } catch (PDOException $e) {
            error_log('Inscription : ' . $e->getMessage());
            $erreurs[] = $e->getCode() === '23000'
                ? 'Cette adresse e-mail est déjà utilisée.'
                : 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Créer un compte';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<main class="auth-layout">
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-image media"><img src="<?= e(asset('assets/images/suite-prestige.jpg')) ?>" alt="" loading="eager"></div>
        <div class="auth-aside-overlay"></div>
        <div class="auth-aside-text" data-reveal="fade">
            <p class="eyebrow">Rejoignez la maison</p>
            <h2>Un séjour pensé<br><em>pour vous.</em></h2>
            <p>Réservez en quelques clics, suivez vos séjours et gérez vos réservations en ligne.</p>
        </div>
    </aside>

    <section class="auth-main">
        <div class="auth-card" data-reveal>
            <p class="eyebrow">Nouveau compte</p>
            <h1>Créer un compte</h1>
            <p class="auth-description">Quelques informations suffisent pour préparer votre séjour.</p>

            <?= alerte_erreurs($erreurs) ?>

            <form method="post" action="" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($retour) ?>">

                <div class="form-grid">
                    <div class="field">
                        <label for="prenom">Prénom <span class="req">*</span></label>
                        <input type="text" id="prenom" name="prenom" value="<?= e($prenom) ?>" autocomplete="given-name" required>
                    </div>
                    <div class="field">
                        <label for="nom">Nom <span class="req">*</span></label>
                        <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" autocomplete="family-name" required>
                    </div>
                    <div class="field span-2">
                        <label for="email">Adresse e-mail <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                    </div>
                    <div class="field span-2">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="<?= e($telephone) ?>" autocomplete="tel" placeholder="06 00 00 00 00">
                    </div>
                    <div class="field">
                        <label for="mot_de_passe">Mot de passe <span class="req">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" data-password-toggle aria-label="Afficher le mot de passe" aria-pressed="false"><?= icon('eye') ?></button>
                        </div>
                        <small>8 caractères minimum.</small>
                    </div>
                    <div class="field">
                        <label for="confirmation">Confirmation <span class="req">*</span></label>
                        <input type="password" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Créer mon compte <?= icon('arrow-right', 'icon-arrow') ?></button>
            </form>

            <p class="auth-switch">Vous avez déjà un compte ? <a href="connexion.php<?= $retour !== '' ? '?redirect=' . e(urlencode($retour)) : '' ?>">Se connecter</a></p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
