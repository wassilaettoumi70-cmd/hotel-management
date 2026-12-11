<?php

$utilisateur  = utilisateur_connecte();
$pageActuelle = basename($_SERVER['PHP_SELF']);
$pageTitle    = ($pageTitle ?? 'Accueil') . ' | ' . HOTEL_NAME;
$classeBody   = trim(($bodyClass ?? '') . (!empty($heroPage) ? ' has-hero' : ''));

$liens = [
    ['index.php', 'Accueil', 'index.php'],
    ['chambres.php', 'Chambres & suites', 'chambres.php'],
    [$utilisateur && $utilisateur['role'] === 'client' ? 'mes-reservations.php' : 'connexion.php?redirect=' . urlencode(url('client/mes-reservations.php')), 'Mes réservations', 'mes-reservations.php'],
    ['index.php#histoire', 'Notre histoire', ''],
    ['index.php#contact', 'Contact', ''],
];
?>
<!DOCTYPE html>
<html lang="fr" class="no-js">
<head>
<?= head_commun($pageTitle, $metaDescription ?? 'Maison Héritage, hôtel & spa au Maroc : chambres et suites élégantes, accueil chaleureux, réservation en ligne.', ['base', 'client']) ?>
</head>
<body class="<?= e($classeBody) ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?= notifications() ?>

<header class="site-header">
    <div class="header-container">
        <a href="<?= e(url('client/index.php')) ?>" class="logo" aria-label="<?= e(HOTEL_NAME) ?> — accueil">
            <span class="logo-icon">H</span>
            <span class="logo-text">
                <strong><?= e(HOTEL_NAME) ?></strong>
                <small><?= e(HOTEL_SUBTITLE) ?></small>
            </span>
        </a>

        <nav class="main-nav" id="menu-principal" aria-label="Navigation principale">
            <?php foreach ($liens as [$href, $texte, $fichier]): ?>
                <a href="<?= e($href) ?>" class="<?= $fichier !== '' && $pageActuelle === $fichier ? 'active' : '' ?>"
                   <?= $fichier !== '' && $pageActuelle === $fichier ? 'aria-current="page"' : '' ?>><?= e($texte) ?></a>
            <?php endforeach; ?>

            <div class="nav-mobile-actions">
                <?php if ($utilisateur): ?>
                    <a href="<?= e(accueil_du_role($utilisateur['role'])) ?>" class="btn btn-gold btn-block">
                        <?= $utilisateur['role'] === 'client' ? 'Mon espace' : 'Espace professionnel' ?>
                    </a>
                    <a href="<?= e(url('client/deconnexion.php')) ?>" class="btn btn-outline-light btn-block" data-no-transition>Déconnexion</a>
                <?php else: ?>
                    <a href="<?= e(url('client/connexion.php')) ?>" class="btn btn-outline-light btn-block">Connexion</a>
                    <a href="<?= e(url('client/inscription.php')) ?>" class="btn btn-gold btn-block">S’inscrire</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="header-actions">
            <?php if ($utilisateur): ?>
                <div class="user-menu" data-dropdown>
                    <button type="button" class="user-trigger" data-dropdown-trigger aria-haspopup="true" aria-expanded="false">
                        <span class="avatar"><?= e(initiales($utilisateur['prenom'], $utilisateur['nom'])) ?></span>
                        <span class="user-name"><?= e($utilisateur['prenom'] ?: 'Mon compte') ?></span>
                        <?= icon('chevron-down', 'chev') ?>
                    </button>
                    <div class="dropdown-panel" role="menu">
                        <div class="dropdown-head">
                            <strong><?= e(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></strong>
                            <span><?= e($utilisateur['email']) ?></span>
                        </div>
                        <?php if ($utilisateur['role'] === 'client'): ?>
                            <a href="<?= e(url('client/mes-reservations.php')) ?>" role="menuitem"><?= icon('calendar') ?> Mes réservations</a>
                            <a href="<?= e(url('client/profil.php')) ?>" role="menuitem"><?= icon('user') ?> Mon profil</a>
                        <?php else: ?>
                            <a href="<?= e(accueil_du_role($utilisateur['role'])) ?>" role="menuitem"><?= icon('dashboard') ?> Espace professionnel</a>
                        <?php endif; ?>
                        <a href="<?= e(url('client/deconnexion.php')) ?>" role="menuitem" class="danger" data-no-transition><?= icon('logout') ?> Déconnexion</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if ($pageActuelle !== 'connexion.php'): ?>
                    <a href="<?= e(url('client/connexion.php')) ?>" class="btn-login">Connexion</a>
                <?php endif; ?>
                <?php if ($pageActuelle !== 'inscription.php'): ?>
                    <a href="<?= e(url('client/inscription.php')) ?>" class="btn btn-gold btn-sm">S’inscrire</a>
                <?php endif; ?>
            <?php endif; ?>

            <button type="button" class="nav-toggle" data-toggle="nav" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="menu-principal">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>
<div class="nav-backdrop" data-toggle="nav"></div>

<div class="page-shell" id="contenu">
