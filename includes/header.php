<?php
/**
 * Gabarit de l'espace d'administration (réceptionniste / responsable).
 * Variables : $pageTitle, $active (clé du menu), $pageEyebrow (facultatif).
 * Chaque page doit appeler exiger_personnel() AVANT d'inclure ce fichier.
 */
$staff = utilisateur_connecte();
?>
<!DOCTYPE html>
<html lang="fr" class="no-js">
<head>
<?= head_commun(($pageTitle ?? 'Administration') . ' | ' . HOTEL_NAME, '', ['base', 'admin']) ?>
<meta name="robots" content="noindex, nofollow">
</head>
<body class="admin role-<?= e($staff['role'] ?? '') ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?= notifications() ?>

<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="app-main">
        <header class="topbar">
            <button type="button" class="topbar-menu" data-toggle="sidebar" aria-label="Ouvrir le menu"><?= icon('menu') ?></button>
            <div class="topbar-title">
                <span class="topbar-label">Établissement</span>
                <strong><?= e(HOTEL_NAME) ?> · Maroc</strong>
            </div>
            <div class="topbar-right">
                <a href="<?= e(url('client/index.php')) ?>" class="btn btn-ghost btn-sm" data-no-transition target="_blank" rel="noopener"><?= icon('home') ?> <span class="hide-sm">Voir le site</span></a>
                <div class="user-menu" data-dropdown>
                    <button type="button" class="user-profile" data-dropdown-trigger aria-haspopup="true" aria-expanded="false">
                        <span class="avatar"><?= e(initiales($staff['prenom'], $staff['nom'])) ?></span>
                        <span class="user-info">
                            <strong><?= e(trim($staff['prenom'] . ' ' . $staff['nom'])) ?></strong>
                            <span><?= $staff['role'] === 'responsable' ? 'Responsable' : 'Réceptionniste' ?></span>
                        </span>
                        <?= icon('chevron-down', 'chev') ?>
                    </button>
                    <div class="dropdown-panel" role="menu">
                        <div class="dropdown-head"><strong><?= e(trim($staff['prenom'] . ' ' . $staff['nom'])) ?></strong><span><?= e($staff['email']) ?></span></div>
                        <a href="<?= e(url('client/deconnexion.php')) ?>" class="danger" role="menuitem" data-no-transition><?= icon('logout') ?> Déconnexion</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-shell" id="contenu">
        <main class="page">
