<?php
$u = utilisateur_connecte();
$actif = $active ?? '';

$nbAttente  = (int) db()->query("SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente'")->fetchColumn();
$nbMouvements = (int) db()->query(
    "SELECT (SELECT COUNT(*) FROM reservations WHERE date_arrivee = CURDATE() AND statut IN ('en_attente','confirmee'))
          + (SELECT COUNT(*) FROM reservations WHERE date_depart <= CURDATE() AND statut = 'arrivee')"
)->fetchColumn();

$operations = [
    ['dashboard', 'receptionniste/index.php', 'Tableau de bord', 'dashboard', 0],
    ['chambres', 'receptionniste/chambres.php', 'Gestion des chambres', 'bed', 0],
    ['reservations', 'receptionniste/reservations.php', 'Réservations', 'calendar', $nbAttente],
    ['clients', 'receptionniste/clients.php', 'Clients', 'users', 0],
    ['mouvements', 'receptionniste/arrivees-departs.php', 'Arrivées et départs', 'swap', $nbMouvements],
    ['paiements', 'receptionniste/paiements.php', 'Paiements', 'card', 0],
    ['annulees', 'receptionniste/annulees.php', 'Réservations annulées', 'x-circle', 0],
];
$direction = [
    ['direction', 'responsable/index.php', 'Vue d’ensemble', 'trending', 0],
    ['rapports', 'responsable/rapports.php', 'Rapports & finances', 'briefcase', 0],
    ['employes', 'responsable/employes.php', 'Équipe', 'shield', 0],
];

$lien = function (array $it) use ($actif): string {
    [$cle, $href, $texte, $ico, $n] = $it;
    return '<a href="' . e(url($href)) . '" class="nav-link ' . ($actif === $cle ? 'active' : '') . '"'
        . ($actif === $cle ? ' aria-current="page"' : '') . '>' . icon($ico) . '<span>' . e($texte) . '</span>'
        . ($n > 0 ? '<span class="nav-count">' . $n . '</span>' : '') . '</a>';
};
?>
<aside class="sidebar" id="sidebar" aria-label="Menu d’administration">
    <div class="sidebar-top">
        <a href="<?= e(accueil_du_role($u['role'])) ?>" class="brand">
            <span class="brand-icon">H</span>
            <span><strong><?= e(HOTEL_NAME) ?></strong><small>Administration</small></span>
        </a>
        <button type="button" class="sidebar-close" data-sidebar-close aria-label="Fermer le menu"><?= icon('x') ?></button>
    </div>

    <nav class="navigation">
        <?php if ($u['role'] === 'responsable'): ?>
            <p class="nav-group">Direction</p>
            <?php foreach ($direction as $it) echo $lien($it); ?>
        <?php endif; ?>
        <p class="nav-group"><?= $u['role'] === 'responsable' ? 'Opérations' : 'Menu' ?></p>
        <?php foreach ($operations as $it) {
            if ($u['role'] === 'responsable' && $it[0] === 'dashboard') {
                $it[2] = 'Tableau opérationnel';
            }
            echo $lien($it);
        } ?>
    </nav>

    <div class="sidebar-foot">
        <div class="support-box">
            <small>Besoin d’aide ?</small>
            <p>Contactez la direction pour toute question.</p>
            <a href="mailto:<?= e(HOTEL_EMAIL) ?>"><?= icon('mail') ?> Écrire au support</a>
        </div>
        <a href="<?= e(url('client/deconnexion.php')) ?>" class="logout" data-no-transition><?= icon('logout') ?> Déconnexion</a>
    </div>
</aside>
