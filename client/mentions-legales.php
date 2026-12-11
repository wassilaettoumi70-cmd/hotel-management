<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Mentions légales';
$bodyClass = 'page-legal';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero compact">
    <div class="page-hero-inner">
        <p class="eyebrow hero-anim" style="--i:0"><?= e(HOTEL_NAME) ?></p>
        <h1 class="hero-anim" style="--i:1">Mentions légales</h1>
    </div>
</section>

<main class="container legal-page" data-reveal>
    <article class="legal-card">
        <h2>Éditeur du site</h2>
        <p><?= e(HOTEL_NAME) ?> — <?= e(HOTEL_SUBTITLE) ?><br><?= e(HOTEL_ADDRESS) ?><br>Téléphone : <?= e(HOTEL_PHONE) ?><br>E-mail : <a href="mailto:<?= e(HOTEL_EMAIL) ?>"><?= e(HOTEL_EMAIL) ?></a></p>
        <p class="note">Raison sociale, forme juridique, numéros RC / ICE / IF et directeur de la publication : <strong>à compléter par l’exploitant avant la mise en ligne.</strong></p>
        <h2>Hébergement</h2>
        <p>Site hébergé par : <strong>à compléter</strong>.</p>
        <h2>Propriété intellectuelle</h2>
        <p>Les textes, images et éléments graphiques de ce site sont la propriété de <?= e(HOTEL_NAME) ?> ou utilisés avec autorisation. Toute reproduction sans accord préalable est interdite.</p>
        <h2>Responsabilité</h2>
        <p>Les informations (tarifs, disponibilités, descriptions) sont données à titre indicatif et peuvent évoluer. La réservation est définitive après confirmation par la réception.</p>
    </article>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
