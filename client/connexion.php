<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$utilisateur = utilisateur_connecte();
if ($utilisateur) {
    redirect(accueil_du_role($utilisateur['role']));
}

$retour  = (string) ($_POST['redirect'] ?? $_GET['redirect'] ?? '');
$erreurs = [];
$email   = '';

if (est_post()) {
    csrf_check();
    $email      = trim($_POST['email'] ?? '');
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    // Protection simple contre les tentatives répétées (par session)
    if (($_SESSION['connexion_bloquee_jusqua'] ?? 0) > time()) {
        $reste = (int) ceil((($_SESSION['connexion_bloquee_jusqua']) - time()) / 60);
        $erreurs[] = "Trop de tentatives. Réessayez dans $reste minute(s).";
    } elseif ($email === '' || $motDePasse === '') {
        $erreurs[] = 'Veuillez saisir votre e-mail et votre mot de passe.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
    } else {
        try {
            $requete = db()->prepare(
                'SELECT id, nom, prenom, email, mot_de_passe, role, actif FROM utilisateurs WHERE email = ? LIMIT 1'
            );
            $requete->execute([$email]);
            $compte = $requete->fetch();

            // password_verify est toujours exécuté (même durée si l'e-mail n'existe pas)
            $hash = $compte['mot_de_passe'] ?? password_hash('inexistant', PASSWORD_DEFAULT);
            $valide = $compte && $compte['mot_de_passe'] && password_verify($motDePasse, $hash);

            if ($valide && (int) $compte['actif'] !== 1) {
                $erreurs[] = 'Ce compte est désactivé. Contactez la direction de l’hôtel.';
            } elseif ($valide) {
                unset($_SESSION['connexion_echecs'], $_SESSION['connexion_bloquee_jusqua']);
                ouvrirSession($compte);
                flash('success', 'Bienvenue, ' . $compte['prenom'] . ' !');

                $defaut = accueil_du_role($compte['role']);
                redirect(cible_sure($retour, $defaut));
            } else {
                $_SESSION['connexion_echecs'] = ($_SESSION['connexion_echecs'] ?? 0) + 1;
                if ($_SESSION['connexion_echecs'] >= 6) {
                    $_SESSION['connexion_bloquee_jusqua'] = time() + 300;
                    $_SESSION['connexion_echecs'] = 0;
                }
                $erreurs[] = 'E-mail ou mot de passe incorrect.';
            }
        } catch (PDOException $e) {
            error_log('Connexion : ' . $e->getMessage());
            $erreurs[] = 'Une erreur est survenue. Veuillez réessayer.';
        }
    }
}

if (($_GET['inscription'] ?? '') === 'success') {
    flash('success', 'Votre compte a été créé. Vous pouvez vous connecter.');
}

$pageTitle = 'Connexion';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<main class="auth-layout">
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-image media"><img src="<?= e(asset('assets/images/hero-hotel.jpg')) ?>" alt="" loading="eager"></div>
        <div class="auth-aside-overlay"></div>
        <div class="auth-aside-text" data-reveal="fade">
            <p class="eyebrow">Maison Héritage</p>
            <h2>L’art de recevoir,<br><em>où que vous soyez.</em></h2>
            <p>Retrouvez vos réservations et préparez votre prochain séjour en toute sérénité.</p>
        </div>
    </aside>

    <section class="auth-main">
        <div class="auth-card" data-reveal>
            <p class="eyebrow">Espace personnel</p>
            <h1>Bienvenue</h1>
            <p class="auth-description">Connectez-vous pour retrouver votre espace.</p>

            <?= alerte_erreurs($erreurs) ?>

            <form method="post" action="" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($retour) ?>">

                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
                </div>

                <div class="field">
                    <label for="mot_de_passe">Mot de passe</label>
                    <div class="password-wrap">
                        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Afficher le mot de passe" aria-pressed="false"><?= icon('eye') ?></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Se connecter <?= icon('arrow-right', 'icon-arrow') ?></button>
            </form>

            <p class="auth-switch">Pas encore de compte ? <a href="inscription.php<?= $retour !== '' ? '?redirect=' . e(urlencode($retour)) : '' ?>">Créer un compte</a></p>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
