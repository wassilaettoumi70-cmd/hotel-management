<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Politique de confidentialité';
$bodyClass = 'page-legal';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero compact">
    <div class="page-hero-inner">
        <p class="eyebrow hero-anim" style="--i:0"><?= e(HOTEL_NAME) ?></p>
        <h1 class="hero-anim" style="--i:1">Politique de confidentialité</h1>
    </div>
</section>

<main class="container legal-page" data-reveal>
    <article class="legal-card">
        <h2>Données collectées</h2>
        <p>Lors de la création d’un compte ou d’une réservation, nous collectons : nom, prénom, adresse e-mail, téléphone et informations de séjour. Ces données sont nécessaires à la gestion de vos réservations.</p>
        <h2>Utilisation</h2>
        <p>Vos données servent uniquement à traiter vos réservations, à vous contacter au sujet de votre séjour et, si vous y avez consenti, à vous envoyer notre lettre d’information. Elles ne sont jamais vendues à des tiers.</p>
        <h2>Sécurité</h2>
        <p>Les mots de passe sont stockés sous forme chiffrée (hachage). L’accès aux données est réservé au personnel habilité.</p>
        <h2>Vos droits</h2>
        <p>Vous pouvez consulter et modifier vos informations depuis <a href="profil.php">votre profil</a>. Pour toute demande d’accès, de rectification ou de suppression, écrivez à <a href="mailto:<?= e(HOTEL_EMAIL) ?>"><?= e(HOTEL_EMAIL) ?></a>.</p>
        <p class="note">Texte type : à adapter avec votre conseil juridique (loi 09-08 relative à la protection des données personnelles au Maroc).</p>
    </article>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
